#!/usr/bin/env bash
cd "$(dirname "$0")/.."
PORT=8098; B="http://127.0.0.1:$PORT/index.php"; PASS=0; FAIL=0
php -S 127.0.0.1:$PORT >/tmp/phpserver_m1.log 2>&1 & SRV=$!; sleep 1.5
J=$(mktemp -d)
ok(){ if [ "$2" = "1" ]; then echo "  ✔ $1"; PASS=$((PASS+1)); else echo "  ✘ $1"; FAIL=$((FAIL+1)); fi; }
t(){ [ "$1" = "1" ] || [ "$1" = "0" ] && echo $1; }
yes(){ if eval "$1"; then echo 1; else echo 0; fi; }
tok(){ curl -s -b $J/$1 -c $J/$1 "$B?action=$2" | grep -o 'name="csrf_token" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
code(){ curl -s -o /dev/null -w '%{http_code}' -b $J/$1 -c $J/$1 "$B?action=$2"; }
codeq(){ curl -s -o /dev/null -w '%{http_code}' -b $J/$1 -c $J/$1 "$B?$2"; }
page(){ curl -s -b $J/$1 -c $J/$1 "$B?$2"; }
login(){ T=$(tok $1 login); local R=${4:-$(mysql -u root -N agrismart_ai -e "SELECT role FROM users WHERE email='$2'" 2>/dev/null)}; curl -s -o /dev/null -w '%{http_code}|%{redirect_url}' -b $J/$1 -c $J/$1 -d "csrf_token=$T&email=$2&password=$3&role=${R:-agriculteur}" "$B?action=login"; }
post(){ # post jar action tokenfrom data...
  local jar=$1 act=$2 from=$3; shift 3; local T=$(tok $jar $from)
  curl -s -o /dev/null -w '%{http_code}' -b $J/$jar -c $J/$jar --data-urlencode "csrf_token=$T" "$@" "$B?action=$act"; }
sql(){ mysql -u root -N agrismart_ai -e "$1"; }
rows(){ grep -c 'class="users-table"' >/dev/null; }

sql "DELETE FROM users WHERE username LIKE 'tm1_%'; UPDATE users SET statut='actif',role='agriculteur' WHERE username='karim'; UPDATE users SET statut='actif' WHERE username IN ('admin','specialiste');"
login adm admin@agrismart.local AgriSmart@2026 >/dev/null
login usr karim@agrismart.local AgriSmart@2026 >/dev/null

echo "== Contrôle d'accès"
ok "Anonyme sur la liste -> redirection login" $(yes "curl -s -o /dev/null -w '%{redirect_url}' '$B?action=users' | grep -q action=login")
ok "Agriculteur sur la liste -> 403" $(yes "[ \$(code usr users) = 403 ]")
ok "Agriculteur sur création -> 403" $(yes "[ \$(code usr user_create) = 403 ]")
ok "Admin sur la liste -> 200" $(yes "[ \$(code adm users) = 200 ]")
ok "Spécialiste sur la liste -> 403" $(login sp specialiste@agrismart.local AgriSmart@2026 >/dev/null; yes "[ \$(code sp users) = 403 ]")

echo "== 1. CRUD : création"
ok "Création sans CSRF refusée" $(yes "curl -s -b $J/adm -d 'username=tm1_x&email=tm1_x@t.tn&password=Passw0rd1&password_confirm=Passw0rd1&role=agriculteur&statut=actif&langue=fr' '$B?action=user_create' | grep -q 'Jeton de sécurité'")
post adm user_create user_create -d "username=tm1_a&email=tm1_a@t.tn&password=Passw0rd1&password_confirm=Passw0rd1&role=specialiste&statut=actif&langue=fr&gouvernorat=Sfax&telephone=%2B216+20+111+222" >/dev/null
ok "Compte créé avec le rôle choisi par l'admin" $(yes "[ \"\$(sql \"SELECT role FROM users WHERE username='tm1_a'\")\" = specialiste ]")
ok "Mot de passe haché (\$2y\$)" $(yes "[ \"\$(sql \"SELECT LEFT(password,4) FROM users WHERE username='tm1_a'\")\" = '\$2y\$' ]")
ok "Connexion possible avec le nouveau compte" $(yes "login tn1 tm1_a@t.tn Passw0rd1 | grep -q action=specialist")
curl -s -b $J/adm -c $J/adm --data-urlencode "csrf_token=$(tok adm user_create)" -d "username=tm1_a&email=autre@t.tn&password=Passw0rd1&password_confirm=Passw0rd1&role=agriculteur&statut=actif&langue=fr" "$B?action=user_create" > $J/r.html
ok "Doublon (username) refusé" $(yes "cat $J/r.html | grep -q 'déjà utilisé'")
curl -s -b $J/adm -c $J/adm --data-urlencode "csrf_token=$(tok adm user_create)" -d "username=tm1_b&email=tm1_b@t.tn&password=court&password_confirm=court&role=agriculteur&statut=actif&langue=fr" "$B?action=user_create" > $J/r.html
ok "Mot de passe < 8 caractères refusé" $(yes "cat $J/r.html | grep -q '8 caractères'")
curl -s -b $J/adm -c $J/adm --data-urlencode "csrf_token=$(tok adm user_create)" -d "username=tm1_b&email=tm1_b@t.tn&password=Passw0rd1&password_confirm=Passw0rd1&role=superadmin&statut=actif&langue=fr" "$B?action=user_create" > $J/r.html
ok "Rôle hors liste refusé" $(yes "cat $J/r.html | grep -q 'Rôle invalide'")
curl -s -b $J/adm -c $J/adm --data-urlencode "csrf_token=$(tok adm user_create)" --data-urlencode "username=<script>alert(1)</script>" -d "email=tm1_c@t.tn&password=Passw0rd1&password_confirm=Passw0rd1&role=agriculteur&statut=actif&langue=fr" "$B?action=user_create" > $J/r.html
ok "Nom <script> refusé et réaffiché échappé" $(yes "cat $J/r.html | grep -q '3 à 50' && ! cat $J/r.html | grep -q '<script>alert'")

echo "== 1. CRUD : lecture / modification"
ID=$(sql "SELECT id FROM users WHERE username='tm1_a'")
ok "Page profil (admin) 200" $(yes "[ \$(code adm 'user_show&id=$ID') = 200 ]")
ok "Utilisateur inexistant -> 404" $(yes "[ \$(code adm 'user_show&id=999999') = 404 ]")
ok "id non numérique -> 404" $(yes "[ \$(code adm 'user_show&id=abc') = 404 ]")
post adm "user_edit&id=$ID" "user_edit&id=$ID" -d "username=tm1_a2&email=tm1_a@t.tn&role=agriculteur&statut=actif&langue=fr&nom=Dupont&prenom=Jean&gouvernorat=Tunis&telephone=" >/dev/null
ok "Modification enregistrée (username, rôle, nom)" $(yes "[ \"\$(sql \"SELECT CONCAT(username,role,nom) FROM users WHERE id=$ID\")\" = 'tm1_a2agriculteurDupont' ]")
ok "Changement de rôle journalisé + notification" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM audit_log WHERE action='role_change'\")\" -ge 1 ] && [ \"\$(sql \"SELECT COUNT(*) FROM notifications WHERE user_id=$ID\")\" -ge 1 ]")
H1=$(sql "SELECT password FROM users WHERE id=$ID")
post adm "user_edit&id=$ID" "user_edit&id=$ID" -d "username=tm1_a2&email=tm1_a@t.tn&role=agriculteur&statut=actif&langue=fr&password=NouveauPass9" >/dev/null
ok "Mot de passe réinitialisé par l'admin (nouveau hash)" $(yes "[ \"\$(sql \"SELECT password FROM users WHERE id=$ID\")\" != \"$H1\" ] && login tn2 tm1_a@t.tn NouveauPass9 | grep -q action=dashboard")

