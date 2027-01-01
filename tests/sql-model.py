"""Exercise V4/V5's actual migration SQL and trigger with Python SQLite."""
from pathlib import Path
import re
import sqlite3

root = Path(__file__).resolve().parents[1]
src = (root / "tree-store.php").read_text()
db = sqlite3.connect(":memory:")
db.executescript("""
CREATE TABLE tree(id INTEGER PRIMARY KEY,revision INTEGER,payload TEXT);
CREATE TABLE tree_history(revision INTEGER PRIMARY KEY,saved_at TEXT,payload TEXT);
CREATE TABLE media_files(id TEXT PRIMARY KEY);
CREATE TABLE users(username TEXT PRIMARY KEY,role TEXT,enabled INTEGER,generation INTEGER);
INSERT INTO tree VALUES(1,2,'original');
INSERT INTO tree_history VALUES(1,'date','historical');
INSERT INTO media_files VALUES('media');
INSERT INTO users VALUES('reader','reader',1,1);
""")
# Literal exec SQL from PHP, without running any user or network code.
sql = [m[0] or m[1] for m in re.findall(r"""\$db->exec\((?:'([^']*)'|"([^"]*)")\)""", src)]
for statement in sql:
    if statement.startswith("CREATE"):
        db.execute(statement)
for statement in sql:
    if statement.startswith("INSERT"):
        db.execute(statement)
assert db.execute("SELECT id,revision,payload FROM family_trees").fetchone() == (1,2,"original")
assert db.execute("SELECT tree_id,revision FROM family_tree_history").fetchone() == (1,1)
assert db.execute("SELECT tree_id,media_id FROM family_tree_media").fetchone() == (1,"media")
assert db.execute("SELECT tree_id,username,role FROM family_tree_access").fetchone() == (1,"reader","reader")
assert db.execute("SELECT version FROM schema_migrations").fetchone() == (4,)
for statement in sql:
    if statement.startswith("CREATE"):
        db.execute(statement)
db.execute("INSERT INTO family_trees VALUES(2,'Other',0,'other','date')")
for _ in range(60):
    db.execute("UPDATE family_trees SET payload=payload||'x',revision=revision+1 WHERE id=1")
assert db.execute("SELECT count(*) FROM family_tree_history WHERE tree_id=1").fetchone() == (50,)
assert db.execute("SELECT count(*) FROM family_tree_history WHERE tree_id=2").fetchone() == (0,)
role = re.search(r"prepare\('(SELECT a\.role AS tree_role[^']+)'\)", src)[1]
assert db.execute(role,(1,"reader",1)).fetchone() == ("reader","reader")
assert db.execute(role,(2,"reader",1)).fetchone() is None
db.execute("UPDATE users SET enabled=0,generation=2 WHERE username='reader'")
assert db.execute(role,(1,"reader",1)).fetchone() is None
bootstrap=(root/"bootstrap.php").read_text()
ai_schema=re.search(r"exec\('(CREATE TABLE IF NOT EXISTS ai_usage[^']+)'\)",bootstrap)[1]
db.execute(ai_schema)
ai=(root/"public"/"ai.php").read_text()
usage=re.search(r"prepare\('(INSERT INTO ai_usage[^']+)'\)",ai)[1]
db.execute(usage,("admin",100));db.execute(usage,("admin",101))
assert db.execute("SELECT attempts,started FROM ai_usage").fetchone() == (2,100)
print("PASS: additive migration, 50-revision retention, tree isolation, live revocation and AI usage counter.")
