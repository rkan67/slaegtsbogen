<?php
declare(strict_types=1);
require __DIR__ . '/../bootstrap.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid(is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : null)) {
        $error = 'Formularen er udløbet. Prøv igen.';
    } elseif (($_POST['action'] ?? '') === 'logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        header('Location: index.php', true, 303);
        exit;
    } elseif (($_POST['action'] ?? '') === 'login' && !authenticated()) {
        $ip = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $now = time();
        $allowed = false;
        try {
            // Reservér et forsøg før adgangskodetjekket, så parallelle forsøg tælles.
            $db->exec('BEGIN IMMEDIATE');
            $db->prepare('DELETE FROM login_attempts WHERE started < ?')->execute([$now - 900]);
            $stmt = $db->prepare('SELECT attempts FROM login_attempts WHERE ip = ?');
            $stmt->execute([$ip]);
            $row = $stmt->fetch();
            if (!$row || (int)$row['attempts'] < 8) {
                $db->prepare('INSERT INTO login_attempts(ip,attempts,started) VALUES(?,1,?) ON CONFLICT(ip) DO UPDATE SET attempts=attempts+1')->execute([$ip,$now]);
                $allowed = true;
            }
            $db->exec('COMMIT');
        } catch (Throwable $ex) {
            try { $db->exec('ROLLBACK'); } catch (Throwable $ignored) {}
            error_log('Slægtsbogen login: ' . $ex->getMessage());
        }
        if (!$allowed) {
            $error = 'For mange forsøg. Vent 15 minutter, og prøv igen.';
        } else {
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $username = is_string($_POST['username'] ?? null) ? strtolower(trim($_POST['username'])) : '';
            $username = $username === '' ? 'admin' : $username;
            $account = null;
            if ($username !== 'admin') {
                $q=$db->prepare('SELECT password_hash,role,enabled,generation FROM users WHERE username=?');
                $q->execute([$username]); $account=$q->fetch() ?: null;
            }
            $valid = strlen($password) <= 1024 && ($username==='admin'
                ? ($config['password_hash']!=='' ? password_verify($password,$config['password_hash']) : hash_equals($config['password'],$password))
                : ($account && (int)$account['enabled']===1 && password_verify($password,$account['password_hash'])));
            if ($valid) {
                $db->prepare('DELETE FROM login_attempts WHERE ip=?')->execute([$ip]);
                session_regenerate_id(true);
                $_SESSION = ['authenticated'=>true, 'username'=>$username, 'role'=>$username==='admin'?'admin':$account['role'], 'generation'=>$username==='admin'?0:(int)$account['generation'], 'auth_version'=>$username==='admin'?admin_auth_version($config):'', 'last_activity'=>time(), 'csrf'=>bin2hex(random_bytes(32))];
                header('Location: index.php', true, 303);
                exit;
            }
            $error = 'Forkert brugernavn eller adgangskode.';
        }
    }
}
if (!authenticated()):
?>
<!doctype html><html lang="da"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Log ind – Slægtsbogen</title><link rel="stylesheet" href="style.css?v=5.0"></head>
<body class="loginpage"><section class="panel loginpanel"><div class="brand"><span class="logo">✳</span><span>Slægtsbogen<small>DIT PRIVATE FAMILIEARKIV</small></span></div><h1>Velkommen</h1><p class="sub">Log ind for at åbne dit slægtstræ.</p><?php if ($error !== ''): ?><div class="notice warning" role="alert"><?=e($error)?></div><?php endif; ?>
<form method="post" class="loginform"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><input type="hidden" name="action" value="login"><div class="field"><label for="username">Brugernavn</label><input id="username" name="username" autocomplete="username" placeholder="admin" maxlength="60"></div><div class="field"><label for="password">Adgangskode</label><input id="password" type="password" name="password" autocomplete="current-password" maxlength="1024" required autofocus></div><button class="primary full" type="submit">Log ind</button></form></section></body></html>
<?php else:
    $available=accessible_trees($db);
    $active=null;
    foreach($available as $t)if((int)$t['id']===requested_tree())$active=$t;
    if(!$active)$active=$available[0]??null;
    if(!$active):
?>
<!doctype html><html lang="da"><meta charset="utf-8"><title>Intet slægtstræ</title><link rel="stylesheet" href="style.css?v=5.0"><body class="loginpage"><section class="panel loginpanel"><h1>Ingen adgang til et slægtstræ</h1><p>Bed administratoren om at give dig adgang.</p><form method="post"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><input type="hidden" name="action" value="logout"><button type="submit" class="secondary">Log ud</button></form></section></body></html>
<?php else: ?>
<!doctype html><html lang="da"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="ai-enabled" content="<?=($config['ai_enabled']??false)?'yes':'no'?>"><meta name="app-role" content="<?=e($active['role'])?>"><meta name="tree-id" content="<?=e((string)$active['id'])?>"><meta name="tree-name" content="<?=e($active['name'])?>"><meta name="app-user" content="<?=e($_SESSION['username'])?>"><meta name="csrf-token" content="<?=e($_SESSION['csrf'])?>"><meta name="description" content="Dit private slægtstræ og familiearkiv."><title>Slægtsbogen – dit familiearkiv</title><link rel="stylesheet" href="style.css?v=5.0"></head><body>
<div class="app"><aside class="sidebar"><a class="brand" href="#" data-page="dashboard"><span class="logo">✳</span><span>Slægtsbogen<small>DIT FAMILIEARKIV · 5.0</small></span></a><div class="workspace"><span class="wsicon">S</span><div><b><?=e($active['name'])?></b><button type="button" class="textlink" data-page="trees">Skift slægtstræ</button><small id="sideCount"></small></div></div><nav id="nav"></nav><div class="sidefoot"><span class="dot" id="saveDot"></span><span id="saveStatus" role="status">Indlæser…</span><small><?=e($_SESSION['username'])?> · <?=e(current_role())?></small><button class="textlink" id="retrySave" hidden>Prøv at gemme igen</button><form method="post" id="logoutForm" class="logoutform"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><input type="hidden" name="action" value="logout"><button type="submit" class="secondary full" id="logoutButton">Log ud</button></form></div></aside>
<main><header><button id="menu" class="iconbtn mobile" aria-label="Menu">☰</button><div class="crumb"><?=e($active['name'])?> <span> / </span> <b id="crumb">Slægtstræ</b></div><div class="headeractions"><label class="search"><span>⌕</span><input id="search" placeholder="Søg efter personer…" aria-label="Søg efter personer" disabled></label><button class="primary" data-act="add" id="headerAdd" disabled>＋ <span>Ny person</span></button></div></header><div id="content"><section class="panel empty"><h2>Indlæser dit slægtstræ…</h2></section></div></main></div>
<dialog id="modal"><div id="modalContent"></div></dialog><div id="toast" role="status"></div><input hidden type="file" id="importFile" accept=".json,.ged,.gedcom,text/plain,application/json"><script src="v5.js?v=5.0"></script><script src="v4.js?v=5.0"></script><script src="v3.js?v=5.0"></script><script src="v2.js?v=5.0"></script><script src="app.js?v=5.0"></script></body></html>

<?php endif; endif; ?>
