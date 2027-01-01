<?php
declare(strict_types=1);
require __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
function response(array $body, int $code=200): never {
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
if (!authenticated()) response(['error'=>'Du er ikke logget ind.'], 401);
$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') response(['error'=>'Metoden er ikke understøttet.'],405);
if ($method === 'POST' && !csrf_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) response(['error'=>'Ugyldigt sikkerhedstoken. Genindlæs siden.'],403);
$treeId=requested_tree();$role=tree_role($db,$treeId);$username=$_SESSION['username'];
if ($role==='') response(['error'=>'Du har ikke adgang til dette slægtstræ.'],403);
if ($method==='POST' && !in_array($role,['admin','editor'],true)) response(['error'=>'Du har kun læseadgang.'],403);
if ((isset($_GET['history']) || isset($_GET['snapshot']) || isset($_GET['audit'])) && !is_admin()) response(['error'=>'Kun administrator.'],403);
session_write_close();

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
            if (!is_array($p[$k]) || !array_is_list($p[$k])) return false;
            foreach ($p[$k] as $rel) if (!valid_string($rel,128) || $rel===$p['id']) return false;
        }
        $ids[$p['id']] = true;
    }
    foreach ($people as $p) foreach (['parents','partners'] as $k) foreach ($p[$k] as $rel) if (!isset($ids[$rel])) return false;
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
            foreach ($p['events'] as $ev) {
                if (!is_array($ev)) return false;
                foreach (['id','type','date','place','notes','source','certainty'] as $k) if (!valid_string($ev[$k] ?? null)) return false;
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
    foreach ($tree['archives'] ?? [] as $a) {
        if (!is_array($a)) return false;
        foreach (['id','title','url','person','date','query','result','transcript'] as $k) if (!valid_string($a[$k]??null)) return false;
        if ($a['person']!=='' && !isset($ids[$a['person']])) return false;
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
            }
        }
    }
    return true;
}

try {
    if ($method==='GET') {
        if (isset($_GET['audit'])) response(['audit'=>$db->query('SELECT username,activity,revision,created FROM audit_log ORDER BY id DESC LIMIT 200')->fetchAll()]);
        if (isset($_GET['history'])) {
            $q=$db->prepare('SELECT revision,saved_at,length(payload) AS size FROM family_tree_history WHERE tree_id=? ORDER BY revision DESC');$q->execute([$treeId]);$rows=$q->fetchAll();
            response(['history'=>$rows]);
        }
        if (isset($_GET['snapshot'])) {
            $rev=filter_var($_GET['snapshot'],FILTER_VALIDATE_INT);
            if ($rev===false || $rev<0) response(['error'=>'Ugyldigt versionsnummer.'],400);
            $stmt=$db->prepare('SELECT payload FROM family_tree_history WHERE tree_id=? AND revision=?');
            $stmt->execute([$treeId,$rev]); $row=$stmt->fetch();
            if (!$row) response(['error'=>'Versionen findes ikke længere.'],404);
            response(['tree'=>json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR)]);
        }
        $q=$db->prepare('SELECT revision,payload FROM family_trees WHERE id=?');$q->execute([$treeId]);$row=$q->fetch();
        response(['revision'=>(int)$row['revision'],'tree'=>json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR)]);
    }
    if (!str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''),'application/json')) response(['error'=>'Forventede JSON.'],415);
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 10*1024*1024) response(['error'=>'Filen er for stor (maks. 10 MB).'],413);
    $raw=file_get_contents('php://input',false,null,0,10*1024*1024+1);
    if ($raw===false || strlen($raw)>10*1024*1024) response(['error'=>'Filen er for stor (maks. 10 MB).'],413);
    try { $incoming=json_decode($raw,true,512,JSON_THROW_ON_ERROR); }
    catch (JsonException $ex) { response(['error'=>'Ugyldig JSON.'],400); }
    if (!is_array($incoming) || !is_int($incoming['revision'] ?? null) || $incoming['revision']<0 || !valid_tree($incoming['tree'] ?? null)) response(['error'=>'Slægtsdata har et ugyldigt format.'],422);
    $db->beginTransaction();
    $stmt=$db->prepare('UPDATE family_trees SET revision=revision+1, payload=? WHERE id=? AND revision=?');
    $stmt->execute([json_encode($incoming['tree'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$treeId,$incoming['revision']]);
    if ($stmt->rowCount()!==1) { $db->rollBack(); response(['error'=>'Træet er ændret fra en anden fane eller enhed. Eksportér dine ændringer, og genindlæs.'],409); }
    audit($db,$username,'Træ #'.$treeId.' gemt',$incoming['revision']+1); $db->commit();
    response(['revision'=>$incoming['revision']+1]);
} catch(Throwable $ex) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Slægtsbogen API: '.$ex->getMessage());
    response(['error'=>'Serveren kunne ikke læse eller gemme slægtstræet.'],500);
}
