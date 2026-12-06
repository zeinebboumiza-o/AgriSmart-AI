#!/usr/bin/env python3
"""
Vérifications STATIQUES du module Formations (aucune exécution de PHP ni de MySQL requise ; Python 3.8+, bibliothèque standard).

    python3 tests/static_checks.py            (depuis la racine du module)

Ce que le script contrôle :
  1. équilibre des accolades / parenthèses / crochets de chaque fichier PHP (analyse « allégée » : ce N'EST PAS `php -l`) ;
     si l'exécutable `php` est disponible, `php -l` est AUSSI lancé sur chaque fichier ;
  2. chaque require / include __DIR__ . '...' pointe vers un fichier existant ;
  3. routes : contrôleur et méthode existent, permissions et rôles déclarés sont valides (permissions présentes dans install.sql) ;
  4. chaque url('x') / redirect('x') littéral correspond à une route (les routes « facultatives » du projet principal sont listées à part) ;
  5. chaque asset('...') littéral et chaque extraCss / extraJs existent ;
  6. SQL : toutes les tables utilisées existent dans install.sql, clés étrangères dans le bon ordre, colonnes des INSERT / UPDATE
     et des références alias.colonne présentes dans les tables ;
  7. aucune trace de chemin absolu ni de nom de l'ancien projet.
Code de sortie : 0 si aucune erreur, 1 sinon.
"""
import os, re, subprocess, shutil, sys

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
errors, warnings, infos = [], [], []


def err(m): errors.append(m)
def warn(m): warnings.append(m)
def info(m): infos.append(m)


def read(p):
    with open(p, encoding='utf-8') as f:
        return f.read()


def rel(p):
    return os.path.relpath(p, ROOT).replace(os.sep, '/')


php_files = []
for d, dirs, files in os.walk(ROOT):
    dirs[:] = [x for x in dirs if x not in ('.git', 'vendor')]
    for f in files:
        if f.endswith('.php') or f.endswith('.php.example'):
            php_files.append(os.path.join(d, f))
php_files.sort()
own_php = [p for p in php_files if '/lib/phpmailer/' not in p.replace(os.sep, '/')]

# --------------------------------------------------------------------------- 1. équilibre des délimiteurs
def balance(src):
    """Retourne un message d'erreur ou None. Gère HTML intégré, chaînes, commentaires et heredoc/nowdoc."""
    i, n = 0, len(src)
    php = False
    stack = []
    pairs = {')': '(', ']': '[', '}': '{'}
    line = 1
    while i < n:
        c = src[i]
        if not php:
            m = re.compile(r'<\?(php\b|=)').search(src, i)
            if not m:
                break
            line += src.count('\n', i, m.end())
            i = m.end()
            php = True
            continue
        if c == '\n':
            line += 1; i += 1; continue
        if src.startswith('?>', i):
            php = False; i += 2; continue
        if c == '#' and not src.startswith('#[', i) or src.startswith('//', i):
            j = i
            while j < n and src[j] != '\n' and not src.startswith('?>', j):
                j += 1
            i = j; continue
        if src.startswith('/*', i):
            j = src.find('*/', i + 2)
            if j < 0: return 'commentaire /* non fermé (ligne %d)' % line
            line += src.count('\n', i, j); i = j + 2; continue
        if src.startswith('<<<', i):
            m = re.compile(r"<<<[ \t]*(['\"]?)(\w+)\1\r?\n").match(src, i)
            if m:
                label = m.group(2)
                e = re.compile(r'^[ \t]*' + label + r'\b', re.M).search(src, m.end())
                if not e: return 'heredoc %s non fermé (ligne %d)' % (label, line)
                line += src.count('\n', i, e.end()); i = e.end(); continue
        if c in ('"', "'"):
            q = c; j = i + 1
            while j < n:
                if src[j] == '\\': j += 2; continue
                if src[j] == q: break
                j += 1
            if j >= n: return 'chaîne non fermée (ligne %d)' % line
            line += src.count('\n', i, j); i = j + 1; continue
        if c in '([{':
            stack.append((c, line))
        elif c in ')]}':
            if not stack or stack[-1][0] != pairs[c]:
                return "'%s' inattendu (ligne %d)" % (c, line)
            stack.pop()
        i += 1
    if stack:
        return "'%s' ouvert ligne %d jamais fermé" % (stack[-1][0], stack[-1][1])
    return None


