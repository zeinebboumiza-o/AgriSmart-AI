#!/usr/bin/env bash
cd "$(dirname "$0")/.."
PORT=8099; B="http://127.0.0.1:$PORT/index.php"; PASS=0; FAIL=0
php -S 127.0.0.1:$PORT >/tmp/phpserver.log 2>&1 & SRV=$!; sleep 1.5
J=$(mktemp -d)
ok(){ if [ "$2" = "1" ]; then echo "  ✔ $1"; PASS=$((PASS+1)); else echo "  ✘ $1"; FAIL=$((FAIL+1)); fi; }
tok(){ curl -s -b $J/$1 -c $J/$1 "$B?action=$2" | grep -o 'name="csrf_token" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
code(){ curl -s -o /dev/null -w '%{http_code}' -b $J/$1 -c $J/$1 "$B?action=$2"; }
login(){ T=$(tok $1 login); local R=${4:-$(mysql -u root -N agrismart_ai -e "SELECT role FROM users WHERE email='$2'" 2>/dev/null)}; curl -s -o /dev/null -w '%{http_code}|%{redirect_url}' -b $J/$1 -c $J/$1 -d "csrf_token=$T&email=$2&password=$3&role=${R:-agriculteur}" "$B?action=login"; }
mysql -u root agrismart_ai -e "DELETE FROM audit_log; DELETE FROM users WHERE email LIKE 'test_%'; UPDATE users SET statut='actif', role='agriculteur' WHERE username='karim';"

echo "== Pages publiques et routage"
ok "Accueil 200" $([ "$(code a home)" = 200 ] && echo 1 || echo 0)
ok "Action inconnue -> 404" $([ "$(code a nimportequoi)" = 404 ] && echo 1 || echo 0)
ok "Traversée de chemin refusée -> 404" $([ "$(code a '../config/config')" = 404 ] && echo 1 || echo 0)
H=$(curl -sI "$B?action=home")
ok "En-tête CSP présent" $(echo "$H" | grep -qi "Content-Security-Policy" && echo 1 || echo 0)
ok "X-Frame-Options DENY" $(echo "$H" | grep -qi "X-Frame-Options: DENY" && echo 1 || echo 0)
ok "Cookie HttpOnly + SameSite=Lax" $(echo "$H" | grep -i "Set-Cookie" | grep -qi "HttpOnly" && echo "$H" | grep -i "Set-Cookie" | grep -qi "SameSite=Lax" && echo 1 || echo 0)

echo "== Authentification"
R=$(login c1 karim@agrismart.local AgriSmart@2026); ok "Connexion agriculteur -> dashboard" $(echo "$R" | grep -q "302.*action=dashboard" && echo 1 || echo 0)
ok "Dashboard agriculteur 200" $([ "$(code c1 dashboard)" = 200 ] && echo 1 || echo 0)
ok "Agriculteur sur admin -> 403" $([ "$(code c1 admin)" = 403 ] && echo 1 || echo 0)
ok "Agriculteur sur espace spécialiste -> 403" $([ "$(code c1 specialist)" = 403 ] && echo 1 || echo 0)
ok "Anonyme sur admin -> redirection login" $(curl -s -o /dev/null -w '%{redirect_url}' "$B?action=admin" | grep -q "action=login" && echo 1 || echo 0)
R=$(login c2 karim@agrismart.local mauvais); ok "Mauvais mot de passe refusé (pas de redirection)" $(echo "$R" | grep -q "^200" && echo 1 || echo 0)
ok "Aucune session créée après échec" $([ "$(code c2 dashboard)" = 302 ] && echo 1 || echo 0)
T=$(tok c3 login); R=$(curl -s -b $J/c3 -c $J/c3 --data-urlencode "csrf_token=$T" --data-urlencode "email=' OR '1'='1" --data-urlencode "password=x" --data-urlencode "role=agriculteur" "$B?action=login")
ok "Injection SQL ' OR '1'='1 neutralisée" $(echo "$R" | grep -q "incorrect" && echo 1 || echo 0)
R=$(curl -s -o /dev/null -w '%{http_code}' -d "email=karim@agrismart.local&password=AgriSmart@2026" "$B?action=login")
ok "POST login sans jeton CSRF rejeté" $(curl -s -d "email=karim@agrismart.local&password=AgriSmart@2026" "$B?action=login" | grep -q "Jeton de sécurité invalide" && echo 1 || echo 0)
OLD=$(grep PHPSESSID $J/c1 | awk '{print $7}'); login c1b karim@agrismart.local AgriSmart@2026 >/dev/null
ok "Admin -> espace admin" $(login c4 admin@agrismart.local AgriSmart@2026 | grep -q "action=admin" && echo 1 || echo 0)
ok "Admin tableau de bord 200" $([ "$(code c4 admin)" = 200 ] && echo 1 || echo 0)
ok "Spécialiste -> espace spécialiste" $(login c5 specialiste@agrismart.local AgriSmart@2026 | grep -q "action=specialist" && echo 1 || echo 0)
ok "Spécialiste n'a PAS accès au back office admin (403)" $([ "$(code c5 admin)" = 403 ] && echo 1 || echo 0)
ok "Déconnexion puis dashboard -> login" $(code c1 logout >/dev/null; curl -s -o /dev/null -w '%{redirect_url}' -b $J/c1 "$B?action=dashboard" | grep -q "action=login" && echo 1 || echo 0)

echo "== Inscription"
T=$(tok r1 register)
curl -s -o /dev/null -b $J/r1 -c $J/r1 --data-urlencode "csrf_token=$T" -d "username=test_user&email=test_user@example.com&password=Passw0rd!&password_confirm=Passw0rd!&role=admin&gouvernorat=Sfax" "$B?action=register"
ROLE=$(mysql -u root -N agrismart_ai -e "SELECT role FROM users WHERE username='test_user'")
HASH=$(mysql -u root -N agrismart_ai -e "SELECT LEFT(password,4) FROM users WHERE username='test_user'")
ok "Compte créé avec rôle forcé agriculteur (role=admin ignoré)" $([ "$ROLE" = agriculteur ] && echo 1 || echo 0)
ok "Mot de passe haché (\$2y\$)" $([ "$HASH" = '$2y$' ] && echo 1 || echo 0)
T=$(tok r2 register); R=$(curl -s -b $J/r2 -c $J/r2 --data-urlencode "csrf_token=$T" --data-urlencode "username=<script>alert(1)</script>" -d "email=test_xss@example.com&password=Passw0rd!&password_confirm=Passw0rd!" "$B?action=register")
ok "Nom d'utilisateur <script> refusé" $(echo "$R" | grep -q "3 à 50 caractères" && echo 1 || echo 0)
ok "Valeur réaffichée échappée (pas de <script> brut)" $(echo "$R" | grep -q "<script>alert" && echo 0 || echo 1)
T=$(tok r3 register); R=$(curl -s -b $J/r3 -c $J/r3 --data-urlencode "csrf_token=$T" -d "username=test_user&email=autre@example.com&password=Passw0rd!&password_confirm=Passw0rd!" "$B?action=register")
ok "Doublon refusé" $(echo "$R" | grep -q "déjà utilisé" && echo 1 || echo 0)

echo "== Contrôle d'accès re-vérifié à chaque requête"
login c6 karim@agrismart.local AgriSmart@2026 >/dev/null
mysql -u root agrismart_ai -e "UPDATE users SET statut='suspendu' WHERE username='karim'"
ok "Compte suspendu en cours de session -> éjecté" $(curl -s -o /dev/null -w '%{redirect_url}' -b $J/c6 -c $J/c6 "$B?action=dashboard" | grep -q "action=login" && echo 1 || echo 0)
mysql -u root agrismart_ai -e "UPDATE users SET statut='actif' WHERE username='karim'"
login c7 karim@agrismart.local AgriSmart@2026 >/dev/null
mysql -u root agrismart_ai -e "UPDATE users SET role='admin' WHERE username='karim'"
ok "Rôle changé en base -> nouveau rôle appliqué immédiatement (403 sur ex-espace)" $([ "$(code c7 dashboard)" = 403 ] && echo 1 || echo 0)
mysql -u root agrismart_ai -e "UPDATE users SET role='agriculteur' WHERE username='karim'"
login c8 karim@agrismart.local AgriSmart@2026 >/dev/null
mysql -u root agrismart_ai -e "UPDATE users SET statut='suspendu' WHERE username='karim'"
ok "Connexion refusée si compte suspendu" $(login c9 karim@agrismart.local AgriSmart@2026 | grep -q "^200" && echo 1 || echo 0)
mysql -u root agrismart_ai -e "UPDATE users SET statut='actif' WHERE username='karim'"

echo "== XSS stocké (workshop 7.3)"
mysql -u root agrismart_ai -e "INSERT INTO users (username,email,password,role) VALUES ('<script>alert(1)</script>','test_stored@example.com','x','agriculteur')"
R=$(curl -s -b $J/c4 "$B?action=admin")
ok "Nom piégé affiché en texte brut (échappé) sur le back office" $(echo "$R" | grep -q "&lt;script&gt;alert(1)&lt;/script&gt;" && ! echo "$R" | grep -q "<script>alert(1)" && echo 1 || echo 0)

echo "== Réinitialisation du mot de passe"
: > storage/logs/mail.log
T=$(tok f1 forgot); R1=$(curl -s -b $J/f1 -c $J/f1 --data-urlencode "csrf_token=$T" -d "email=karim@agrismart.local" "$B?action=forgot")
T=$(tok f2 forgot); R2=$(curl -s -b $J/f2 -c $J/f2 --data-urlencode "csrf_token=$T" -d "email=inconnu@nowhere.tn" "$B?action=forgot")
ok "Réponse identique pour e-mail connu/inconnu (pas d'énumération)" $([ "$(echo "$R1" | grep -c 'valable 1 heure')" = "$(echo "$R2" | grep -c 'valable 1 heure')" ] && echo 1 || echo 0)
LINK=$(grep -o 'http://[^ ]*token=[a-f0-9]*' storage/logs/mail.log | head -1 | sed 's/&amp;/\&/g')
ok "Lien de reset journalisé" $([ -n "$LINK" ] && echo 1 || echo 0)
TK=${LINK##*token=}; T=$(curl -s -b $J/f3 -c $J/f3 "$LINK" | grep -o 'name="csrf_token" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//')
curl -s -o /dev/null -b $J/f3 -c $J/f3 --data-urlencode "csrf_token=$T" -d "token=$TK&password=NouveauPass1&password_confirm=NouveauPass1" "$B?action=reset"
ok "Connexion avec le nouveau mot de passe" $(login f4 karim@agrismart.local NouveauPass1 | grep -q "action=dashboard" && echo 1 || echo 0)
T=$(curl -s -b $J/f5 -c $J/f5 "$LINK" | grep -c "invalide ou a expiré")
ok "Jeton à usage unique (réutilisation refusée)" $([ "$T" = 1 ] && echo 1 || echo 0)
mysql -u root agrismart_ai -e "UPDATE users SET password=(SELECT p FROM (SELECT password p FROM users WHERE username='admin') x) WHERE username='karim'"

echo "== Brute force"
mysql -u root agrismart_ai -e "DELETE FROM audit_log"
for i in 1 2 3 4 5 6 7 8; do login bf karim@agrismart.local faux >/dev/null; done
ok "Blocage après 8 échecs même avec bon mot de passe" $(login bf2 karim@agrismart.local AgriSmart@2026 | grep -q "^200" && echo 1 || echo 0)
mysql -u root agrismart_ai -e "DELETE FROM audit_log; DELETE FROM users WHERE email LIKE 'test_%'"

kill $SRV 2>/dev/null; rm -rf $J
echo; echo "Résultat : $PASS réussis, $FAIL échoués"; [ $FAIL -eq 0 ]
