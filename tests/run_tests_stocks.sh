#!/usr/bin/env bash
cd "$(dirname "$0")/.."
PORT=8098; B="http://127.0.0.1:$PORT/index.php"; PASS=0; FAIL=0
AGRI_DEBUG=1 php -S 127.0.0.1:$PORT >/tmp/phpserver_stocks.log 2>&1 & SRV=$!; trap 'kill $SRV 2>/dev/null' EXIT; sleep 1.5
J=$(mktemp -d)
ok(){ if [ "$2" = "1" ]; then echo "  ✔ $1"; PASS=$((PASS+1)); else echo "  ✘ $1"; FAIL=$((FAIL+1)); fi; }
yes(){ if eval "$1"; then echo 1; else echo 0; fi; }
sql(){ mysql -u root -N --default-character-set=utf8mb4 agrismart_ai -e "$1"; }
tok(){ curl -s -b $J/$1 -c $J/$1 "$B?action=$2" | grep -o 'name="csrf_token" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
code(){ curl -s -o /dev/null -w '%{http_code}' -b $J/$1 -c $J/$1 "$B?action=$2"; }
page(){ curl -s -b $J/$1 -c $J/$1 "$B?$2"; }
login(){ T=$(tok $1 login); local R; R=$(sql "SELECT role FROM users WHERE email='$2'"); curl -s -o /dev/null -b $J/$1 -c $J/$1 -d "csrf_token=$T&email=$2&password=$3&role=${R:-agriculteur}" "$B?action=login"; }
post(){ local jar=$1 act=$2 from=$3; shift 3; local T; T=$(tok $jar $from)
  curl -s -o $J/last.html -w '%{http_code}' -b $J/$jar -c $J/$jar --data-urlencode "csrf_token=$T" "$@" "$B?action=$act"; }
PW='AgriSmart@2026'
clean(){ sql "DELETE FROM users WHERE username LIKE 'ts_%'; DELETE FROM stocks WHERE id_intrant IN (SELECT id_intrant FROM intrants WHERE nom_intrant LIKE 'TS %' OR nom_intrant LIKE '%<script>%');
  DELETE FROM intrants WHERE nom_intrant LIKE 'TS %' OR nom_intrant LIKE '%<script>%' OR nom_intrant LIKE 'Renomm%'; DELETE FROM exploitations WHERE nom LIKE 'TS %'; DELETE FROM notifications WHERE titre LIKE '%TS %';"; }
clean
HASH=$(sql "SELECT password FROM users WHERE username='karim'")
sql "INSERT INTO users (username,email,password,role,statut,nom,prenom,gouvernorat) VALUES ('ts_farmer2','ts_farmer2@t.tn','$HASH','agriculteur','actif','Autre','Paysan','Tunis')"
sql "INSERT INTO exploitations (user_id,nom,gouvernorat,superficie_ha) SELECT id,'TS Ferme autre','Tunis',3 FROM users WHERE username='ts_farmer2'"
login k karim@agrismart.local $PW; login f2 ts_farmer2@t.tn $PW; login adm admin@agrismart.local $PW; login sp specialiste@agrismart.local $PW
KID=$(sql "SELECT id FROM users WHERE username='karim'")
EX1=$(sql "SELECT id FROM exploitations WHERE user_id=$KID AND nom='Ferme El Amel'"); EX2=$(sql "SELECT id FROM exploitations WHERE user_id=$KID AND nom='Serre Les Orangers'")
EXF2=$(sql "SELECT id FROM exploitations WHERE nom='TS Ferme autre'")

echo "== 1. Accès et permissions"
for a in stocks_dashboard stocks intrants stock_create intrant_create; do
  ok "invité : $a redirige vers la connexion" $(yes "[ \"\$(curl -s -o /dev/null -w '%{http_code}|%{redirect_url}' '$B?action=$a')\" = \"302|http://127.0.0.1:$PORT/index.php?action=login\" ]"); done
for who in adm sp; do for a in stocks_dashboard stocks intrants stock_create; do ok "$who : $a refusé (403)" $(yes "[ \"\$(code $who $a)\" = 403 ]"); done; done
for a in stocks_dashboard stocks intrants stock_create intrant_create; do ok "agriculteur : $a accessible (200)" $(yes "[ \"\$(code k $a)\" = 200 ]"); done
ok "menu agriculteur : entrée « Gestion des stocks »" $(yes "page k 'action=dashboard' | grep -q 'Gestion des stocks'")
ok "menu : pastille d'alertes = 3 (2 faibles + 1 rupture)" $(yes "page k 'action=dashboard' | grep -o 'Gestion des stocks</a>\|Gestion des stocks <span class=\"badge badge-gold plain\">[0-9]*' | grep -q 'plain\">3'")

echo "== 2. Tableau de bord et alertes (données de démonstration)"
D=$(page k 'action=stocks_dashboard')
ok "KPI intrants = 6" $(yes "echo \"\$D\" | grep -A1 'Intrants</span>' | grep -q 'data-count=\"6\"'")
ok "KPI stocks = 6" $(yes "echo \"\$D\" | grep -A1 'Stocks</span>' | grep -q 'data-count=\"6\"'")
ok "KPI stocks faibles = 2" $(yes "echo \"\$D\" | grep -A1 'Stocks faibles' | grep -q 'data-count=\"2\"'")
ok "KPI ruptures = 1" $(yes "echo \"\$D\" | grep -A1 'Stocks en rupture' | grep -q 'data-count=\"1\"'")
ok "alerte rupture affichée (Semences de blé dur)" $(yes "echo \"\$D\" | grep -q 'is-rupture'")
ok "alerte stock faible affichée (Gasoil agricole)" $(yes "echo \"\$D\" | grep -q 'Gasoil agricole'")
ok "stock normal (Urée 120 > seuil 100) absent des alertes" $(yes "! echo \"\$D\" | grep -q 'Urée 46'")
ok "stock égal au seuil (Fumier 2 = 2) = faible" $(yes "echo \"\$D\" | grep -q 'Fumier compost'")
L=$(page k 'action=stocks')
ok "liste : badge « Rupture de stock » et « Stock faible » et « Stock normal »" $(yes "echo \"\$L\" | grep -q 'Rupture de stock' && echo \"\$L\" | grep -q 'Stock faible' && echo \"\$L\" | grep -q 'Stock normal'")
ok "liste : bandeau d'alerte rupture + faible" $(yes "echo \"\$L\" | grep -q 'stk-banner'")
ok "filtre statut=rupture : 1 seul stock" $(yes "[ \"\$(page k 'action=stocks&statut=rupture' | grep -c 'stk-row-rupture')\" = 1 ]")
ok "filtre statut=faible : 2 stocks" $(yes "[ \"\$(page k 'action=stocks&statut=faible' | grep -c 'class=\"stk-row-faible\"')\" = 2 ]")
ok "filtre statut=normal : 3 stocks" $(yes "[ \"\$(page k 'action=stocks&statut=normal' | grep -c 'class=\"stk-row-normal\"')\" = 3 ]")
ok "filtre exploitation = Serre : 2 stocks" $(yes "[ \"\$(page k \"action=stocks&exploitation=$EX2\" | grep -c '<tr class=\"stk-row')\" = 2 ]")
ok "recherche intrant « engrais » : 1 stock" $(yes "[ \"\$(page k 'action=stocks&q=engrais' | grep -c '<tr class=\"stk-row')\" = 1 ]")

echo "== 3. CRUD intrants"
C=$(post k intrant_create intrant_create --data-urlencode "nom_intrant=TS Sulfate" --data-urlencode "categorie=engrais" --data-urlencode "unite=kg" --data-urlencode "description=Test")
ok "création intrant (302)" $(yes "[ $C = 302 ]")
IID=$(sql "SELECT id_intrant FROM intrants WHERE nom_intrant='TS Sulfate' AND user_id=$KID")
ok "intrant enregistré en base pour karim" $(yes "[ -n \"$IID\" ]")
ok "doublon de nom refusé" $(yes "post k intrant_create intrant_create --data-urlencode 'nom_intrant=TS Sulfate' --data-urlencode categorie=engrais --data-urlencode unite=kg | grep -q 200 && grep -q 'déjà un intrant' $J/last.html")
post k intrant_create intrant_create --data-urlencode "nom_intrant=TS Mauvais" --data-urlencode "categorie=pirate" --data-urlencode "unite=kg" >/dev/null
ok "catégorie invalide refusée" $(yes "grep -q 'catégorie valide' $J/last.html && [ -z \"\$(sql \"SELECT 1 FROM intrants WHERE nom_intrant='TS Mauvais'\")\" ]")
post k intrant_create intrant_create --data-urlencode "nom_intrant=TS Mauvais" --data-urlencode "categorie=engrais" --data-urlencode "unite=parsec" >/dev/null
ok "unité invalide refusée" $(yes "grep -q 'unité de mesure valide' $J/last.html")
post k intrant_create intrant_create --data-urlencode "nom_intrant=x" --data-urlencode "categorie=engrais" --data-urlencode "unite=kg" >/dev/null
ok "nom trop court refusé" $(yes "grep -q '2 à 120 caractères' $J/last.html")
C=$(curl -s -o /dev/null -w '%{http_code}' -b $J/k -c $J/k --data-urlencode "nom_intrant=TS SansCsrf" --data-urlencode categorie=engrais --data-urlencode unite=kg "$B?action=intrant_create")
ok "création sans CSRF refusée" $(yes "[ -z \"\$(sql \"SELECT 1 FROM intrants WHERE nom_intrant='TS SansCsrf'\")\" ]")
C=$(post k "intrant_edit&id=$IID" "intrant_edit&id=$IID" --data-urlencode "nom_intrant=Renommé TS" --data-urlencode "categorie=amendements" --data-urlencode "unite=kg" --data-urlencode "description=")
ok "modification intrant (302) + catégorie changée" $(yes "[ $C = 302 ] && [ \"\$(sql \"SELECT categorie FROM intrants WHERE id_intrant=$IID\")\" = amendements ]")
ok "recherche par nom" $(yes "page k 'action=intrants&q=Renomm' | grep -q 'Renommé TS'")
ok "filtre par catégorie (engrais n'inclut pas l'intrant renommé)" $(yes "! page k 'action=intrants&categorie=engrais' | grep -q 'Renommé TS'")
ok "filtre par catégorie (amendements l'inclut)" $(yes "page k 'action=intrants&categorie=amendements' | grep -q 'Renommé TS'")
C=$(post k intrant_delete intrants --data-urlencode "id=$IID")
ok "suppression intrant sans stock (302)" $(yes "[ $C = 302 ] && [ -z \"\$(sql \"SELECT 1 FROM intrants WHERE id_intrant=$IID\")\" ]")
BLE=$(sql "SELECT id_intrant FROM intrants WHERE nom_intrant='Semences de blé dur' AND user_id=$KID")
post k intrant_delete intrants --data-urlencode "id=$BLE" >/dev/null
ok "suppression refusée si l'intrant a des stocks" $(yes "[ -n \"\$(sql \"SELECT 1 FROM intrants WHERE id_intrant=$BLE\")\" ]")
C=$(post k "intrant_edit&id=$BLE" "intrant_edit&id=$BLE" --data-urlencode "nom_intrant=Semences de blé dur" --data-urlencode "categorie=semences" --data-urlencode "unite=sac")
ok "unité non modifiable si intrant déjà stocké" $(yes "[ \"\$(sql \"SELECT unite FROM intrants WHERE id_intrant=$BLE\")\" = kg ]")
post k intrant_create intrant_create --data-urlencode "nom_intrant=TS <script>alert(1)</script>" --data-urlencode "categorie=autre" --data-urlencode "unite=kg" >/dev/null
XS=$(page k 'action=intrants&q=script')
ok "XSS : nom d'intrant échappé dans la liste" $(yes "echo \"\$XS\" | grep -q '&lt;script&gt;alert(1)' && ! echo \"\$XS\" | grep -q '<script>alert(1)'")
sql "DELETE FROM intrants WHERE nom_intrant LIKE '%<script>%'"

echo "== 4. CRUD stocks et relations"
post k intrant_create intrant_create --data-urlencode "nom_intrant=TS Herbicide" --data-urlencode "categorie=phytosanitaires" --data-urlencode "unite=litre" >/dev/null
HID=$(sql "SELECT id_intrant FROM intrants WHERE nom_intrant='TS Herbicide'")
C=$(post k stock_create stock_create --data-urlencode "id_exploitation=$EX1" --data-urlencode "id_intrant=$HID" --data-urlencode "quantite_disponible=50,5" --data-urlencode "seuil_alerte=10")
ok "création stock (302)" $(yes "[ $C = 302 ]")
SID=$(sql "SELECT id_stock FROM stocks WHERE id_intrant=$HID AND id_exploitation=$EX1")
ok "stock en base : quantité 50.50, seuil 10.00 (virgule décimale acceptée)" $(yes "[ \"\$(sql \"SELECT CONCAT(quantite_disponible,'/',seuil_alerte) FROM stocks WHERE id_stock=$SID\")\" = '50.50/10.00' ]")
ok "date de mise à jour renseignée" $(yes "[ -n \"\$(sql \"SELECT date_mise_a_jour FROM stocks WHERE id_stock=$SID\")\" ]")
ok "stock normal : aucune notification d'alerte" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM notifications WHERE user_id=$KID AND titre LIKE '%TS Herbicide%'\")\" = 0 ]")
post k stock_create stock_create --data-urlencode "id_exploitation=$EX1" --data-urlencode "id_intrant=$HID" --data-urlencode "quantite_disponible=1" --data-urlencode "seuil_alerte=1" >/dev/null
ok "doublon (même intrant + même exploitation) refusé" $(yes "grep -q 'existe déjà' $J/last.html && [ \"\$(sql \"SELECT COUNT(*) FROM stocks WHERE id_intrant=$HID AND id_exploitation=$EX1\")\" = 1 ]")
for bad in "-5" "abc" "1e3" "" "12,345" "1000000000"; do
  post k stock_create stock_create --data-urlencode "id_exploitation=$EX2" --data-urlencode "id_intrant=$HID" --data-urlencode "quantite_disponible=$bad" --data-urlencode "seuil_alerte=1" >/dev/null
  ok "quantité « $bad » refusée" $(yes "[ -z \"\$(sql \"SELECT 1 FROM stocks WHERE id_intrant=$HID AND id_exploitation=$EX2\")\" ]"); done
post k stock_create stock_create --data-urlencode "id_exploitation=$EX2" --data-urlencode "id_intrant=$HID" --data-urlencode "quantite_disponible=5" --data-urlencode "seuil_alerte=-1" >/dev/null
ok "seuil négatif refusé" $(yes "[ -z \"\$(sql \"SELECT 1 FROM stocks WHERE id_intrant=$HID AND id_exploitation=$EX2\")\" ]")
C=$(post k stock_adjust stocks --data-urlencode "id=$SID" --data-urlencode "ajout=9,5")
ok "ajout de quantité : 50.50 + 9.50 = 60.00" $(yes "[ $C = 302 ] && [ \"\$(sql \"SELECT quantite_disponible FROM stocks WHERE id_stock=$SID\")\" = 60.00 ]")
post k stock_adjust stocks --data-urlencode "id=$SID" --data-urlencode "ajout=-20" >/dev/null
post k stock_adjust stocks --data-urlencode "id=$SID" --data-urlencode "ajout=0" >/dev/null
post k stock_adjust stocks --data-urlencode "id=$SID" --data-urlencode "ajout=999999999" >/dev/null
ok "ajout négatif / nul / dépassant la limite refusés (reste 60.00)" $(yes "[ \"\$(sql \"SELECT quantite_disponible FROM stocks WHERE id_stock=$SID\")\" = 60.00 ]")
ok "page de modification : exploitation et intrant en lecture seule" $(yes "page k \"action=stock_edit&id=$SID\" | grep -q 'stk-readonly' && ! page k \"action=stock_edit&id=$SID\" | grep -q 'name=\"id_intrant\"'")
C=$(post k "stock_edit&id=$SID" "stock_edit&id=$SID" --data-urlencode "quantite_disponible=8" --data-urlencode "seuil_alerte=10" --data-urlencode "id_exploitation=$EX2")
ok "modification : 8 <= seuil 10 → stock faible, exploitation inchangée" $(yes "[ $C = 302 ] && [ \"\$(sql \"SELECT CONCAT(quantite_disponible,'/',id_exploitation) FROM stocks WHERE id_stock=$SID\")\" = \"8.00/$EX1\" ]")
ok "notification « Stock faible » créée (normal → faible)" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM notifications WHERE user_id=$KID AND titre='Stock faible : TS Herbicide' AND lien='stocks'\")\" = 1 ]")
post k "stock_edit&id=$SID" "stock_edit&id=$SID" --data-urlencode "quantite_disponible=7" --data-urlencode "seuil_alerte=10" >/dev/null
ok "pas de doublon de notification si l'état n'empire pas" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM notifications WHERE user_id=$KID AND titre LIKE '%TS Herbicide%'\")\" = 1 ]")
post k "stock_edit&id=$SID" "stock_edit&id=$SID" --data-urlencode "quantite_disponible=0" --data-urlencode "seuil_alerte=10" >/dev/null
ok "quantité 0 → rupture + notification « Rupture de stock »" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM notifications WHERE user_id=$KID AND titre='Rupture de stock : TS Herbicide'\")\" = 1 ]")
ok "page liste : TS Herbicide en rupture" $(yes "page k 'action=stocks&q=TS+Herbicide' | grep -q 'stk-row-rupture'")
ok "menu : pastille passe à 4 alertes" $(yes "page k 'action=dashboard' | grep -q 'plain\">4'")
ok "la notification s'ouvre vers « stocks »" $(yes "[ \"\$(sql \"SELECT lien FROM notifications WHERE titre='Rupture de stock : TS Herbicide'\")\" = stocks ]")
ok "contrainte SQL CHECK : quantité négative impossible en base" $(yes "! mysql -u root agrismart_ai -e \"UPDATE stocks SET quantite_disponible=-1 WHERE id_stock=$SID\" 2>/dev/null")
ok "contrainte SQL UNIQUE : doublon impossible en base" $(yes "! mysql -u root agrismart_ai -e \"INSERT INTO stocks (id_intrant,id_exploitation) VALUES ($HID,$EX1)\" 2>/dev/null")
ok "contrainte SQL FK : exploitation inexistante impossible" $(yes "! mysql -u root agrismart_ai -e \"INSERT INTO stocks (id_intrant,id_exploitation) VALUES ($HID,999999)\" 2>/dev/null")