for p in own_php:
    m = balance(read(p))
    if m: err('[équilibre] %s : %s' % (rel(p), m))
info('PHP : %d fichiers du module analysés (hors lib/phpmailer)' % len(own_php))

php_bin = shutil.which('php')
if php_bin:
    bad = 0
    for p in php_files:
        r = subprocess.run([php_bin, '-l', p], capture_output=True, text=True)
        if r.returncode != 0:
            bad += 1; err('[php -l] %s : %s' % (rel(p), (r.stdout + r.stderr).strip().splitlines()[0]))
    info('php -l exécuté sur %d fichiers (%d en erreur)' % (len(php_files), bad))
else:
    warn("`php` introuvable dans le PATH : `php -l` NON exécuté (sous XAMPP, ajoutez C:\\xampp\\php au PATH puis relancez ce script).")

# --------------------------------------------------------------------------- 2. require / include
inc = re.compile(r"(?:require|include)(?:_once)?\s*\(?\s*__DIR__\s*\.\s*'([^']+)'")
for p in own_php:
    for m in inc.finditer(read(p)):
        if m.group(1).endswith('/'):
            continue   # chemin construit dynamiquement (ex. views/ . $view . .php) : non vérifiable statiquement
        t = os.path.normpath(os.path.join(os.path.dirname(p), m.group(1).lstrip('/')))
        if not os.path.isfile(t):
            err('[include] %s : fichier introuvable %s' % (rel(p), m.group(1)))

# --------------------------------------------------------------------------- SQL : lecture de install.sql
sql_path = os.path.join(ROOT, 'database', 'install.sql')
sql = read(sql_path)
tables, order = {}, []
for m in re.finditer(r'CREATE TABLE IF NOT EXISTS (\w+) \((.*?)\) ENGINE=', sql, re.S):
    name, body = m.group(1), m.group(2)
    cols = {}
    fks, idx = [], []
    for ln in body.split('\n'):
        s = ln.strip().rstrip(',')
        if not s: continue
        if re.match(r'(PRIMARY KEY|UNIQUE KEY|UNIQUE|KEY|INDEX|FOREIGN KEY|CONSTRAINT)\b', s) or s.startswith('INDEX'):
            pass
        else:
            cm = re.match(r'(\w+)\s+\w', s)
            if cm: cols[cm.group(1)] = s
        for fk in re.finditer(r'FOREIGN KEY \((\w+)\) REFERENCES (\w+)\((\w+)\)', s):
            fks.append(fk.groups())
        for ix in re.finditer(r'(?:UNIQUE KEY \w+|PRIMARY KEY|INDEX \w+|KEY \w+)\s*\(([^)]*)\)', s):
            idx.append([c.strip() for c in ix.group(1).split(',')])
    inline_pk = [c for c, d in cols.items() if 'PRIMARY KEY' in d]
    tables[name] = {'cols': cols, 'fks': fks, 'idx': idx, 'pos': m.start()}
    order.append(name)
for name, t in tables.items():
    for col, ref, rcol in t['fks']:
        if col not in t['cols']: err('[sql] %s : clé étrangère sur colonne inconnue %s' % (name, col))
        if ref not in tables: err('[sql] %s : référence vers table inconnue %s' % (name, ref)); continue
        if tables[ref]['pos'] > t['pos']: err('[sql] %s référence %s créée plus loin dans le script' % (name, ref))
        if rcol not in tables[ref]['cols']: err('[sql] %s.%s référence %s.%s inexistante' % (name, col, ref, rcol))
    for cols in t['idx']:
        for c in cols:
            if c not in t['cols']: err('[sql] %s : index sur colonne inconnue %s' % (name, c))