echo "== 5. Activation / désactivation"
login tn3 tm1_a@t.tn NouveauPass9 >/dev/null
post adm user_toggle users -d "id=$ID" >/dev/null
ok "Compte désactivé (statut=suspendu)" $(yes "[ \"\$(sql \"SELECT statut FROM users WHERE id=$ID\")\" = suspendu ]")
ok "Session ouverte éjectée à la requête suivante" $(yes "curl -s -o /dev/null -w '%{redirect_url}' -b $J/tn3 '$B?action=dashboard' | grep -q action=login")
ok "Connexion refusée pour compte désactivé" $(yes "login tn4 tm1_a@t.tn NouveauPass9 | grep -q '^200'")
post adm user_toggle users -d "id=$ID" >/dev/null
ok "Compte réactivé puis connexion de nouveau possible" $(yes "[ \"\$(sql \"SELECT statut FROM users WHERE id=$ID\")\" = actif ] && login tn5 tm1_a@t.tn NouveauPass9 | grep -q action=dashboard")
ok "Toggle en GET refusé (405)" $(yes "[ \$(code adm \"user_toggle&id=$ID\") = 405 ]")
ok "Toggle sans CSRF refusé (403)" $(yes "[ \$(curl -s -o /dev/null -w '%{http_code}' -b $J/adm -d id=$ID '$B?action=user_toggle') = 403 ]")
ok "Agriculteur ne peut pas désactiver (403)" $(yes "[ \$(post usr user_toggle dashboard -d id=$ID) = 403 ]")
ADMID=$(sql "SELECT id FROM users WHERE username='admin'")
post adm user_toggle users -d "id=$ADMID" >/dev/null
ok "Auto-désactivation refusée" $(yes "[ \"\$(sql \"SELECT statut FROM users WHERE id=$ADMID\")\" = actif ]")

