"""Turn the local SQLite database into a MySQL / MariaDB .sql file that can be imported in phpMyAdmin.

Usage:  python web/scripts/sqlite_to_mysql.py [sqlite_path] [out_path]

- Structure is rebuilt from the SQLite table definitions (columns, defaults, indexes). Foreign-key constraints are not
  created (the app does not rely on them at the database level); every index is kept.
- Left out on purpose: sessions, cache, jobs, audit logs, password-reset tokens, and the local demo admin account
  (create the real admin on the server).
- The output contains real personal data. It is written to db-dumps/ (gitignored). Do not commit or share it.
"""
import gzip
import sqlite3
import sys

SRC = sys.argv[1] if len(sys.argv) > 1 else "web/database/map.sqlite"
OUT = sys.argv[2] if len(sys.argv) > 2 else "db-dumps/map_mysql.sql"

SKIP_TABLES = {"sessions", "cache", "cache_locks", "jobs", "job_batches", "failed_jobs", "audit_logs", "password_reset_tokens"}
DEMO_EMAIL_SUFFIX = "@demo.test"


def q(name):
    return "`" + name.replace("`", "``") + "`"


def mysql_type(decl):
    d = (decl or "").lower()
    if d.startswith("tinyint"):
        return "TINYINT(1)"
    if "int" in d:
        return "BIGINT"
    if d.startswith("varchar") or d == "":
        return "VARCHAR(255)"
    if d == "text":
        return "LONGTEXT"
    if d in ("datetime", "timestamp"):
        return "DATETIME"
    if d == "date":
        return "DATE"
    if d in ("float", "double", "real"):
        return "DOUBLE"
    if d.startswith("numeric") or d.startswith("decimal"):
        return decl.upper()
    if d == "blob":
        return "LONGBLOB"
    raise SystemExit(f"unmapped column type: {decl}")


def literal(v):
    if v is None:
        return "NULL"
    if isinstance(v, (int, float)):
        return repr(v)
    if isinstance(v, bytes):
        return "0x" + v.hex() if v else "''"
    s = str(v)
    s = s.replace("\\", "\\\\").replace("'", "\\'").replace("\n", "\\n").replace("\r", "\\r").replace("\x00", "\\0").replace("\x1a", "\\Z")
    return "'" + s + "'"


def main():
    db = sqlite3.connect(SRC)
    tables = [r[0] for r in db.execute("select name from sqlite_master where type='table' and name not like 'sqlite_%' order by name")]
    # Skipped tables are still created (the app needs them) but get no rows.

    demo_ids = [r[0] for r in db.execute("select id from users where email like ?", ("%" + DEMO_EMAIL_SUFFIX,))]
    lines = [
        "-- MAP website database (MySQL / MariaDB). Generated from the local SQLite database.",
        "-- Import into an EMPTY database in phpMyAdmin (Import tab). Contains real personal data: keep it private.",
        "SET NAMES utf8mb4;",
        "SET FOREIGN_KEY_CHECKS=0;",
        "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';",
        "",
    ]
    counts = {}
    extra = list(lines[:6])
    for t in tables:
        start = len(lines)
        cols = db.execute(f'pragma table_info("{t}")').fetchall()  # cid, name, type, notnull, dflt, pk
        pks = [c for c in cols if c[5]]
        single_int_pk = len(pks) == 1 and "int" in (pks[0][2] or "").lower()
        defs = []
        for _, name, decl, notnull, dflt, pk in cols:
            if single_int_pk and pk:
                defs.append(f"  {q(name)} BIGINT UNSIGNED NOT NULL AUTO_INCREMENT")
                continue
            part = f"  {q(name)} {mysql_type(decl)}"
            part += " NOT NULL" if notnull else " NULL"
            if dflt is not None:
                part += f" DEFAULT {dflt}"
            defs.append(part)
        if pks:
            defs.append("  PRIMARY KEY (" + ", ".join(q(c[1]) for c in sorted(pks, key=lambda c: c[5])) + ")")
        for _, iname, unique, origin, _p in db.execute(f'pragma index_list("{t}")').fetchall():
            if origin == "pk":
                continue
            icols = [r[2] for r in db.execute(f'pragma index_info("{iname}")').fetchall()]
            key = q((t + "_" + iname)[:64])
            defs.append(f"  {'UNIQUE ' if unique else ''}KEY {key} (" + ", ".join(q(c) for c in icols) + ")")
        lines.append(f"DROP TABLE IF EXISTS {q(t)};")
        lines.append(f"CREATE TABLE {q(t)} (\n" + ",\n".join(defs) + "\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;")
        lines.append("")
        if t in SKIP_TABLES:
            extra.extend(lines[start:])

        names = [c[1] for c in cols]
        where, params = "", ()
        if t == "users" and demo_ids:
            where = " where id not in (%s)" % ",".join("?" * len(demo_ids))
            params = tuple(demo_ids)
        if t == "model_has_roles" and demo_ids:
            where = " where model_id not in (%s)" % ",".join("?" * len(demo_ids))
            params = tuple(demo_ids)
        rows = [] if t in SKIP_TABLES else db.execute(f'select * from "{t}"{where}', params).fetchall()
        counts[t] = len(rows)
        for i in range(0, len(rows), 100):
            chunk = rows[i:i + 100]
            lines.append(f"INSERT INTO {q(t)} (" + ", ".join(q(n) for n in names) + ") VALUES")
            lines.append(",\n".join("(" + ", ".join(literal(v) for v in r) + ")" for r in chunk) + ";")
        lines.append("")
    lines.append("SET FOREIGN_KEY_CHECKS=1;")
    extra.append("SET FOREIGN_KEY_CHECKS=1;")
    extra_text = "-- Empty tables the app needs (sessions, cache, jobs, audit_logs ...).\n" + "\n".join(extra) + "\n"
    with open(OUT.replace(".sql", "_extra_tables.sql"), "w", encoding="utf-8", newline="\n") as f:
        f.write(extra_text)
    text = "\n".join(lines) + "\n"
    with open(OUT, "w", encoding="utf-8", newline="\n") as f:
        f.write(text)
    with gzip.open(OUT + ".gz", "wt", encoding="utf-8", newline="\n") as f:
        f.write(text)
    print({k: v for k, v in counts.items() if v})
    print("wrote", OUT, f"{len(text) / 1024:.0f} KB")


main()