drops = set(re.findall(r'DROP TABLE IF EXISTS (\w+);', sql))
if drops != set(tables): err('[sql] DROP TABLE et CREATE TABLE ne portent pas sur les mêmes tables : %s' % sorted(drops ^ set(tables)))
info('SQL : %d tables dans install.sql (%s)' % (len(tables), ', '.join(order)))

perm_codes = set(re.findall(r"\('([a-z_.]+)','[^']*','M\d'\)", sql))

def check_insert_columns(text, where):
    for m in re.finditer(r'INSERT\s+(?:IGNORE\s+)?INTO\s+(\w+)\s*\(([^)]*)\)', text):
        t, cols = m.group(1), [c.strip() for c in m.group(2).split(',')]
        if t not in tables:
            err('[sql] %s : INSERT dans une table inconnue %s' % (where, t)); continue
        for c in cols:
            if re.fullmatch(r'\w+', c) and c not in tables[t]['cols']:
                err('[sql] %s : colonne %s.%s inexistante (INSERT)' % (where, t, c))

check_insert_columns(sql, 'install.sql')
demo_path = os.path.join(ROOT, 'database', 'demo_data.sql')
if os.path.isfile(demo_path):
    check_insert_columns(read(demo_path), 'demo_data.sql')

# --------------------------------------------------------------------------- 3. routes
routes_txt = read(os.path.join(ROOT, 'routes', 'routes.php'))
routes = {}
for m in re.finditer(r"'(\w+)'\s*=>\s*\['(\w+)',\s*'(\w+)',\s*'([^']+)'\]", routes_txt):
    routes[m.group(1)] = (m.group(2), m.group(3), m.group(4))
info('Routes : %d déclarées' % len(routes))
cls_cache = {}
for act, (ctl, meth, acc) in routes.items():
    f = os.path.join(ROOT, 'controllers', ctl + '.php')
    if not os.path.isfile(f):
        err('[route] %s : contrôleur absent %s' % (act, ctl)); continue
    src = cls_cache.setdefault(f, read(f))
    if not re.search(r'class\s+' + ctl + r'\b', src): err('[route] %s : classe %s non déclarée' % (act, ctl))
    if not re.search(r'public\s+function\s+' + meth + r'\s*\(', src): err('[route] %s : méthode publique %s::%s absente' % (act, ctl, meth))
    if acc.startswith('perm:'):
        if acc[5:] not in perm_codes: err('[route] %s : permission %s absente de install.sql' % (act, acc[5:]))
    elif acc.startswith('role:'):
        for r_ in acc[5:].split(','):
            if r_ not in ('agriculteur', 'admin', 'specialiste'): err('[route] %s : rôle inconnu %s' % (act, r_))
    elif acc not in ('public', 'guest', 'auth'):
        err('[route] %s : type d\'accès inconnu %s' % (act, acc))

# --------------------------------------------------------------------------- 4. url() / redirect()
OPTIONAL = {'profil', 'exploitation_create', 'user_show', 'register', 'forgot', 'parcelles', 'reset', 'admin_settings'}   # routes du projet principal : appelées uniquement derrière route_exists()
call = re.compile(r"\b(?:url|redirect|route_exists)\(\s*'([a-z_]+)'")
used_optional = {}
for p in own_php:
    src_p = read(p)
    for m in call.finditer(src_p):
        a = m.group(1)
        if a in routes: continue
        if a in OPTIONAL:
            used_optional.setdefault(a, set()).add(rel(p))
            if "route_exists('%s')" % a not in src_p:
                err('[url] %s : route facultative « %s » utilisée sans garde route_exists(\'%s\')' % (rel(p), a, a))
            continue
        err('[url] %s : route inconnue « %s »' % (rel(p), a))