echo "== 5. Sécurité : un agriculteur n'accède qu'à ses propres données"
ok "autre agriculteur : liste des stocks vide (ne voit pas ceux de karim)" $(yes "! page f2 'action=stocks' | grep -q 'Semences de blé dur'")
for a in "stock_edit&id=$SID" ; do ok "autre agriculteur : $a → 404" $(yes "[ \"\$(code f2 '$a')\" = 404 ]"); done
ok "autre agriculteur : intrant_edit d'un intrant de karim → 404" $(yes "[ \"\$(code f2 \"intrant_edit&id=$HID\")\" = 404 ]")
post f2 stock_delete stocks --data-urlencode "id=$SID" >/dev/null
post f2 stock_adjust stocks --data-urlencode "id=$SID" --data-urlencode "ajout=100" >/dev/null
post f2 "stock_edit&id=$SID" "stocks" --data-urlencode "quantite_disponible=999" --data-urlencode "seuil_alerte=0" >/dev/null
post f2 intrant_delete intrants --data-urlencode "id=$HID" >/dev/null
ok "autre agriculteur : suppression / ajout / modification / suppression d'intrant sans effet" $(yes "[ \"\$(sql \"SELECT CONCAT(quantite_disponible,'/',seuil_alerte) FROM stocks WHERE id_stock=$SID\")\" = '0.00/10.00' ] && [ -n \"\$(sql \"SELECT 1 FROM intrants WHERE id_intrant=$HID\")\" ]")
post f2 stock_create stock_create --data-urlencode "id_exploitation=$EX1" --data-urlencode "id_intrant=$HID" --data-urlencode "quantite_disponible=5" --data-urlencode "seuil_alerte=1" >/dev/null
ok "autre agriculteur : stock sur l'exploitation et l'intrant d'autrui refusé" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM stocks WHERE id_intrant=$HID\")\" = 1 ]")
F2I=$(post f2 intrant_create intrant_create --data-urlencode "nom_intrant=TS Mien" --data-urlencode "categorie=engrais" --data-urlencode "unite=kg")
F2ID=$(sql "SELECT id_intrant FROM intrants WHERE nom_intrant='TS Mien'")
post f2 stock_create stock_create --data-urlencode "id_exploitation=$EX1" --data-urlencode "id_intrant=$F2ID" --data-urlencode "quantite_disponible=5" --data-urlencode "seuil_alerte=1" >/dev/null
ok "autre agriculteur : exploitation d'autrui + intrant à soi refusé" $(yes "[ -z \"\$(sql \"SELECT 1 FROM stocks WHERE id_intrant=$F2ID\")\" ]")
post f2 stock_create stock_create --data-urlencode "id_exploitation=$EXF2" --data-urlencode "id_intrant=$HID" --data-urlencode "quantite_disponible=5" --data-urlencode "seuil_alerte=1" >/dev/null
ok "autre agriculteur : intrant d'autrui + exploitation à soi refusé" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM stocks WHERE id_exploitation=$EXF2\")\" = 0 ]")
post f2 stock_create stock_create --data-urlencode "id_exploitation=$EXF2" --data-urlencode "id_intrant=$F2ID" --data-urlencode "quantite_disponible=5" --data-urlencode "seuil_alerte=1" >/dev/null
ok "autre agriculteur : ses propres exploitation + intrant fonctionnent" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM stocks WHERE id_exploitation=$EXF2 AND id_intrant=$F2ID\")\" = 1 ]")
ok "autre agriculteur : tableau de bord = 1 stock, 1 intrant, 0 alerte" $(yes "page f2 'action=stocks_dashboard' | grep -A1 'Stocks</span>' | grep -q 'data-count=\"1\"' && page f2 'action=stocks_dashboard' | grep -A1 'Stocks faibles' | grep -q 'data-count=\"0\"'")
ok "pré-sélection GET d'une exploitation d'autrui ignorée" $(yes "! page f2 \"action=stock_create&exploitation=$EX1\" | grep -q \"value=\\\"$EX1\\\" selected\"")
C=$(curl -s -o /dev/null -w '%{http_code}' -b $J/k -c $J/k --data-urlencode "id=$SID" "$B?action=stock_delete")
ok "suppression de stock sans CSRF refusée" $(yes "[ -n \"\$(sql \"SELECT 1 FROM stocks WHERE id_stock=$SID\")\" ]")
C=$(curl -s -o /dev/null -w '%{http_code}' -b $J/k -c $J/k "$B?action=stock_delete&id=$SID")
ok "suppression par GET sans effet" $(yes "[ -n \"\$(sql \"SELECT 1 FROM stocks WHERE id_stock=$SID\")\" ]")