echo "== Garde-fous dernier administrateur"
post adm "user_edit&id=$ADMID" "user_edit&id=$ADMID" -d "username=admin&email=admin@agrismart.local&role=agriculteur&statut=actif&langue=fr" >/dev/null
ok "Rétrogradation du dernier admin refusée" $(yes "[ \"\$(sql \"SELECT role FROM users WHERE id=$ADMID\")\" = admin ]")
post adm user_delete users -d "id=$ADMID" >/dev/null
ok "Auto-suppression refusée" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM users WHERE id=$ADMID\")\" = 1 ]")
sql "UPDATE users SET role='admin' WHERE id=$ID"
post adm user_toggle users -d "id=$ADMID" >/dev/null
sql "UPDATE users SET role='agriculteur' WHERE id=$ID"

echo "== 1. CRUD : suppression"
post adm user_delete users -d "id=$ID" >/dev/null
ok "Compte supprimé" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM users WHERE id=$ID\")\" = 0 ]")
ok "Suppression journalisée" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM audit_log WHERE action='user_delete'\")\" -ge 1 ]")
ok "Suppression en GET refusée (405)" $(yes "[ \$(code adm 'user_delete&id=1') = 405 ]")

echo "== 3. Recherche avancée / tri"
TOT=$(sql "SELECT COUNT(*) FROM users")
n(){ page adm "$1" | grep -o '<b>[0-9]*</b> utilisateur' | grep -o '[0-9]*'; }
ok "Sans filtre : total = base ($TOT)" $(yes "[ \"\$(n action=users)\" = $TOT ]")
ok "Recherche par texte (demo1)" $(yes "[ \"\$(n 'action=users&q=demo1')\" = \"\$(sql \"SELECT COUNT(*) FROM users WHERE username LIKE '%demo1%' OR email LIKE '%demo1%' OR nom LIKE '%demo1%' OR prenom LIKE '%demo1%' OR telephone LIKE '%demo1%'\")\" ]")
ok "Filtre rôle=specialiste" $(yes "[ \"\$(n 'action=users&role=specialiste')\" = \"\$(sql \"SELECT COUNT(*) FROM users WHERE role='specialiste'\")\" ]")
ok "Filtre statut=suspendu" $(yes "[ \"\$(n 'action=users&statut=suspendu')\" = \"\$(sql \"SELECT COUNT(*) FROM users WHERE statut='suspendu'\")\" ]")
ok "Combinaison rôle + statut + gouvernorat" $(yes "[ \"\$(n 'action=users&role=agriculteur&statut=actif&gouvernorat=Sfax')\" = \"\$(sql \"SELECT COUNT(*) FROM users WHERE role='agriculteur' AND statut='actif' AND gouvernorat='Sfax'\")\" ]")
ok "Filtre période d'inscription" $(yes "[ \"\$(n 'action=users&from=2026-02-01&to=2026-03-31')\" = \"\$(sql \"SELECT COUNT(*) FROM users WHERE created_at BETWEEN '2026-02-01 00:00:00' AND '2026-03-31 23:59:59'\")\" ]")
ok "Filtre jamais connectés" $(yes "[ \"\$(n 'action=users&never=1')\" = \"\$(sql \"SELECT COUNT(*) FROM users WHERE last_login_at IS NULL\")\" ]")
ok "Les % et _ de la recherche sont littéraux (q=%)" $(yes "[ \"\$(n 'action=users&q=%25')\" = 0 ]")
ok "Injection SQL dans q neutralisée (0 résultat, pas d'erreur)" $(yes "page adm \"action=users&q=%27+OR+%271%27%3D%271\" | grep -q 'Aucun utilisateur'")
ok "Injection SQL dans sort ignorée (tri par défaut)" $(yes "[ \$(codeq adm 'action=users&sort=id;DROP+TABLE+users&dir=asc') = 200 ] && [ \"\$(sql 'SELECT COUNT(*) FROM users')\" -ge 1 ]")
ok "Valeurs de filtre invalides ignorées (role=zzz)" $(yes "[ \"\$(n 'action=users&role=zzz')\" = $TOT ]")
FIRST=$(page adm 'action=users&sort=username&dir=desc&per=50' | grep -o '<b>[^<]*</b></a>' | head -1 | sed 's/<[^>]*>//g')
ok "Tri username décroissant ($FIRST en tête)" $(yes "[ \"$FIRST\" = \"\$(sql 'SELECT username FROM users ORDER BY username DESC LIMIT 1')\" ]")
ok "Recherche : terme XSS réaffiché échappé" $(yes "! page adm 'action=users&q=%3Cscript%3Ealert(1)%3C/script%3E' | grep -q '<script>alert'")