for a, fs in sorted(used_optional.items()):
    info('Route facultative « %s » (absente du module, appelée avec garde route_exists) : %s' % (a, ', '.join(sorted(fs))))
for d, _, files in os.walk(os.path.join(ROOT, 'public', 'assets', 'js')):
    for f in files:
        if f.endswith('.js') and 'vendor' not in d:
            for m in re.finditer(r'action=([a-z_]+)', read(os.path.join(d, f))):
                if m.group(1) not in routes: err('[js] %s : action « %s » inconnue' % (f, m.group(1)))
for p in own_php:
    for m in re.finditer(r'\?action=([a-z_]+)', read(p)):
        if m.group(1) not in routes and m.group(1) not in OPTIONAL: err('[url] %s : lien ?action=%s inconnu' % (rel(p), m.group(1)))

# --------------------------------------------------------------------------- 5. assets
for p in own_php:
    src = read(p)
    for m in re.finditer(r"\basset\(\s*'([^']+)'", src):
        a = m.group(1)
        if a in ('css/', 'js/', 'img/'): continue
        if not os.path.isfile(os.path.join(ROOT, 'public', 'assets', a)): err('[asset] %s : %s introuvable' % (rel(p), a))
    for m in re.finditer(r"'extraCss'\s*=>\s*\[([^\]]*)\]", src):
        for a in re.findall(r"'([^']+)'", m.group(1)):
            if not os.path.isfile(os.path.join(ROOT, 'public', 'assets', 'css', a)): err('[asset] %s : css/%s introuvable' % (rel(p), a))
    for m in re.finditer(r"'extraJs'\s*=>\s*\[([^\]]*)\]", src):
        for a in re.findall(r"'([^']+)'", m.group(1)):
            if not os.path.isfile(os.path.join(ROOT, 'public', 'assets', 'js', a)): err('[asset] %s : js/%s introuvable' % (rel(p), a))
    for m in re.finditer(r"\billustration\(\s*'([^']+)'", src):
        if not os.path.isfile(os.path.join(ROOT, 'public', 'assets', 'img', m.group(1))): err('[asset] %s : img/%s introuvable' % (rel(p), m.group(1)))
for f in os.listdir(os.path.join(ROOT, 'public', 'assets', 'css')):
    for m in re.finditer(r'url\((?:"|\')?(\.\./[^)"\']+)', read(os.path.join(ROOT, 'public', 'assets', 'css', f))):
        t = os.path.normpath(os.path.join(ROOT, 'public', 'assets', 'css', m.group(1)))
        if not os.path.isfile(t): err('[asset] css/%s : ressource %s introuvable' % (f, m.group(1)))

