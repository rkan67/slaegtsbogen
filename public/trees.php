<?php
declare(strict_types=1);
require __DIR__.'/../bootstrap.php';
function answer(array $body,int $status=200):never{http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode($body,JSON_UNESCAPED_UNICODE);exit;}
if (!authenticated()) answer(['error'=>'Log ind først.'],401);
if ($_SERVER['REQUEST_METHOD']==='GET') {
    $body=['trees'=>accessible_trees($db)];
    if (is_admin()) {
        $body['users']=$db->query('SELECT username,role,enabled FROM users ORDER BY username')->fetchAll();
        $body['grants']=$db->query('SELECT tree_id,username,role FROM family_tree_access ORDER BY tree_id,username')->fetchAll();
    }
    answer($body);
}
if ($_SERVER['REQUEST_METHOD']!=='POST'||!is_admin()||!csrf_valid($_SERVER['HTTP_X_CSRF_TOKEN']??null)) answer(['error'=>'Kun administrator med gyldigt sikkerhedstoken.'],403);
try {
    $raw=file_get_contents('php://input',false,null,0,16385);
    if($raw===false||strlen($raw)>16384)answer(['error'=>'For stort input.'],413);
    $v=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
    if(!is_array($v))answer(['error'=>'Ugyldigt input.'],400);
    $act=$v['action']??''; $id=$v['id']??0;
    if(!is_int($id)||$id<0)answer(['error'=>'Ugyldigt træ-id.'],400);
    $name=is_string($v['name']??null)?trim($v['name']):'';
    if(in_array($act,['create','rename','clone'],true)&&($name===''||strlen($name)>250))answer(['error'=>'Angiv et navn (maks. 250 bytes).'],422);
    if($act!=='create'&&tree_role($db,$id)==='')answer(['error'=>'Træet findes ikke.'],404);
    $db->beginTransaction();
    if($act==='create'){
        $q=$db->prepare("INSERT INTO family_trees(name,revision,payload,created) VALUES(?,0,?,datetime('now'))");
        $q->execute([$name,empty_tree()]);$id=(int)$db->lastInsertId();
    }elseif($act==='rename'){
        $db->prepare('UPDATE family_trees SET name=? WHERE id=?')->execute([$name,$id]);
    }elseif($act==='clone'){
        $old=$id;$q=$db->prepare("INSERT INTO family_trees(name,revision,payload,created) SELECT ?,0,payload,datetime('now') FROM family_trees WHERE id=?");$q->execute([$name,$old]);$id=(int)$db->lastInsertId();
        $db->prepare('INSERT INTO family_tree_media(tree_id,media_id) SELECT ?,media_id FROM family_tree_media WHERE tree_id=?')->execute([$id,$old]);
    }elseif($act==='copy_person'){
        $target=$v['target']??0;$personId=$v['person']??'';
        if(!is_int($target)||$target===$id||!is_string($personId)||tree_role($db,$target)!=='admin'){$db->rollBack();answer(['error'=>'Vælg et andet træ.'],422);}
        $q=$db->prepare('SELECT payload FROM family_trees WHERE id=?');$q->execute([$id]);$from=json_decode((string)$q->fetchColumn(),true,512,JSON_THROW_ON_ERROR);
        $person=null;foreach($from['people'] as $candidate)if($candidate['id']===$personId){$person=$candidate;break;}
        if(!$person){$db->rollBack();answer(['error'=>'Personen findes ikke.'],404);}
        $q=$db->prepare('SELECT revision,payload FROM family_trees WHERE id=?');$q->execute([$target]);$row=$q->fetch();
        $dest=json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);
        if(count($dest['people'])>=50000){$db->rollBack();answer(['error'=>'Måltræet er fuldt.'],422);}
        $person['id']=bin2hex(random_bytes(16));$person['parents']=[];$person['partners']=[];$person['portrait']='';$person['parentTypes']=[];$person['evidence']=[];$person['created']=gmdate('c');
        if(isset($person['events']))foreach($person['events'] as &$ev){$ev['source']='';$ev['certainty']='Usikker';}
        unset($ev);$dest['people'][]=$person;if(empty($dest['root']))$dest['root']=$person['id'];
        $payload=json_encode($dest,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        if(strlen($payload)>10*1024*1024){$db->rollBack();answer(['error'=>'Måltræet overskrider 10 MB.'],413);}
        $q=$db->prepare('UPDATE family_trees SET payload=?,revision=revision+1 WHERE id=? AND revision=?');$q->execute([$payload,$target,(int)$row['revision']]);
        if($q->rowCount()!==1){$db->rollBack();answer(['error'=>'Måltræet er ændret. Prøv igen.'],409);}
        $id=$target;
    }elseif($act==='grant'||$act==='revoke'){
        $username=is_string($v['username']??null)?$v['username']:'';
        $q=$db->prepare('SELECT role FROM users WHERE username=?');$q->execute([$username]);$global=$q->fetchColumn();
        if(!$global){$db->rollBack();answer(['error'=>'Brugeren findes ikke.'],404);}
        if($act==='grant'){
            $role=$v['role']??'';
            if(!in_array($role,['reader','editor'],true)||($role==='editor'&&$global!=='editor')){$db->rollBack();answer(['error'=>'Ugyldig trærolle.'],422);}
            $db->prepare('INSERT INTO family_tree_access(tree_id,username,role) VALUES(?,?,?) ON CONFLICT(tree_id,username) DO UPDATE SET role=excluded.role')->execute([$id,$username,$role]);
        }else $db->prepare('DELETE FROM family_tree_access WHERE tree_id=? AND username=?')->execute([$id,$username]);
    }else{$db->rollBack();answer(['error'=>'Ukendt handling.'],400);}
    audit($db,'admin','Træ #'.$id.': '.$act);$db->commit();answer(['ok'=>true,'id'=>$id]);
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();error_log('Slægtsbogen trees: '.$e->getMessage());answer(['error'=>'Handlingen kunne ikke gennemføres.'],500);}
