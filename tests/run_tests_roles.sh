#!/usr/bin/env bash
cd "$(dirname "$0")/.."
PORT=8097; B="http://127.0.0.1:$PORT/index.php"; PASS=0; FAIL=0
php -S 127.0.0.1:$PORT >/tmp/phpserver_roles.log 2>&1 & SRV=$!; sleep 1.5
J=$(mktemp -d)
ok(){ if [ "$2" = "1" ]; then echo "  ✔ $1"; PASS=$((PASS+1)); else echo "  ✘ $1"; FAIL=$((FAIL+1)); fi; }
yes(){ if eval "$1"; then echo 1; else echo 0; fi; }
tok(){ curl -s -b $J/$1 -c $J/$1 "$B?action=$2" | grep -o 'name="csrf_token" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
code(){ curl -s -o /dev/null -w '%{http_code}' -b $J/$1 -c $J/$1 "$B?action=$2"; }
page(){ curl -s -b $J/$1 -c $J/$1 "$B?$2"; }
login(){ T=$(tok $1 login); local R=${4:-$(mysql -u root -N agrismart_ai -e "SELECT role FROM users WHERE email='$2'" 2>/dev/null)}; curl -s -o /dev/null -w '%{http_code}|%{redirect_url}' -b $J/$1 -c $J/$1 -d "csrf_token=$T&email=$2&password=$3&role=${R:-agriculteur}" "$B?action=login"; }
post(){ local jar=$1 act=$2 from=$3; shift 3; local T=$(tok $jar $from)
  curl -s -o $J/last.html -w '%{http_code}' -b $J/$jar -c $J/$jar --data-urlencode "csrf_token=$T" "$@" "$B?action=$act"; }
sql(){ mysql -u root -N agrismart_ai -e "$1"; }
PW='AgriSmart@2026'

HASH=$(sql "SELECT password FROM users WHERE username='karim'")
sql "DELETE FROM users WHERE username LIKE 'tr_%'; DELETE FROM exploitations WHERE nom LIKE 'TR %';
     UPDATE users SET statut='actif', role='agriculteur' WHERE username='karim';"
sql "INSERT INTO users (username,email,password,role,statut,nom,prenom,gouvernorat) VALUES
     ('tr_farmer2','tr_farmer2@t.tn','$HASH','agriculteur','actif','Autre','Paysan','Tunis'),
     ('tr_spec2','tr_spec2@t.tn','$HASH','specialiste','actif','Sans','Profil','Sousse'),
     ('tr_spec_off','tr_spec_off@t.tn','$HASH','specialiste','suspendu','Suspendu','Expert','Sfax')"
sql "INSERT INTO specialiste_profils (user_id,specialite,annees_experience,zone_gouvernorat,bio,disponible)
     SELECT id,'Arboriculture',3,'Sfax','Profil suspendu',1 FROM users WHERE username='tr_spec_off'
     ON DUPLICATE KEY UPDATE specialite=VALUES(specialite)"
login f1 karim@agrismart.local $PW >/dev/null
login f2 tr_farmer2@t.tn $PW >/dev/null
login sp specialiste@agrismart.local $PW >/dev/null
login sp2 tr_spec2@t.tn $PW >/dev/null
login adm admin@agrismart.local $PW >/dev/null

echo "== Contrôle d'accès"
ok "Anonyme sur exploitations -> redirection login" $(yes "curl -s -o /dev/null -w '%{redirect_url}' '$B?action=exploitations' | grep -q action=login")
ok "Anonyme sur notifications -> redirection login" $(yes "curl -s -o /dev/null -w '%{redirect_url}' '$B?action=notifications' | grep -q action=login")
ok "Agriculteur sur exploitations -> 200" $(yes "[ \$(code f1 exploitations) = 200 ]")
ok "Spécialiste sur exploitations -> 403" $(yes "[ \$(code sp exploitations) = 403 ]")
ok "Admin sur profil pro spécialiste : accès par permission (200)" $(yes "[ \$(code adm specialist_profile) = 200 ]")
ok "Agriculteur sur données agricoles -> 403" $(yes "[ \$(code f1 agri_data) = 403 ]")
ok "Agriculteur sur profil pro spécialiste -> 403" $(yes "[ \$(code f1 specialist_profile) = 403 ]")
ok "Spécialiste sur annuaire des spécialistes -> 403" $(yes "[ \$(code sp specialists) = 403 ]")
ok "Spécialiste sur données agricoles -> 200" $(yes "[ \$(code sp agri_data) = 200 ]")
ok "Spécialiste sur profil pro -> 200" $(yes "[ \$(code sp specialist_profile) = 200 ]")
ok "Spécialiste sur notifications -> 200" $(yes "[ \$(code sp notifications) = 200 ]")

echo "== Exploitations : création et validation"
ok "Création sans CSRF refusée" $(yes "curl -s -b $J/f1 -d 'nom=TR sans csrf&gouvernorat=Sfax&superficie_ha=3' '$B?action=exploitation_create' | grep -q 'Jeton de sécurité'")
post f1 exploitation_create exploitation_create -d "nom=TR Ferme A&gouvernorat=Sfax&localite=Agareb&superficie_ha=12,5&latitude=34.7&longitude=10.5&description=Oliviers" >/dev/null
ok "Exploitation créée (virgule décimale acceptée)" $(yes "[ \"\$(sql \"SELECT superficie_ha FROM exploitations WHERE nom='TR Ferme A'\")\" = '12.50' ]")
ok "Propriétaire = utilisateur de la session" $(yes "[ \"\$(sql \"SELECT u.username FROM exploitations e JOIN users u ON u.id=e.user_id WHERE e.nom='TR Ferme A'\")\" = karim ]")
post f1 exploitation_create exploitation_create -d "nom=TR Ferme A&gouvernorat=Sfax&superficie_ha=2" >/dev/null
ok "Doublon de nom refusé" $(yes "grep -q 'déjà une exploitation' $J/last.html")
post f1 exploitation_create exploitation_create -d "nom=TR x&gouvernorat=Sfax&superficie_ha=-4" >/dev/null
ok "Superficie négative refusée" $(yes "grep -q 'supérieur à 0' $J/last.html")
post f1 exploitation_create exploitation_create -d "nom=TR x&gouvernorat=Sfax&superficie_ha=abc" >/dev/null
ok "Superficie non numérique refusée" $(yes "grep -q 'supérieur à 0' $J/last.html")
post f1 exploitation_create exploitation_create -d "nom=TR x&gouvernorat=Mars&superficie_ha=3" >/dev/null
ok "Gouvernorat hors liste refusé" $(yes "grep -q 'gouvernorat valide' $J/last.html")
post f1 exploitation_create exploitation_create -d "nom=TR x&gouvernorat=Sfax&superficie_ha=3&latitude=34.7" >/dev/null
ok "Latitude sans longitude refusée" $(yes "grep -q 'latitude ET la longitude' $J/last.html")
post f1 exploitation_create exploitation_create -d "nom=TR x&gouvernorat=Sfax&superficie_ha=3&latitude=120&longitude=10" >/dev/null
ok "Latitude hors bornes refusée" $(yes "grep -q 'Latitude invalide' $J/last.html")
post f1 exploitation_create exploitation_create --data-urlencode "nom=<script>alert(1)</script>" -d "gouvernorat=Sfax&superficie_ha=3" >/dev/null
ok "Nom <script> accepté comme texte mais jamais exécuté (échappé à l'affichage)" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM exploitations WHERE nom LIKE '<script>%'\")\" = 1 ] && ! page f1 'action=exploitations' | grep -q '<script>alert'")
sql "DELETE FROM exploitations WHERE nom LIKE '<script>%'"