# --------------------------------------------------------------------------- 6. SQL embarqué dans le PHP
KW = {'WHERE', 'ON', 'LEFT', 'RIGHT', 'INNER', 'JOIN', 'SET', 'ORDER', 'GROUP', 'LIMIT', 'FOR', 'AND', 'OR', 'USING', 'AS', 'VALUES', 'SELECT', 'HAVING', 'UNION', 'OFFSET', 'DUAL', 'NOT', 'IN', 'EXISTS', 'CASE', 'WHEN', 'THEN', 'ELSE', 'END'}
lit = re.compile(r"'((?:[^'\\]|\\.)*)'|\"((?:[^\"\\]|\\.)*)\"", re.S)
sqlish = re.compile(r'\b(SELECT|INSERT\s+(?:IGNORE\s+)?INTO|UPDATE\s+\w+\s+SET|DELETE\s+FROM)\b')
used_tables = set()
for p in own_php:
    if '/views/' in p.replace(os.sep, '/') and '/formations/' not in p.replace(os.sep, '/'):
        pass
    src = read(p)
    strings, all_lits = [], []
    for m in lit.finditer(src):
        s = m.group(1) if m.group(1) is not None else m.group(2)
        all_lits.append(s.replace("\\'", "'"))
        if sqlish.search(s):
            strings.append(s.replace("\\'", "'"))
    if not strings: continue
    alias = {}
    for s in strings:
        for m in re.finditer(r'\b(?:FROM|JOIN)\s+(\w+)(?:\s+(?:AS\s+)?(\w+))?', s):
            t, a = m.group(1), m.group(2)
            if t.upper() in KW or t not in tables:
                if t not in tables and t.upper() not in KW and t.lower() == t and sqlish.search(s) and not t.startswith('php'):
                    err('[sql] %s : table inconnue « %s »' % (rel(p), t))
                continue
            used_tables.add(t)
            alias.setdefault(t, set()).add(t)
            if a and a.upper() not in KW:
                alias.setdefault(a, set()).add(t)
        for m in re.finditer(r'\bUPDATE\s+(\w+)\s+SET\b(.*?)(?:\bWHERE\b|$)', s, re.S):
            t = m.group(1)
            if t not in tables: err('[sql] %s : UPDATE sur table inconnue %s' % (rel(p), t)); continue
            used_tables.add(t)
            for c in re.finditer(r'(?:^|,)\s*(\w+)\s*=', m.group(2)):
                if c.group(1) not in tables[t]['cols']: err('[sql] %s : colonne %s.%s inexistante (UPDATE)' % (rel(p), t, c.group(1)))
        for m in re.finditer(r'\bDELETE\s+FROM\s+(\w+)', s):
            if m.group(1) not in tables: err('[sql] %s : DELETE sur table inconnue %s' % (rel(p), m.group(1)))
        check_insert_columns(s, rel(p))
    for s in all_lits:   # tous les littéraux (les fragments de clause WHERE / ORDER BY ne contiennent pas de verbe SQL)
        for m in re.finditer(r'(?<![\w$>:/.-])([a-z]\w{0,3})\.([a-z_]\w*)\b(?!\()', s):
            a, c = m.group(1), m.group(2)
            if a not in alias or c == '*': continue
            if not any(c in tables[t]['cols'] for t in alias[a]):
                # colonnes calculées exposées par une sous-requête (alias dérivé) : tolérées si l'alias n'est pas une vraie table de ce fichier
                err('[sql] %s : colonne %s.%s introuvable (tables possibles : %s)' % (rel(p), a, c, ', '.join(sorted(alias[a]))))
info('SQL embarqué : tables effectivement interrogées par le code : %s' % ', '.join(sorted(used_tables)))
missing = sorted(t for t in used_tables if t not in tables)
if missing: err('[sql] tables utilisées mais absentes de install.sql : %s' % missing)

# --------------------------------------------------------------------------- 7. chemins absolus / ancien projet
bad_pat = re.compile(r'(AgriSmartAI_FINAL|agrismart_ai\b|[A-Za-z]:\\\\|/Users/|/home/\w+|/var/www/|C:/xampp/htdocs)')
for d, dirs, files in os.walk(ROOT):
    dirs[:] = [x for x in dirs if x not in ('.git', 'vendor', 'phpmailer')]
    for f in files:
        if f.endswith(('.png', '.jpg', '.woff', '.woff2', '.zip', '.js')) and not f.startswith('formations'):
            continue
        p = os.path.join(d, f)
        if p == os.path.abspath(__file__): continue
        try: t = read(p)
        except Exception: continue
        for m in bad_pat.finditer(t):
            ln = t.count('\n', 0, m.start()) + 1
            # mentions explicites et volontaires de l'ancien projet dans la documentation
            if f.endswith('.md') or f.endswith('.sql'): continue
            err('[chemin] %s:%d : « %s »' % (rel(p), ln, m.group(0)))

# --------------------------------------------------------------------------- bilan
for m in infos: print('  ·', m)
for m in warnings: print('  ! AVERTISSEMENT :', m)
for m in errors: print('  ✘ ERREUR :', m)
print('\nRésultat : %d erreur(s), %d avertissement(s).' % (len(errors), len(warnings)))
sys.exit(1 if errors else 0)
