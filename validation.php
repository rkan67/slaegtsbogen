<?php
declare(strict_types=1);

function valid_string(mixed $v, int $max=100000): bool {
    return is_string($v) && strlen($v) <= $max;
}
function object_keys(array $v, array $keys): bool {
    foreach ($keys as $k) if (!array_key_exists($k, $v)) return false;
    return true;
}
function valid_tree(mixed $tree): bool {
    if (!is_array($tree) || !object_keys($tree,['demo','people','sources','root']) ||
        !is_bool($tree['demo']) || !valid_string($tree['root'],128) ||
        !is_array($tree['people']) || !array_is_list($tree['people']) ||
        !is_array($tree['sources']) || !array_is_list($tree['sources']) ||
        count($tree['people']) > 50000 || count($tree['sources']) > 50000) return false;
    $ids = [];
    $people = $tree['people'];
    foreach ($people as $p) {
        if (!is_array($p) || !object_keys($p,['id','name','gender','birth','death','place','deathPlace','occupation','notes','parents','partners'])) return false;
        foreach (['id','name','gender','birth','death','place','deathPlace','occupation','notes'] as $k) if (!valid_string($p[$k],$k==='id'?128:100000)) return false;
        if ($p['id']==='' || trim($p['name'])==='' || isset($ids[$p['id']])) return false;
        foreach (['parents','partners'] as $k) {
            if (!is_array($p[$k]) || !array_is_list($p[$k]) || count($p[$k])>500) return false;
            $seenRel=[];foreach ($p[$k] as $rel) {if (!valid_string($rel,128)||$rel===$p['id']||isset($seenRel[$rel])) return false;$seenRel[$rel]=true;}
        }
        $ids[$p['id']] = true;
    }
    foreach ($people as $p) foreach (['parents','partners'] as $k) foreach ($p[$k] as $rel) if (!isset($ids[$rel])) return false;
    // Parent graph must be acyclic; use Kahn's algorithm to avoid deep recursion.
    $degree=[];$edges=[];
    foreach($people as $p){$degree[$p['id']]=count($p['parents']);foreach($p['parents'] as $parent)$edges[$parent][]=$p['id'];}
    $queue=[];foreach($degree as $id=>$count)if($count===0)$queue[]=$id;
    $processed=0;for($i=0;$i<count($queue);$i++){$id=$queue[$i];$processed++;foreach($edges[$id]??[] as $child)if(--$degree[$child]===0)$queue[]=$child;}
    if($processed!==count($people))return false;
    if ($tree['root'] !== '' && !isset($ids[$tree['root']])) return false;
    $sourceIds=[];
    foreach ($tree['sources'] as $s) {
        if (!is_array($s) || !object_keys($s,['id','title','type','person','date','url','notes'])) return false;
        foreach (['id','title','type','person','date','url','notes'] as $k) if (!valid_string($s[$k],in_array($k,['id','person'],true)?128:100000)) return false;
        if ($s['id']==='' || trim($s['title'])==='' || isset($sourceIds[$s['id']]) || ($s['person']!=='' && !isset($ids[$s['person']]))) return false;
        $sourceIds[$s['id']]=true;
    }
    // V2 data is optional for compatibility with V1 backups.
    foreach ($people as $p) {
        foreach (['birthName','alias','portrait'] as $k) if (isset($p[$k]) && !valid_string($p[$k], 500)) return false;
        if (isset($p['events'])) {
            if (!is_array($p['events']) || !array_is_list($p['events']) || count($p['events']) > 1000) return false;
            $eventIds=[];foreach ($p['events'] as $ev) {
                if (!is_array($ev)) return false;
                foreach (['id','type','date','place','notes','source','certainty'] as $k) if (!valid_string($ev[$k] ?? null)) return false;
                if($ev['id']===''||isset($eventIds[$ev['id']])||($ev['source']!==''&&!isset($sourceIds[$ev['source']]))||!in_array($ev['certainty'],['Dokumenteret','Sandsynlig','Usikker'],true))return false;$eventIds[$ev['id']]=true;
            }
        }
    }
    foreach (['media','tasks'] as $list) {
        if (!isset($tree[$list])) continue;
        if (!is_array($tree[$list]) || !array_is_list($tree[$list]) || count($tree[$list])>10000) return false;
        $seen=[];
        foreach ($tree[$list] as $entry) {
            if (!is_array($entry)) return false;
            $keys=$list==='media'?['id','title','notes','filename','mime','date']:['id','title','notes','person','status','date'];
            foreach ($keys as $k) if (!valid_string($entry[$k] ?? null)) return false;
            if ($entry['id']==='' || isset($seen[$entry['id']]) || trim($entry['title'])==='') return false;
            $seen[$entry['id']]=true;
            if ($list==='media') {
                if (!preg_match('/^[a-f0-9]{32}$/D',$entry['id']) || !is_array($entry['people'] ?? null) || !array_is_list($entry['people'])) return false;
                foreach ($entry['people'] as $person) if (!is_string($person) || !isset($ids[$person])) return false;
            } elseif ($entry['person']!=='' && !isset($ids[$entry['person']])) return false;
        }
    }
    // V3 fields are optional, but validated for shape and size.
    foreach (['favorites','archives','coordinates','trash'] as $k) {
        if (isset($tree[$k]) && (!is_array($tree[$k]) || !array_is_list($tree[$k]) || count($tree[$k])>10000)) return false;
    }
    foreach ($tree['favorites'] ?? [] as $id) if (!is_string($id) || !isset($ids[$id])) return false;
    $archiveIds=[];foreach ($tree['archives'] ?? [] as $a) {
        if (!is_array($a)) return false;
        foreach (['id','title','url','person','date','query','result','transcript'] as $k) if (!valid_string($a[$k]??null)) return false;
        if ($a['id']===''||isset($archiveIds[$a['id']])||($a['person']!==''&&!isset($ids[$a['person']])))return false;$archiveIds[$a['id']]=true;
    }
    foreach ($tree['coordinates'] ?? [] as $c) {
        if (!is_array($c) || !valid_string($c['place']??null,500) || !is_numeric($c['lat']??null) || !is_numeric($c['lon']??null) ||
           abs((float)$c['lat'])>90 || abs((float)$c['lon'])>180) return false;
    }
    foreach ($tree['media'] ?? [] as $m) foreach (['album','tags','transcript'] as $k) if (isset($m[$k]) && !valid_string($m[$k])) return false;
    foreach ($tree['people'] as $p) if (isset($p['created']) && !valid_string($p['created'],50)) return false;
    foreach ($people as $p) {
        if (isset($p['parentTypes'])) {
            if (!is_array($p['parentTypes']) || count($p['parentTypes'])>500) return false;
            foreach ($p['parentTypes'] as $pid=>$type) if (!in_array((string)$pid,$p['parents'],true)||!in_array($type,['Biologisk','Adoptiv','Pleje','Sted','Ukendt'],true)) return false;
        }
        if (isset($p['evidence'])) {
            if (!is_array($p['evidence']) || count($p['evidence'])>30) return false;
            foreach ($p['evidence'] as $field=>$ev) {
                if (!in_array($field,['name','birth','death','place','deathPlace','occupation','birthName','alias'],true)||!is_array($ev)) return false;
                foreach (['source','certainty','notes'] as $key) if (!valid_string($ev[$key]??null)) return false;
                if(($ev['source']!==''&&!isset($sourceIds[$ev['source']]))||!in_array($ev['certainty'],['Dokumenteret','Sandsynlig','Usikker'],true))return false;
            }
        }
    }
    if(isset($tree['documents'])){
        if(!is_array($tree['documents'])||!array_is_list($tree['documents'])||count($tree['documents'])>10000)return false;
        $docIds=[];
        foreach($tree['documents'] as $d){
            if(!is_array($d))return false;
            foreach(['id','title','text','result','kind','status','person','media','date'] as $k)if(!valid_string($d[$k]??null,$k==='text'||$k==='result'?100000:1000))return false;
            if($d['id']===''||isset($docIds[$d['id']])||trim($d['title'])===''||!in_array($d['status'],['Kladde','Godkendt'],true)||($d['person']!==''&&!isset($ids[$d['person']])))return false;
            if($d['media']!==''&&!preg_match('/^[a-f0-9]{32}$/D',$d['media']))return false;
            $docIds[$d['id']]=true;
        }
    }
    return true;
}