echo "== Exploitations : lecture, modification, IDOR"
ID=$(sql "SELECT id FROM exploitations WHERE nom='TR Ferme A'")
ok "Détail (propriétaire) 200" $(yes "[ \$(code f1 'exploitation_show&id=$ID') = 200 ]")
ok "Détail d'une exploitation d'autrui -> 404" $(yes "[ \$(code f2 'exploitation_show&id=$ID') = 404 ]")
ok "Modification d'une exploitation d'autrui -> 404" $(yes "[ \$(code f2 'exploitation_edit&id=$ID') = 404 ]")
post f2 exploitation_delete exploitations -d "id=$ID" >/dev/null
ok "Suppression d'une exploitation d'autrui refusée (toujours en base)" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM exploitations WHERE id=$ID\")\" = 1 ]")
ok "id non numérique -> 404" $(yes "[ \$(code f1 'exploitation_show&id=abc') = 404 ]")
post f1 "exploitation_edit&id=$ID" "exploitation_edit&id=$ID" -d "nom=TR Ferme A2&gouvernorat=Nabeul&localite=&superficie_ha=20&latitude=&longitude=&description=" >/dev/null
ok "Modification enregistrée" $(yes "[ \"\$(sql \"SELECT CONCAT(nom,gouvernorat,superficie_ha) FROM exploitations WHERE id=$ID\")\" = 'TR Ferme A2Nabeul20.00' ]")
ok "Action journalisée dans audit_log" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM audit_log WHERE action='exploitation_update' AND cible='TR Ferme A2'\")\" -ge 1 ]")
ok "Suppression en GET ignorée (pas de suppression)" $(yes "curl -s -o /dev/null -b $J/f1 '$B?action=exploitation_delete&id=$ID'; [ \"\$(sql \"SELECT COUNT(*) FROM exploitations WHERE id=$ID\")\" = 1 ]")
curl -s -o /dev/null -b $J/f1 --data-urlencode "id=$ID" "$B?action=exploitation_delete"
ok "Suppression POST sans CSRF refusée" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM exploitations WHERE id=$ID\")\" = 1 ]")