echo "== 4. Pagination"
ok "10 lignes par défaut" $(yes "[ \"\$(page adm 'action=users' | grep -c '<tr>' )\" = 11 ]")
ok "per=20 → 20 lignes" $(yes "[ \"\$(page adm 'action=users&per=20' | grep -c '<tr>')\" = 21 ]")
ok "per=999 (hors liste) → retombe à 10" $(yes "[ \"\$(page adm 'action=users&per=999' | grep -c '<tr>')\" = 11 ]")
ok "Liens de pagination présents" $(yes "page adm 'action=users' | grep -q 'class=\"pagination\"'")
ok "Les filtres sont conservés dans les liens de page" $(yes "page adm 'action=users&role=agriculteur&per=10' | grep -o 'rel=\"next\"' | head -1 | grep -q next && page adm 'action=users&role=agriculteur&per=10' | grep 'rel=\"next\"' | grep -q 'role=agriculteur'")
ok "Page hors limites (page=999) → dernière page" $(yes "[ \$(codeq adm 'action=users&page=999') = 200 ] && page adm 'action=users&page=999' | grep -q 'aria-current=\"page\"'")
ok "page=-5 / page=abc tolérés" $(yes "[ \$(codeq adm 'action=users&page=-5') = 200 ] && [ \$(codeq adm 'action=users&page=abc') = 200 ]")
ok "Union des pages = total (aucun doublon / oubli)" $(yes "[ \"\$(for p in 1 2 3 4 5 6; do page adm \"action=users&per=10&page=\$p\" | grep -o 'user_show&amp;id=[0-9]*' ; done | sort -u | wc -l)\" = $TOT ]")

