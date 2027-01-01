<?php
declare(strict_types=1);
require __DIR__.'/../bootstrap.php';
if (!authenticated() || $_SERVER['REQUEST_METHOD']!=='POST' || !csrf_valid(is_string($_POST['csrf']??null)?$_POST['csrf']:null)) fail_page('Adgang nægtet.',403);
session_write_close();
$tmp=tempnam($dbDirectory,'backup-');
if ($tmp===false || dirname($tmp)!==$dbDirectory) fail_page('Kunne ikke oprette backup.');
// VACUUM INTO requires an empty or nonexistent output file. Use the private database directory.
register_shutdown_function(static function() use($tmp){if(is_file($tmp)) @unlink($tmp);});
try {
    $db->exec('VACUUM INTO '.$db->quote($tmp));
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="slaegtsbogen-'.gmdate('Y-m-d-His').'.sqlite"');
    header('Content-Length: '.filesize($tmp));
    readfile($tmp);
} catch(Throwable $ex){error_log('Slægtsbogen backup: '.$ex->getMessage());fail_page('Backup kunne ikke oprettes.');}
