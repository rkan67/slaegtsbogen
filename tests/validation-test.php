<?php
declare(strict_types=1);
require __DIR__.'/../validation.php';
function check(bool $ok,string $label): void {
    if(!$ok){fwrite(STDERR,"FAIL: $label\n");exit(1);}
    echo "PASS: $label\n";
}
function person(string $id,array $parents=[]): array {
    return ['id'=>$id,'name'=>'Test '.$id,'gender'=>'','birth'=>'1900','death'=>'','place'=>'','deathPlace'=>'','occupation'=>'','notes'=>'','parents'=>$parents,'partners'=>[]];
}
$tree=['demo'=>false,'root'=>'a','people'=>[person('a',['b']),person('b')],'sources'=>[]];
check(valid_tree($tree),'Legacy tree');
$bad=$tree;$bad['people'][1]['parents']=['a'];check(!valid_tree($bad),'Cycle rejected');
$bad=$tree;$bad['people'][0]['parents']=['b','b'];check(!valid_tree($bad),'Duplicate parent rejected');
$bad=$tree;$bad['people'][0]['parents']=['missing'];check(!valid_tree($bad),'Missing parent rejected');
$bad=$tree;$bad['people'][0]['evidence']=['birth'=>['source'=>'missing','certainty'=>'Dokumenteret','notes'=>'']];check(!valid_tree($bad),'Invalid source rejected');
$tree['documents']=[['id'=>'doc','title'=>'Test','text'=>'Testtekst','result'=>'','kind'=>'manual','status'=>'Kladde','person'=>'a','media'=>'','date'=>'2027-01-01']];
check(valid_tree($tree),'V5 document');
$bad=$tree;$bad['documents'][0]['status']='invalid';check(!valid_tree($bad),'Invalid document status rejected');
$bad=$tree;$bad['documents'][]=$bad['documents'][0];check(!valid_tree($bad),'Duplicate document rejected');
$bad=$tree;$bad['documents'][0]['person']='missing';check(!valid_tree($bad),'Missing document subject rejected');
$bad=$tree;$bad['documents'][0]['text']=str_repeat('x',100001);check(!valid_tree($bad),'Oversize document rejected');
