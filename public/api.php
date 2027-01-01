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

require_once __DIR__.'/../validation.php';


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
    if(!in_array(tree_role($db,$treeId),['admin','editor'],true)){$db->rollBack();response(['error'=>'Adgangen er ændret.'],403);}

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
