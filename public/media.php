<?php
declare(strict_types=1);
require __DIR__.'/../bootstrap.php';
function json_result(array $body,int $status=200): never {
    http_response_code($status); header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE); exit;
}
if (!authenticated()) json_result(['error'=>'Log ind først.'],401);
$method=$_SERVER['REQUEST_METHOD'];
if ($method==='POST' && !csrf_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) json_result(['error'=>'Ugyldigt sikkerhedstoken.'],403);
session_write_close();
try {
    if ($method==='GET') {
        $id=$_GET['id'] ?? '';
        if (!is_string($id) || !preg_match('/^[a-f0-9]{32}$/D',$id)) json_result(['error'=>'Ugyldigt fil-id.'],400);
        $q=$db->prepare('SELECT filename,mime,size,content FROM media_files WHERE id=?'); $q->execute([$id]); $row=$q->fetch();
        if (!$row) json_result(['error'=>'Filen findes ikke i denne database.'],404);
        header('Content-Type: '.$row['mime']);
        header('Content-Length: '.(int)$row['size']);
        $inline=in_array($row['mime'],['image/jpeg','image/png','image/webp','image/gif'],true) && !isset($_GET['download']);
        header("Content-Disposition: ".($inline?'inline':'attachment')."; filename=\"fil\"; filename*=UTF-8''".rawurlencode($row['filename']));
        echo $row['content']; exit;
    }
    if ($method!=='POST') json_result(['error'=>'Metoden er ikke understøttet.'],405);
    if (!extension_loaded('fileinfo')) json_result(['error'=>'Serveren mangler PHP fileinfo.'],503);
    $f=$_FILES['file'] ?? null;
    if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) json_result(['error'=>'Upload mislykkedes. Kontrollér serverens filgrænse.'],400);
    $size=filesize($f['tmp_name']);
    if ($size===false || $size<1 || $size>12*1024*1024) json_result(['error'=>'Filstørrelse skal være 1 byte til 12 MB.'],413);
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!in_array($mime,['image/jpeg','image/png','image/webp','image/gif','application/pdf'],true)) json_result(['error'=>'Kun JPG, PNG, WebP, GIF eller PDF tillades.'],415);
    if (str_starts_with($mime,'image/') && @getimagesize($f['tmp_name'])===false) json_result(['error'=>'Ugyldigt billede.'],422);
    $name=substr(basename(str_replace('\\','/',$f['name'])),0,240);
    $bytes=file_get_contents($f['tmp_name']); if ($bytes===false) json_result(['error'=>'Kunne ikke læse filen.'],500);
    $id=bin2hex(random_bytes(16));
    $q=$db->prepare("INSERT INTO media_files(id,filename,mime,size,content,created) VALUES(?,?,?,?,?,datetime('now'))");
    $q->bindValue(1,$id);$q->bindValue(2,$name);$q->bindValue(3,$mime);$q->bindValue(4,$size,PDO::PARAM_INT);$q->bindValue(5,$bytes,PDO::PARAM_LOB);$q->execute();
    json_result(['id'=>$id,'filename'=>$name,'mime'=>$mime,'size'=>$size],201);
} catch(Throwable $ex) { error_log('Slægtsbogen media: '.$ex->getMessage());json_result(['error'=>'Serveren kunne ikke håndtere filen.'],500); }