echo "== Exploitations : recherche, tri, pagination, garde-fou"
for i in $(seq 1 12); do sql "INSERT INTO exploitations (user_id,nom,gouvernorat,superficie_ha) SELECT id,'TR Lot $i','Tunis',$i FROM users WHERE username='karim'"; done
ok "Pagination : 10 lignes max par page" $(yes "[ \$(page f1 'action=exploitations&per=10' | grep -c 'href=\"[^\"]*action=exploitation_edit') = 10 ]")
ok "Page 2 accessible" $(yes "page f1 'action=exploitations&page=2&q=TR' | grep -q 'TR '")
ok "Recherche texte (TR Lot 7)" $(yes "page f1 'action=exploitations&q=TR+Lot+7' | grep -q 'TR Lot 7'")
ok "Filtre gouvernorat (Nabeul)" $(yes "page f1 'action=exploitations&gouvernorat=Nabeul' | grep -q 'TR Ferme A2'")
ok "Tri par superficie sans erreur" $(yes "[ \$(code f1 'exploitations&sort=superficie_ha&dir=asc') = 200 ]")
ok "Tri hors liste ignoré (pas d'injection)" $(yes "[ \$(code f1 \"exploitations&sort=id;DROP%20TABLE%20users\") = 200 ] && [ \"\$(sql 'SELECT COUNT(*) FROM users')\" -ge 3 ]")
ok "Agriculteur 2 ne voit pas les exploitations de karim" $(yes "! page f2 'action=exploitations' | grep -q 'TR Ferme A2'")
sql "INSERT INTO parcelles (exploitation_id,nom,surface_ha) VALUES ($ID,'TR Parcelle',1)"
post f1 exploitation_delete exploitations -d "id=$ID" >/dev/null
ok "Suppression refusée si l'exploitation contient des parcelles" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM exploitations WHERE id=$ID\")\" = 1 ]")
sql "DELETE FROM parcelles WHERE nom='TR Parcelle'"
post f1 exploitation_delete exploitations -d "id=$ID" >/dev/null
ok "Suppression POST + CSRF réussie quand elle est vide" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM exploitations WHERE id=$ID\")\" = 0 ]")