echo "== 6. Intégrité des suppressions"
post k exploitation_create exploitation_create --data-urlencode "nom=TS Ferme test" --data-urlencode "gouvernorat=Tunis" --data-urlencode "superficie_ha=2" >/dev/null
EXT=$(sql "SELECT id FROM exploitations WHERE nom='TS Ferme test'")
post k stock_create stock_create --data-urlencode "id_exploitation=$EXT" --data-urlencode "id_intrant=$HID" --data-urlencode "quantite_disponible=3" --data-urlencode "seuil_alerte=1" >/dev/null
post k exploitation_delete exploitations --data-urlencode "id=$EXT" >/dev/null
ok "exploitation avec stocks : suppression refusée (aucun stock orphelin)" $(yes "[ -n \"\$(sql \"SELECT 1 FROM exploitations WHERE id=$EXT\")\" ] && [ \"\$(sql \"SELECT COUNT(*) FROM stocks WHERE id_exploitation=$EXT\")\" = 1 ]")
STID=$(sql "SELECT id_stock FROM stocks WHERE id_exploitation=$EXT")
C=$(post k stock_delete stocks --data-urlencode "id=$STID")
ok "suppression d'un stock (302)" $(yes "[ $C = 302 ] && [ -z \"\$(sql \"SELECT 1 FROM stocks WHERE id_stock=$STID\")\" ]")
post k exploitation_delete exploitations --data-urlencode "id=$EXT" >/dev/null
ok "exploitation sans stock : suppression OK" $(yes "[ -z \"\$(sql \"SELECT 1 FROM exploitations WHERE id=$EXT\")\" ]")
ok "intrant et exploitations intacts après suppression du stock" $(yes "[ -n \"\$(sql \"SELECT 1 FROM intrants WHERE id_intrant=$HID\")\" ] && [ -n \"\$(sql \"SELECT 1 FROM exploitations WHERE id=$EX1\")\" ]")
sql "DELETE FROM users WHERE username='ts_farmer2'"
ok "suppression d'un compte : ses intrants et stocks partent avec (aucun orphelin)" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM intrants WHERE nom_intrant='TS Mien'\")\" = 0 ] && [ \"\$(sql \"SELECT COUNT(*) FROM stocks s LEFT JOIN intrants i ON i.id_intrant=s.id_intrant WHERE i.id_intrant IS NULL\")\" = 0 ]")

echo "== 7. Régressions : anciens modules"
for a in dashboard exploitations travaux_dashboard travaux_ressources observations consultations formations notifications profil; do
  ok "agriculteur : $a (200, sans erreur PHP)" $(yes "[ \"\$(code k $a)\" = 200 ] && ! page k action=$a | grep -qE 'Fatal error|Warning:|Notice:|Deprecated:'"); done
for a in admin admin_exploitations admin_travaux admin_reports; do ok "admin : $a (200)" $(yes "[ \"\$(code adm $a)\" = 200 ]"); done
ok "journal serveur PHP sans erreur" $(yes "! grep -qiE 'fatal|warning|notice|deprecated' /tmp/phpserver_stocks.log")

clean
echo; echo "Résultat : $PASS réussis, $FAIL échoués"; [ $FAIL -eq 0 ]
