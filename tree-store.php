<?php
declare(strict_types=1);

/** Additive V4 migration. The old single-tree tables are retained for backup/inspection. */
function migrate_trees(PDO $db): void {
    $db->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version INTEGER PRIMARY KEY, applied TEXT NOT NULL)');
    $db->exec('CREATE TABLE IF NOT EXISTS family_trees (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, revision INTEGER NOT NULL, payload TEXT NOT NULL, created TEXT NOT NULL)');
    $db->exec('CREATE TABLE IF NOT EXISTS family_tree_history (tree_id INTEGER NOT NULL, revision INTEGER NOT NULL, saved_at TEXT NOT NULL, payload TEXT NOT NULL, PRIMARY KEY(tree_id,revision))');
    $db->exec("CREATE TABLE IF NOT EXISTS family_tree_access (tree_id INTEGER NOT NULL, username TEXT NOT NULL, role TEXT NOT NULL CHECK(role IN ('editor','reader')), PRIMARY KEY(tree_id,username))");
    $db->exec('CREATE TABLE IF NOT EXISTS family_tree_media (tree_id INTEGER NOT NULL, media_id TEXT NOT NULL, PRIMARY KEY(tree_id,media_id))');
    $db->exec("CREATE TRIGGER IF NOT EXISTS family_tree_history_before_update BEFORE UPDATE OF payload ON family_trees BEGIN INSERT OR IGNORE INTO family_tree_history(tree_id,revision,saved_at,payload) VALUES(OLD.id,OLD.revision,datetime('now'),OLD.payload); DELETE FROM family_tree_history WHERE tree_id=OLD.id AND revision NOT IN (SELECT revision FROM family_tree_history WHERE tree_id=OLD.id ORDER BY revision DESC LIMIT 50); END");
    if ($db->query('SELECT 1 FROM schema_migrations WHERE version=4')->fetchColumn()) return;
    $db->exec('BEGIN IMMEDIATE');
    try {
        if (!$db->query('SELECT 1 FROM schema_migrations WHERE version=4')->fetchColumn()) {
            $db->exec("INSERT INTO family_trees(id,name,revision,payload,created) SELECT 1,'Mit slægtstræ',revision,payload,datetime('now') FROM tree WHERE id=1");
            $db->exec('INSERT INTO family_tree_history(tree_id,revision,saved_at,payload) SELECT 1,revision,saved_at,payload FROM tree_history');
            $db->exec('INSERT INTO family_tree_media(tree_id,media_id) SELECT 1,id FROM media_files');
            $db->exec('INSERT INTO family_tree_access(tree_id,username,role) SELECT 1,username,role FROM users');
            $db->exec("INSERT INTO schema_migrations(version,applied) VALUES(4,datetime('now'))");
        }
        $db->exec('COMMIT');
    }catch(Throwable $e){$db->exec('ROLLBACK');throw $e;}
}
function requested_tree(): int {
    $value=$_GET['tree']??'1';
    if (!is_string($value)||!preg_match('/^[1-9][0-9]{0,8}$/D',$value)) return 0;
    return (int)$value;
}
function accessible_trees(PDO $db):array {
    if (!authenticated()) return [];
    if (is_admin()) return $db->query("SELECT id,name,revision,'admin' AS role FROM family_trees ORDER BY id")->fetchAll();
    $q=$db->prepare('SELECT t.id,t.name,t.revision,a.role FROM family_trees t JOIN family_tree_access a ON a.tree_id=t.id WHERE a.username=? ORDER BY t.id');
    $q->execute([$_SESSION['username']]);$rows=$q->fetchAll();
    if (current_role()==='reader') foreach($rows as &$row)$row['role']='reader';
    unset($row);return $rows;
}
function tree_role(PDO $db,int $id):string {
    if (!authenticated()||$id<=0) return '';
    if (is_admin()) {
        $q=$db->prepare('SELECT 1 FROM family_trees WHERE id=?');$q->execute([$id]);return $q->fetchColumn()?'admin':'';
    }
    $q=$db->prepare('SELECT a.role AS tree_role,u.role AS global_role FROM family_tree_access a JOIN family_trees t ON t.id=a.tree_id JOIN users u ON u.username=a.username WHERE a.tree_id=? AND a.username=? AND u.enabled=1 AND u.generation=?');
    $q->execute([$id,$_SESSION['username'],(int)($_SESSION['generation']??0)]);$row=$q->fetch();
    return !$row?'':($row['global_role']==='reader'?'reader':(string)$row['tree_role']);

}
function empty_tree(): string {
    return json_encode(['demo'=>false,'people'=>[],'sources'=>[],'root'=>''],JSON_THROW_ON_ERROR);
}