echo "== Notifications"
sql "DELETE FROM notifications WHERE titre LIKE 'TR %'"
K=$(sql "SELECT id FROM users WHERE username='karim'"); F2=$(sql "SELECT id FROM users WHERE username='tr_farmer2'")
sql "INSERT INTO notifications (user_id,type,titre,message,lien) VALUES ($K,'systeme','TR note 1','Bonjour','exploitations'),($K,'meteo','TR note 2',NULL,NULL),($K,'finance','TR note 3',NULL,'http://evil.example'),($F2,'systeme','TR note autrui',NULL,NULL)"
N1=$(sql "SELECT id FROM notifications WHERE titre='TR note 1'"); N2=$(sql "SELECT id FROM notifications WHERE titre='TR note 2'"); N3=$(sql "SELECT id FROM notifications WHERE titre='TR note 3'"); NX=$(sql "SELECT id FROM notifications WHERE titre='TR note autrui'")
ok "Page notifications : voit les siennes, pas celles d'autrui" $(yes "page f1 'action=notifications' | grep -q 'TR note 1' && ! page f1 'action=notifications' | grep -q 'TR note autrui'")
ok "Filtre type (meteo)" $(yes "page f1 'action=notifications&type=meteo' | grep -q 'TR note 2' && ! page f1 'action=notifications&type=meteo' | grep -q 'TR note 1'")
ok "Filtre non lues" $(yes "page f1 'action=notifications&filter=unread' | grep -q 'TR note 1'")
ok "Compteur de la cloche affiché sur le tableau de bord" $(yes "page f1 'action=dashboard' | grep -q '<b>[0-9]'")
RES=$(post f1 notification_read notifications -d "id=$N1")
ok "Ouvrir une notification la marque lue et redirige vers son lien interne" $(yes "[ \"\$(sql \"SELECT lu FROM notifications WHERE id=$N1\")\" = 1 ] && [ $RES = 302 ]")
post f1 notification_read notifications -d "id=$N3" >/dev/null
ok "Lien externe ignoré (pas de redirection ouverte)" $(yes "! grep -q evil $J/last.html && [ \"\$(sql \"SELECT lu FROM notifications WHERE id=$N3\")\" = 1 ]")
post f1 notification_read notifications -d "id=$NX" >/dev/null
ok "Notification d'autrui non modifiable (anti-IDOR)" $(yes "[ \"\$(sql \"SELECT lu FROM notifications WHERE id=$NX\")\" = 0 ]")
post f1 notification_delete notifications -d "id=$NX" >/dev/null
ok "Notification d'autrui non supprimable" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM notifications WHERE id=$NX\")\" = 1 ]")
post f1 notification_delete notifications -d "id=$N2" >/dev/null
ok "Suppression de sa propre notification" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM notifications WHERE id=$N2\")\" = 0 ]")
curl -s -o /dev/null -b $J/f1 -d "id=$N1" "$B?action=notification_delete"
ok "Suppression sans CSRF refusée" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM notifications WHERE id=$N1\")\" = 1 ]")
sql "INSERT INTO notifications (user_id,type,titre) VALUES ($K,'systeme','TR non lue')"
post f1 notifications_readall notifications >/dev/null
ok "Tout marquer comme lu (uniquement les siennes)" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM notifications WHERE user_id=$K AND lu=0\")\" = 0 ] && [ \"\$(sql \"SELECT lu FROM notifications WHERE id=$NX\")\" = 0 ]")

echo "== Spécialiste : profil professionnel"
post sp specialist_profile specialist_profile -d "specialite=Pirate&annees_experience=5" >/dev/null
ok "Spécialité hors liste refusée" $(yes "grep -q 'spécialité dans la liste' $J/last.html")
post sp specialist_profile specialist_profile -d "specialite=Irrigation et eau&annees_experience=-3" >/dev/null
ok "Expérience négative refusée" $(yes "grep -q 'entre 0 et 60' $J/last.html")
post sp specialist_profile specialist_profile -d "specialite=Irrigation et eau&annees_experience=99" >/dev/null
ok "Expérience > 60 refusée" $(yes "grep -q 'entre 0 et 60' $J/last.html")
curl -s -o /dev/null -b $J/sp -d "specialite=Irrigation et eau&annees_experience=5" "$B?action=specialist_profile"
ok "Enregistrement sans CSRF refusé" $(yes "[ \"\$(sql \"SELECT annees_experience FROM specialiste_profils sp JOIN users u ON u.id=sp.user_id WHERE u.username='specialiste'\")\" != 5 ]")
post sp specialist_profile specialist_profile --data-urlencode "specialite=Irrigation et eau" -d "annees_experience=9&zone_gouvernorat=Sfax&disponible=1" --data-urlencode "bio=Expert <b>eau</b>" >/dev/null
ok "Profil enregistré (mise à jour du profil existant)" $(yes "[ \"\$(sql \"SELECT CONCAT(annees_experience,zone_gouvernorat) FROM specialiste_profils sp JOIN users u ON u.id=sp.user_id WHERE u.username='specialiste'\")\" = '9Sfax' ]")
post sp2 specialist_profile specialist_profile -d "specialite=Mara%C3%AEchage&annees_experience=2&zone_gouvernorat=Sousse" >/dev/null
ok "Premier profil créé pour un spécialiste sans profil" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM specialiste_profils sp JOIN users u ON u.id=sp.user_id WHERE u.username='tr_spec2'\")\" = 1 ]")
ok "Un spécialiste ne modifie que SON profil (profil de specialiste inchangé)" $(yes "[ \"\$(sql \"SELECT annees_experience FROM specialiste_profils sp JOIN users u ON u.id=sp.user_id WHERE u.username='specialiste'\")\" = 9 ]")

