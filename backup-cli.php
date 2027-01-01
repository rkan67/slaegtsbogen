<?php
declare(strict_types=1);
// Only executable via CLI. Configure your own cron job; nothing schedules itself.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
if (!is_file(__DIR__.'/config.php')) {fwrite(STDERR,'Kopiér config.example.php til config.php, og konfigurér appen først.'.PHP_EOL);exit(1);}
$config=require __DIR__.'/config.php';
try {
    if(!extension_loaded('pdo_sqlite'))throw new RuntimeException('pdo_sqlite mangler.');
    $dbfile=$config['database'];
    if(!is_file($dbfile))throw new RuntimeException('Database findes endnu ikke.');
    $dir=dirname($dbfile).'/backups';
    umask(0077);
    if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new RuntimeException('Backupmappe kunne ikke oprettes.');
    $db=new PDO('sqlite:'.$dbfile,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec('PRAGMA busy_timeout=10000');
    $name=$dir.'/slaegtsbogen-'.gmdate('Y-m-d-His').'-'.bin2hex(random_bytes(3)).'.sqlite';
    try{$db->exec('VACUUM INTO '.$db->quote($name));}catch(Throwable $e){if(is_file($name))unlink($name);throw $e;}
    $files=glob($dir.'/slaegtsbogen-*.sqlite')?:[];rsort($files,SORT_STRING);
    foreach(array_slice($files,14) as $old)if(is_file($old)&&!is_link($old))unlink($old);
    echo 'Backup oprettet: '.basename($name).PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,'Backup mislykkedes: '.$e->getMessage().PHP_EOL);exit(1);}
