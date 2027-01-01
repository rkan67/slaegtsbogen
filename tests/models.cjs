'use strict';
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict'),path=require('node:path');
const root=path.join(__dirname,'..','public');
const source=['v5.js','v4.js','v3.js','v2.js','app.js'].map(name=>{let s=fs.readFileSync(path.join(root,name),'utf8');return name==='app.js'?s.split("$('#importFile').onchange")[0]:s}).join('\n');
function context(role='admin'){
 const meta={'app-role':role,'app-user':'test','tree-id':'7','tree-name':'Test','csrf-token':'token','ai-enabled':'no'},els=new Map();
 return vm.createContext({assert,console,URL,crypto:require('node:crypto').webcrypto,clearTimeout,setTimeout:()=>0,window:{addEventListener(){}},document:{querySelector(s){let m=s.match(/^meta\[name="([^"]+)"\]$/);if(m)return {content:meta[m[1]]};if(!els.has(s))els.set(s,{classList:{add(){},remove(){},toggle(){}},addEventListener(){}});return els.get(s)},querySelectorAll(){return []}},confirm:()=>true});
}
const c=context();vm.runInContext(source,c);
function test(name,code){vm.runInContext(code,c);console.log('PASS:',name)}
test('legacy normalization and document cleanup',`
 data=validateJSON(demo());selected=data.root;
 assert.equal(data.documents.length,0);assert.equal(data.people.length,10);
 data.documents=[{id:'d',title:' test ',person:'missing',media:'bad',status:'junk'},{id:'d',title:'duplicate'}];normalizeV2(data);
 assert.equal(data.documents.length,1);assert.equal(data.documents[0].title,'test');assert.equal(data.documents[0].person,'');assert.equal(data.documents[0].status,'Kladde');
`);
test('parent cycle and long chain',`
 assert.equal(graphHasCycle(data.people),false);get('p4').parents=['p1'];assert.equal(graphHasCycle(data.people),true);
 assert.throws(()=>validateJSON(data),/cirkulær/);get('p4').parents=[];
 let chain=Array.from({length:20000},(_,i)=>({id:String(i),parents:i?[String(i-1)]:[]}));assert.equal(graphHasCycle(chain),false);chain[0].parents=['19999'];assert.equal(graphHasCycle(chain),true);
 assert.equal(isAncestor('p4','p1'),true);assert.equal(isAncestor('p1','p4'),false);
`);
test('calendar, GEDCOM and local extraction',`
 assert.equal(fromGedDate('29 FEB 2000'),'2000-02-29');assert.equal(fromGedDate('29 FEB 1900'),'29 FEB 1900');assert.equal(fromGedDate('ABT 1901'),'ABT 1901');
 assert.equal(exactDate('1900-02-29'),null);assert.ok(exactDate('2000-02-29'));
 let ged=validateJSON(parseGed('0 @I1@ INDI\\n1 NAME Anna /Test/\\n1 BIRT\\n2 DATE 12 JAN 1900\\n1 NOTE Første\\n2 CONT Anden\\n0 TRLR'));
 assert.equal(ged.people[0].birth,'1900-01-12');assert.equal(ged.people[0].notes,'Første\\nAnden');
 assert.match(localExtract('Født 12.01.1900'),/1900/);assert.match(localExtract('Født 12.01.1900'),/12\\.01\\.1900/);
`);
test('source integrity and data-quality warnings',`
 let p=get('p1');p.evidence.birth={source:'deleted',certainty:'Dokumenteret',notes:''};p.events=[{id:'e',type:'Dåb',date:'1940',source:'deleted',certainty:'Dokumenteret'}];normalizeV2(data);
 assert.equal(p.evidence.birth.certainty,'Usikker');assert.equal(p.events[0].source,'');assert.ok(qualityIssues().some(x=>x.type==='Dato'&&x.person==='p1'));assert.ok(qualityIssues().some(x=>x.type==='Kilde'));
`);
test('kinship and non-biological parent exclusion',`
 data=validateJSON(demo());assert.equal(relationEstimate('p9','p10').label,'Søskende eller halvsøskende');
 assert.equal(relationEstimate('p9','p4').b,0);assert.equal(relationEstimate('p9','p4').a,3);
 get('p9').parentTypes.p1='Adoptiv';assert.equal(relationEstimate('p9','p4'),null);
`);
test('duplicate detection, safe URLs and escaped document markup',`
 data.people.push(make('copy','Erik Jensen','m','1950','','Odense'));normalizeV2(data);
 assert.ok(duplicateCandidates().some(x=>x.score===100&&x.b.id==='copy'));
 assert.equal(safeURL('javascript:alert(1)'),false);assert.equal(safeURL('https://x:y@example.com'),false);assert.equal(safeURL('https://example.com'),true);
 assert.equal(mediaURL('test',true),'media.php?id=test&download=1&tree=7');
 data.documents=[{id:'d',title:'<img src=x onerror=alert(1)>',text:'<script>bad</script>',result:'',person:'',status:'Kladde'}];normalizeV2(data);
 let html=documentsPage();assert.ok(html.includes('&lt;img'));assert.ok(!html.includes('<img src=x'));
 assert.ok(qualityPage().includes('Datakontrol'));
`);
test('all major page templates and safe merge',`
 data=validateJSON(demo());selected=data.root;
 for(let f of [dashboardPage,treesPage,treePage,peoplePage,timelinePage,sourcesPage,mediaPage,researchPage,statsPage,toolsPage,qualityPage,documentsPage,archivePage,bookPage,mapPageV4,trashPage,usersPage,personPage,settingsPage,historyPage])assert.equal(typeof f(),'string');
 assert.throws(()=>mergePeople('p1','p2'),/anerække/);
 data.people.push(make('copy','Erik Jensen','m','','',''));get('copy').parents=[];normalizeV2(data);
 data.documents.push({id:'m',title:'Kopi',person:'copy'});normalizeV2(data);mergePeople('p1','copy');assert.equal(data.documents[0].person,'p1');assert.equal(graphHasCycle(data.people),false);
`);
const reader=context('reader');vm.runInContext(source,reader);vm.runInContext("assert.equal(canEdit(),false);assert.equal(pageAllowed('users'),false);assert.ok(readActions.has('viewdocument'));assert.ok(!readActions.has('approvedocument'))",reader);console.log('PASS: role controls');
(async()=>{
 await vm.runInContext(`
 data=validateJSON(demo());loaded=true;revision=0;pending=null;blocked=false;saving=false;
 let responses=[],posts=[];globalThis.fetch=(url,req)=>new Promise(resolve=>{posts.push(JSON.parse(req.body));responses.push(resolve)});
 save();get('p1').notes='ændret';save();assert.equal(posts.length,1);
 responses.shift()({ok:true,json:async()=>({revision:1})});
 `,c);
 await new Promise(setImmediate);
 vm.runInContext("assert.equal(posts.length,2);assert.equal(posts[1].revision,1);assert.equal(posts[1].tree.people[0].notes,'ændret');responses.shift()({ok:false,status:409,json:async()=>({error:'konflikt'})})",c);
 await new Promise(setImmediate);
 vm.runInContext("assert.equal(blocked,true);assert.ok(pending);assert.equal(revision,1)",c);
 console.log('PASS: serialized save queue and revision conflict preserves unsaved data');
})().catch(err=>{console.error(err);process.exitCode=1});