echo "== Annuaire des spécialistes (agriculteur)"
ok "Annuaire 200 pour l'agriculteur" $(yes "[ \$(code f1 specialists) = 200 ]")
ok "Spécialiste avec profil visible" $(yes "page f1 'action=specialists' | grep -q 'Irrigation et eau'")
ok "Spécialiste suspendu masqué" $(yes "! page f1 'action=specialists' | grep -q 'Suspendu'")
ok "Bio échappée (XSS) dans l'annuaire" $(yes "! page f1 'action=specialists' | grep -q '<b>eau</b>'")
ok "Filtre par spécialité" $(yes "page f1 'action=specialists&specialite=Mara%C3%AEchage' | grep -q 'Profil' && ! page f1 'action=specialists&specialite=Mara%C3%AEchage' | grep -q 'Irrigation et eau</span>'")
ok "Filtre par zone" $(yes "page f1 'action=specialists&zone=Sousse' | grep -q 'Maraîchage'")

echo "== Données agricoles (spécialiste, lecture seule)"
ok "Liste agriculteurs visible" $(yes "page sp 'action=agri_data' | grep -q 'Ben Salah\|Karim'")
ok "E-mails des agriculteurs non exposés" $(yes "! page sp 'action=agri_data' | grep -q 'karim@agrismart.local'")
ok "Recherche par nom" $(yes "page sp 'action=agri_data&q=Paysan' | grep -q 'Paysan' && ! page sp 'action=agri_data&q=Paysan' | grep -q 'Karim'")
KID=$(sql "SELECT id FROM users WHERE username='karim'")
ok "Fiche agriculteur 200" $(yes "[ \$(code sp \"agri_farmer&id=$KID\") = 200 ]")
AID=$(sql "SELECT id FROM users WHERE username='admin'")
ok "Fiche d'un non-agriculteur -> 404" $(yes "[ \$(code sp \"agri_farmer&id=$AID\") = 404 ]")
ok "Fiche sans e-mail ni téléphone" $(yes "! page sp \"action=agri_farmer&id=$KID\" | grep -q 'karim@agrismart.local'")
ok "Consultation journalisée" $(yes "[ \"\$(sql \"SELECT COUNT(*) FROM audit_log WHERE action='agri_data_view'\")\" -ge 1 ]")
ok "Tri injectable ignoré" $(yes "[ \$(code sp \"agri_data&sort=id;DROP%20TABLE%20users\") = 200 ]")

echo "== Rôle relu en base à chaque requête"
sql "UPDATE users SET role='specialiste' WHERE username='tr_farmer2'"
ok "Ex-agriculteur promu spécialiste : 403 immédiat sur exploitations" $(yes "[ \$(code f2 exploitations) = 403 ]")

sql "DELETE FROM users WHERE username LIKE 'tr_%'; DELETE FROM exploitations WHERE nom LIKE 'TR %'; DELETE FROM notifications WHERE titre LIKE 'TR %';"
kill $SRV 2>/dev/null; rm -rf $J
echo; echo "Résultat : $PASS réussis, $FAIL échoués"; [ $FAIL -eq 0 ]