echo "== 2. Profil personnel"
ok "Profil (agriculteur) 200" $(yes "[ \$(code usr profil) = 200 ]")
ok "Profil (admin) 200" $(yes "[ \$(code adm profil) = 200 ]")
ok "Profil anonyme -> login" $(yes "curl -s -o /dev/null -w '%{redirect_url}' '$B?action=profil' | grep -q action=login")
post usr profil profil -d "username=karim&email=karim@agrismart.local&prenom=Karim&nom=Ben+Salah&telephone=%2B216+99+888+777&gouvernorat=Sousse&langue=ar&role=admin&statut=suspendu" >/dev/null
ok "Profil mis à jour (téléphone, gouvernorat, langue)" $(yes "[ \"\$(sql \"SELECT CONCAT(telephone,'|',gouvernorat,'|',langue) FROM users WHERE username='karim'\")\" = '+216 99 888 777|Sousse|ar' ]")
ok "Rôle/statut injectés dans le formulaire IGNORÉS (pas d'auto-promotion)" $(yes "[ \"\$(sql \"SELECT CONCAT(role,statut) FROM users WHERE username='karim'\")\" = agriculteuractif ]")
post usr profil profil -d "username=admin&email=karim@agrismart.local&langue=fr" >/dev/null
ok "Username déjà pris refusé" $(yes "[ \"\$(sql \"SELECT username FROM users WHERE email='karim@agrismart.local'\")\" = karim ]")
ok "Profil sans CSRF refusé" $(yes "curl -s -b $J/usr -d 'username=hack&email=karim@agrismart.local&langue=fr' '$B?action=profil' | grep -q 'Jeton de sécurité'")
ok "IDOR : id d'un autre utilisateur dans le POST sans effet" $(yes "post usr profil profil -d 'id=$ADMID&username=karim&email=karim@agrismart.local&langue=fr&prenom=Pirate' >/dev/null; [ \"\$(sql \"SELECT COALESCE(prenom,'') FROM users WHERE id=$ADMID\")\" != Pirate ]")
echo "  -- mot de passe"
curl -s -b $J/usr -c $J/usr --data-urlencode "csrf_token=$(tok usr profil)" -d "current_password=mauvais&new_password=Nouveau123&new_password_confirm=Nouveau123" "$B?action=profil_password" > $J/r.html
ok "Mot de passe actuel erroné refusé" $(yes "cat $J/r.html | grep -q 'actuel est incorrect'")
curl -s -b $J/usr -c $J/usr --data-urlencode "csrf_token=$(tok usr profil)" -d "current_password=AgriSmart@2026&new_password=Nouveau123&new_password_confirm=Different1" "$B?action=profil_password" > $J/r.html
ok "Confirmation différente refusée" $(yes "cat $J/r.html | grep -q 'confirmation ne correspond'")
OLDSID=$(grep PHPSESSID $J/usr | awk '{print $7}')
post usr profil_password profil -d "current_password=AgriSmart@2026&new_password=Nouveau123&new_password_confirm=Nouveau123" >/dev/null
ok "Mot de passe changé (ancien refusé, nouveau accepté)" $(yes "login pw1 karim@agrismart.local AgriSmart@2026 | grep -q '^200' && login pw2 karim@agrismart.local Nouveau123 | grep -q action=dashboard")
ok "Identifiant de session régénéré après changement" $(yes "[ \"\$(grep PHPSESSID $J/usr | awk '{print \$7}')\" != \"$OLDSID\" ]")
sql "UPDATE users SET password=(SELECT p FROM (SELECT password p FROM users WHERE username='admin') x) WHERE username='karim'"

echo "== Interface : pas de SQL/échappement oublié"
sql "INSERT INTO users (username,email,password,role) VALUES ('tm1_<b>x</b>','tm1_xss@t.tn','x','agriculteur')"
ok "Nom piégé échappé dans la liste" $(yes "page adm 'action=users&q=tm1_' | grep -q 'tm1_&lt;b&gt;x&lt;/b&gt;' && ! page adm 'action=users&q=tm1_' | grep -q 'tm1_<b>x'")
XID=$(sql "SELECT id FROM users WHERE email='tm1_xss@t.tn'")
ok "Nom piégé échappé dans la fiche" $(yes "! page adm \"action=user_show&id=$XID\" | grep -q '<b>x</b>'")
ok "Aucun script inline dans la liste (CSP)" $(yes "! page adm 'action=users' | grep -qi '<script>' ")

sql "DELETE FROM users WHERE username LIKE 'tm1_%' OR email LIKE 'tm1_%'; DELETE FROM audit_log; UPDATE users SET statut='actif' WHERE username IN ('admin','specialiste','karim');"
kill $SRV 2>/dev/null; rm -rf $J
echo; echo "Résultat : $PASS réussis, $FAIL échoués"; [ $FAIL -eq 0 ]
