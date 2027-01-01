<?php
declare(strict_types=1);
require __DIR__.'/../bootstrap.php';
function result(array $body,int $status=200):never{http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode($body,JSON_UNESCAPED_UNICODE);exit;}
if (!is_admin()) result(['error'=>'Kun administrator.'],403);
$method=$_SERVER['REQUEST_METHOD'];
if ($method==='GET') result(['users'=>$db->query('SELECT username,role,enabled FROM users ORDER BY username')->fetchAll()]);
if ($method!=='POST' || !csrf_valid($_SERVER['HTTP_X_CSRF_TOKEN']??null)) result(['error'=>'Ugyldigt sikkerhedstoken.'],403);
try {
    $raw=file_get_contents('php://input',false,null,0,16385);
    if ($raw===false || strlen($raw)>16384) result(['error'=>'For stort input.'],413);
    $v=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
    if (!is_array($v)) result(['error'=>'Ugyldige data.'],400);
    $name=is_string($v['username']??null)?strtolower(trim($v['username'])):'';
    if (!preg_match('/^[a-z0-9][a-z0-9_.-]{2,59}$/D',$name)||$name==='admin') result(['error'=>'Brug 3–60 tegn a–z, tal, punktum, bindestreg eller understregning.'],422);
    $db->beginTransaction();
    if (($v['action']??'')==='disable') {
        $q=$db->prepare('UPDATE users SET enabled=0,generation=generation+1 WHERE username=?');$q->execute([$name]);
    } elseif (($v['action']??'')==='save') {
        $role=$v['role']??''; $pw=$v['password']??'';
        if (!in_array($role,['editor','reader'],true)||!is_string($pw)||strlen($pw)<16||strlen($pw)>72) {$db->rollBack();result(['error'=>'Vælg rolle og en unik adgangskode på 16–72 bytes.'],422);}
        $q=$db->prepare('INSERT INTO users(username,password_hash,role,enabled,generation) VALUES(?,?,?,1,1) ON CONFLICT(username) DO UPDATE SET password_hash=excluded.password_hash,role=excluded.role,enabled=1,generation=users.generation+1');
        $q->execute([$name,password_hash($pw,PASSWORD_DEFAULT),$role]);
    } else {$db->rollBack();result(['error'=>'Ugyldig handling.'],400);}
    audit($db,'admin','Brugerkonto ændret: '.$name);$db->commit();
    result(['ok'=>true]);
} catch(Throwable $e){if($db->inTransaction())$db->rollBack();error_log('Slægtsbogen users: '.$e->getMessage());result(['error'=>'Bruger kunne ikke gemmes.'],500);}
