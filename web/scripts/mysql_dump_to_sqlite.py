"""Load a mysqldump (.sql or .sql.gz) into a local SQLite file so the legacy importers can read it
without a MySQL server. Read-only with respect to the source: it only reads the dump file.
Columns are created untyped; values keep their text/number form.
usage: python mysql_dump_to_sqlite.py dump.sql.gz out.sqlite
"""
import gzip, re, sqlite3, sys, os

src, out = sys.argv[1], sys.argv[2]
text = (gzip.open(src, 'rt', encoding='latin-1') if src.endswith('.gz') else open(src, encoding='latin-1')).read()
if os.path.exists(out):
    os.remove(out)
db = sqlite3.connect(out)

for m in re.finditer(r"CREATE TABLE `(\w+)` \((.*?)\n\) ENGINE", text, re.S):
    cols = [re.match(r"\s*`(\w+)`", l).group(1) for l in m.group(2).split("\n") if re.match(r"\s*`\w+`", l)]
    db.execute(f"CREATE TABLE `{m.group(1)}` ({', '.join('`'+c+'`' for c in cols)})")

ESC = {'n': '\n', 'r': '\r', 't': '\t', '0': '\0', 'Z': '\x1a', 'b': '\b'}

def rows(values):
    i, n = 0, len(values)
    while i < n:
        while i < n and values[i] != '(':
            i += 1
        if i >= n:
            return
        i += 1
        row = []
        while True:
            while values[i] == ' ':
                i += 1
            if values[i] == "'":
                i += 1
                buf = []
                while True:
                    c = values[i]
                    if c == chr(92):
                        buf.append(ESC.get(values[i + 1], values[i + 1])); i += 2
                    elif c == "'":
                        if values[i + 1:i + 2] == "'":
                            buf.append("'"); i += 2
                        else:
                            i += 1; break
                    else:
                        buf.append(c); i += 1
                row.append(''.join(buf))
            else:
                j = i
                while values[j] not in ',)':
                    j += 1
                tok = values[i:j].strip(); i = j
                row.append(None if tok.upper() == 'NULL' else (float(tok) if re.fullmatch(r'-?\d+\.\d+', tok) else int(tok) if re.fullmatch(r'-?\d+', tok) else tok))
            if values[i] == ',':
                i += 1; continue
            i += 1
            break
        yield row

for m in re.finditer(r"INSERT INTO `(\w+)` \(([^)]*)\) VALUES (.*?);\n", text, re.S):
    cols = [c.strip().strip('`') for c in m.group(2).split(',')]
    for r in rows(m.group(3)):
        db.execute(f"INSERT INTO `{m.group(1)}` ({', '.join('`'+c+'`' for c in cols)}) VALUES ({','.join('?'*len(cols))})", r)
db.commit()
for (t,) in db.execute("select name from sqlite_master where type='table'").fetchall():
    print(t, db.execute(f"select count(*) from `{t}`").fetchone()[0])
