#!/usr/bin/env bash
cd "$(dirname "$0")/.."
PORT=8099; B="http://127.0.0.1:$PORT/index.php"; PASS=0; FAIL=0
php -S 127.0.0.1:$PORT >/tmp/phpserver_redesign.log 2>&1 & SRV=$!; sleep 1.5
J=$(mktemp -d)
ok(){ if [ "$2" = "1" ]; then echo "  ✔ $1"; PASS=$((PASS+1)); else echo "  ✘ $1"; FAIL=$((FAIL+1)); fi; }
yes(){ if eval "$1"; then echo 1; else echo 0; fi; }
tok(){ curl -s -b $J/$1 -c $J/$1 "$B?action=$2" | grep -o 'name="csrf_token" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
code(){ curl -s -o /dev/null -w '%{http_code}' -b $J/$1 -c $J/$1 "$B?action=$2"; }
page(){ curl -s -b $J/$1 -c $J/$1 "$B?$2"; }
login(){ T=$(tok $1 login); curl -s -o $J/login.html -w '%{http_code}|%{redirect_url}' -b $J/$1 -c $J/$1 --data-urlencode "csrf_token=$T" --data-urlencode "email=$2" --data-urlencode "password=$3" --data-urlencode "role=$4" "$B?action=login"; }
post(){ local jar=$1 act=$2 from=$3; shift 3; local T=$(tok $jar $from)
  curl -s -o $J/last.html -w '%{http_code}|%{redirect_url}' -b $J/$jar -c $J/$jar --data-urlencode "csrf_token=$T" "$@" "$B?action=$act"; }
sql(){ mysql -u root -N agrismart_ai -e "$1"; }
PW='AgriSmart@2026'

HASH=$(sql "SELECT password FROM users WHERE username='karim'")
sql "DELETE FROM consultations; DELETE FROM users WHERE username LIKE 'rd_%'; UPDATE users SET statut='actif' WHERE username IN ('karim','specialiste','admin');"
sql "INSERT INTO users (username,email,password,role,statut,nom,prenom,gouvernorat) VALUES
     ('rd_farmer2','rd_farmer2@t.tn','$HASH','agriculteur','actif','Deux','Fermier','Tunis'),
     ('rd_spec2','rd_spec2@t.tn','$HASH','specialiste','actif','Deux','Expert','Sousse')"
sql "INSERT INTO specialiste_profils (user_id,specialite,annees_experience,zone_gouvernorat,disponible) SELECT id,'Maraîchage',4,'Sousse',1 FROM users WHERE username='rd_spec2'"
sql "INSERT INTO specialiste_profils (user_id,specialite,annees_experience,zone_gouvernorat,disponible) SELECT id,'Irrigation et eau',8,'Sfax',1 FROM users WHERE username='specialiste' AND NOT EXISTS (SELECT 1 FROM specialiste_profils p JOIN users u ON u.id=p.user_id WHERE u.username='specialiste')"
SID=$(sql "SELECT id FROM users WHERE username='specialiste'")
KID=$(sql "SELECT id FROM users WHERE username='karim'")

echo "== Connexion par profil (rôle vérifié en base)"
R=$(login m1 karim@agrismart.local $PW admin)
ok "Agriculteur qui choisit « Administrateur » : refusé (200)" $(yes "echo '$R' | grep -q '^200'")
ok "Message explicite sur le profil attendu" $(yes "grep -q 'Agriculteur' $J/login.html && grep -q 'pas un compte' $J/login.html")
ok "Aucune session ouverte après refus" $(yes "[ \$(code m1 dashboard) = 302 ]")
R=$(login m2 specialiste@agrismart.local $PW agriculteur); ok "Expert qui choisit « Agriculteur » : refusé" $(yes "echo '$R' | grep -q '^200'")
R=$(login m3 admin@agrismart.local $PW specialiste); ok "Admin qui choisit « Expert » : refusé" $(yes "echo '$R' | grep -q '^200'")
R=$(login m4 karim@agrismart.local $PW ''); ok "Profil absent : refusé" $(yes "echo '$R' | grep -q '^200' && grep -q 'choisir votre profil' $J/login.html")
R=$(login m5 karim@agrismart.local $PW superadmin); ok "Profil inconnu : refusé" $(yes "echo '$R' | grep -q '^200'")
R=$(login m6 karim@agrismart.local mauvais admin); ok "Mauvais mot de passe : message générique (rôle non révélé)" $(yes "grep -q 'incorrect' $J/login.html && ! grep -q 'pas un compte' $J/login.html")
ok "Refus de profil journalisé (audit_log)" $(yes "[ \$(sql \"SELECT COUNT(*) FROM audit_log WHERE action='login_role_mismatch'\") -ge 3 ]")
ok "Agriculteur -> tableau de bord agriculteur" $(yes "login f1 karim@agrismart.local $PW agriculteur | grep -q 'action=dashboard'")
ok "Expert -> espace expert" $(yes "login sp specialiste@agrismart.local $PW specialiste | grep -q 'action=specialist'")
ok "Admin -> back office" $(yes "login adm admin@agrismart.local $PW admin | grep -q 'action=admin'")
login f2 rd_farmer2@t.tn $PW agriculteur >/dev/null
login sp2 rd_spec2@t.tn $PW specialiste >/dev/null
ok "Page de connexion : 3 profils proposés" $(yes "curl -s '$B?action=login' | grep -c 'name=\"role\"' | grep -q '^3$'")

echo "== Cloisonnement des espaces"
ok "Anonyme sur admin_exploitations -> login" $(yes "curl -s -o /dev/null -w '%{redirect_url}' '$B?action=admin_exploitations' | grep -q action=login")
for a in admin_exploitations admin_experts admin_consultations admin_alerts admin_reports admin_settings expert_requests expert_history; do
  ok "Agriculteur sur $a -> 403" $(yes "[ \$(code f1 $a) = 403 ]"); done
for a in admin_exploitations admin_experts admin_consultations admin_reports admin_settings consultations consultation_create; do
  ok "Expert sur $a -> 403" $(yes "[ \$(code sp $a) = 403 ]"); done
for a in consultations consultation_create expert_requests expert_history; do
  ok "Admin sur $a (autre espace) -> 403" $(yes "[ \$(code adm $a) = 403 ]"); done

echo "== Inscription expert (validation par l'administrateur)"
post v register register -d "account_type=specialiste&username=rd_newexpert&email=rd_newexpert@t.tn&prenom=Nadia&nom=Expert&password=Passw0rd!&password_confirm=Passw0rd!" >/dev/null
ok "Spécialité obligatoire pour un expert" $(yes "grep -q 'spécialité dans la liste' $J/last.html")
R=$(post v register register -d "account_type=specialiste&username=rd_newexpert&email=rd_newexpert@t.tn&prenom=Nadia&nom=Expert&specialite=Arboriculture&annees_experience=6&zone_gouvernorat=Sfax&bio=Oliviers&password=Passw0rd!&password_confirm=Passw0rd!")
ok "Inscription expert -> redirection connexion (registered=expert)" $(yes "echo '$R' | grep -q 'registered=expert'")
ok "Compte créé avec le rôle specialiste, SUSPENDU" $(yes "[ \"\$(sql \"SELECT CONCAT(role,'/',statut) FROM users WHERE username='rd_newexpert'\")\" = 'specialiste/suspendu' ]")
ok "Profil professionnel créé (indisponible tant que non validé)" $(yes "[ \"\$(sql \"SELECT CONCAT(specialite,'/',disponible) FROM specialiste_profils p JOIN users u ON u.id=p.user_id WHERE u.username='rd_newexpert'\")\" = 'Arboriculture/0' ]")
ok "Administrateurs notifiés" $(yes "[ \$(sql \"SELECT COUNT(*) FROM notifications WHERE titre LIKE '%expert à valider%'\") -ge 1 ]")
R=$(login ne rd_newexpert@t.tn 'Passw0rd!' specialiste)
ok "Connexion refusée tant que non validé (message d'attente)" $(yes "echo '$R' | grep -q '^200' && grep -q 'attente de validation' $J/login.html")
ok "Expert en attente visible dans la gestion des experts" $(yes "page adm 'action=admin_experts&tab=attente' | grep -q 'rd_newexpert@t.tn'")
NID=$(sql "SELECT id FROM users WHERE username='rd_newexpert'")
post sp admin_experts specialist -d "id=$NID&op=approve" >/dev/null
ok "Un expert ne peut pas valider un compte (403)" $(yes "[ \"\$(sql \"SELECT statut FROM users WHERE id=$NID\")\" = suspendu ]")
post adm admin_experts admin_experts -d "id=$NID&op=approve" >/dev/null
ok "Validation par l'admin : compte actif et disponible" $(yes "[ \"\$(sql \"SELECT CONCAT(u.statut,'/',p.disponible) FROM users u JOIN specialiste_profils p ON p.user_id=u.id WHERE u.id=$NID\")\" = 'actif/1' ]")
ok "Expert validé -> connexion vers l'espace expert" $(yes "login ne2 rd_newexpert@t.tn 'Passw0rd!' specialiste | grep -q 'action=specialist'")
post v3 register register --data-urlencode "nom_complet=Salma Ben Ali" -d "email=rd_auto.x@t.tn&gouvernorat=Nabeul&password=Passw0rd!&password_confirm=Passw0rd!" >/dev/null
ok "Formulaire du modèle : nom complet découpé + nom d'utilisateur généré" $(yes "[ \"\$(sql \"SELECT CONCAT(username,'/',prenom,'/',nom,'/',role) FROM users WHERE email='rd_auto.x@t.tn'\")\" = 'rd_auto_x/Salma/Ben Ali/agriculteur' ]")
post v4 register register --data-urlencode "nom_complet=Autre Salma" -d "email=rd_auto.x@autre.tn&password=Passw0rd!&password_confirm=Passw0rd!" >/dev/null
ok "Nom d'utilisateur déjà pris : suffixe unique" $(yes "[ \"\$(sql \"SELECT username FROM users WHERE email='rd_auto.x@autre.tn'\")\" = 'rd_auto_x2' ]")
post v2 register register -d "account_type=admin&role=admin&username=rd_hack&email=rd_hack@t.tn&password=Passw0rd!&password_confirm=Passw0rd!" >/dev/null
ok "account_type=admin ignoré : compte agriculteur" $(yes "[ \"\$(sql \"SELECT role FROM users WHERE username='rd_hack'\")\" = agriculteur ]")

echo "== Demandes & consultations"
EID=$(sql "SELECT id FROM exploitations WHERE user_id=$KID ORDER BY id LIMIT 1")
ok "Création sans CSRF refusée" $(yes "curl -s -b $J/f1 -d 'sujet=Test sans jeton&message=xxxxxxxxxxxxx&categorie=autre&priorite=normale' '$B?action=consultation_create' | grep -q 'Jeton de sécurité'")
post f1 consultation_create consultation_create -d "sujet=abc&message=court&categorie=autre&priorite=normale" >/dev/null
ok "Sujet et message trop courts refusés" $(yes "grep -q 'entre 5 et 150' $J/last.html && grep -q 'entre 10 et 3' $J/last.html")
F2E=$(sql "SELECT id FROM exploitations WHERE user_id<>$KID ORDER BY id LIMIT 1")
if [ -n "$F2E" ]; then post f1 consultation_create consultation_create -d "sujet=Exploitation d'autrui&message=Ceci ne doit pas passer&categorie=autre&priorite=normale&exploitation_id=$F2E" >/dev/null
  ok "Exploitation d'un autre agriculteur refusée" $(yes "grep -q 'Exploitation invalide' $J/last.html"); fi
R=$(post f1 consultation_create consultation_create --data-urlencode "sujet=Feuilles <script>alert(1)</script> jaunes" -d "message=Mes oliviers jaunissent depuis deux semaines.&categorie=maladie&priorite=urgente&specialiste_id=$SID&exploitation_id=$EID")
CID=$(sql "SELECT id FROM consultations WHERE agriculteur_id=$KID ORDER BY id DESC LIMIT 1")
ok "Demande créée (ciblée sur un expert, statut en_attente)" $(yes "[ \"\$(sql \"SELECT CONCAT(statut,'/',specialiste_id,'/',priorite) FROM consultations WHERE id=$CID\")\" = \"en_attente/$SID/urgente\" ]")
ok "Redirection vers la demande" $(yes "echo '$R' | grep -q 'consultation_show'")
ok "Expert ciblé notifié" $(yes "[ \$(sql \"SELECT COUNT(*) FROM notifications WHERE user_id=$SID AND titre LIKE 'Demande URGENTE%'\") -ge 1 ]")
ok "L'expert voit la demande dans sa file" $(yes "page sp 'action=expert_requests' | grep -q 'oliviers\|Feuilles'")
ok "Sujet piégé échappé (XSS)" $(yes "page sp \"action=expert_request&id=$CID\" | grep -q '&lt;script&gt;' && ! page sp \"action=expert_request&id=$CID\" | grep -q '<script>alert'")
ok "Fiche demande : exploitation visible, e-mail de l'agriculteur masqué" $(yes "page sp \"action=expert_request&id=$CID\" | grep -q 'Concernée' && ! page sp \"action=expert_request&id=$CID\" | grep -q 'karim@agrismart.local'")
ok "Autre expert : demande ciblée invisible (404)" $(yes "[ \$(code sp2 \"expert_request&id=$CID\") = 404 ]")
ok "Autre agriculteur : demande invisible (404)" $(yes "[ \$(code f2 \"consultation_show&id=$CID\") = 404 ]")
post sp2 expert_reply specialist_profile -d "id=$CID&reponse=Je réponds à la place d'un autre expert" >/dev/null
ok "Autre expert ne peut pas répondre (404, rien écrit)" $(yes "[ \"\$(sql \"SELECT COALESCE(reponse,'')  FROM consultations WHERE id=$CID\")\" = '' ]")
post sp expert_take specialist_profile -d "id=$CID" >/dev/null
ok "Prise en charge -> en_cours" $(yes "[ \"\$(sql \"SELECT statut FROM consultations WHERE id=$CID\")\" = en_cours ]")
post sp expert_reply specialist_profile -d "id=$CID&reponse=court" >/dev/null
ok "Réponse trop courte refusée" $(yes "[ \"\$(sql \"SELECT statut FROM consultations WHERE id=$CID\")\" = en_cours ]")
post sp expert_reply specialist_profile -d "id=$CID&reponse=Probable carence en azote, à confirmer par analyse foliaire.&recommandations=Analyse foliaire puis apport fractionné." >/dev/null
ok "Réponse enregistrée -> repondue (date renseignée)" $(yes "[ \"\$(sql \"SELECT statut FROM consultations WHERE id=$CID AND repondue_le IS NOT NULL\")\" = repondue ]")
ok "Agriculteur notifié de la réponse" $(yes "[ \$(sql \"SELECT COUNT(*) FROM notifications WHERE user_id=$KID AND titre LIKE '%a répondu%'\") -ge 1 ]")
ok "Agriculteur voit la réponse et les recommandations" $(yes "page f1 \"action=consultation_show&id=$CID\" | grep -q 'analyse foliaire' && page f1 \"action=consultation_show&id=$CID\" | grep -q 'Recommandations'")
ok "Historique expert : intervention listée" $(yes "page sp 'action=expert_history' | grep -q 'Feuilles'")
post f2 consultation_close consultation_create -d "id=$CID" >/dev/null
ok "Autre agriculteur ne peut pas clôturer" $(yes "[ \"\$(sql \"SELECT statut FROM consultations WHERE id=$CID\")\" = repondue ]")
post f1 consultation_close consultation_create -d "id=$CID" >/dev/null
ok "Clôture par l'agriculteur" $(yes "[ \"\$(sql \"SELECT statut FROM consultations WHERE id=$CID\")\" = cloturee ]")
post f1 consultation_create consultation_create -d "sujet=Question ouverte irrigation&message=Combien arroser mes tomates en juillet ?&categorie=irrigation&priorite=normale" >/dev/null
OID=$(sql "SELECT id FROM consultations WHERE agriculteur_id=$KID ORDER BY id DESC LIMIT 1")
ok "Demande ouverte : visible par tous les experts" $(yes "[ \$(code sp2 \"expert_request&id=$OID\") = 200 ] && [ \$(code sp \"expert_request&id=$OID\") = 200 ]")
post sp2 expert_take specialist_profile -d "id=$OID" >/dev/null
ok "Après prise en charge par un expert, invisible pour l'autre (404)" $(yes "[ \$(code sp \"expert_request&id=$OID\") = 404 ]")
ok "Admin supervise la demande (200)" $(yes "[ \$(code adm \"admin_consultation&id=$OID\") = 200 ]")
post adm admin_consultation admin_alerts -d "id=$OID&specialiste_id=$SID" >/dev/null
ok "Admin réattribue la demande à un autre expert" $(yes "[ \"\$(sql \"SELECT specialiste_id FROM consultations WHERE id=$OID\")\" = \"$SID\" ]")
post adm admin_consultation admin_alerts -d "id=$OID&specialiste_id=$KID" >/dev/null
ok "Réattribution à un non-expert refusée" $(yes "[ \"\$(sql \"SELECT specialiste_id FROM consultations WHERE id=$OID\")\" = \"$SID\" ]")

echo "== Back office : pages et actions"
for a in admin admin_exploitations admin_experts admin_consultations admin_alerts admin_reports admin_settings users; do
  ok "Admin sur $a -> 200" $(yes "[ \$(code adm $a) = 200 ]"); done
ok "Fiche exploitation (admin) -> 200" $(yes "[ \$(code adm \"admin_exploitation&id=$EID\") = 200 ]")
ok "Exploitation inexistante -> 404" $(yes "[ \$(code adm 'admin_exploitation&id=999999') = 404 ]")
ok "Liste des exploitations : filtre gouvernorat" $(yes "page adm 'action=admin_exploitations&gouvernorat=Nabeul' | grep -q 'Serre Les Orangers' && ! page adm 'action=admin_exploitations&gouvernorat=Nabeul' | grep -q 'Ferme El Amel'")
N0=$(sql "SELECT COUNT(*) FROM notifications"); NA=$(sql "SELECT COUNT(*) FROM users WHERE role='agriculteur' AND statut='actif'")
post adm admin_broadcast admin_alerts -d "cible=agriculteur&type=meteo&titre=RD Canicule prévue&message=Irriguez tôt le matin." >/dev/null
ok "Diffusion : une notification par agriculteur actif" $(yes "[ \$(( \$(sql 'SELECT COUNT(*) FROM notifications') - $N0 )) = $NA ]")
ok "Diffusion reçue par l'agriculteur" $(yes "page f1 'action=notifications' | grep -q 'RD Canicule'")
post adm admin_broadcast admin_alerts -d "cible=pirates&type=meteo&titre=x" >/dev/null
ok "Diffusion invalide refusée" $(yes "[ \$(sql \"SELECT COUNT(*) FROM notifications WHERE titre='x'\") = 0 ]")
post adm admin_settings admin_settings -d "valeurs[prix_eau_dt_m3]=abc" >/dev/null
ok "Paramètre numérique invalide refusé" $(yes "grep -q 'nombre positif' $J/last.html")
post adm admin_settings admin_settings -d "valeurs[prix_eau_dt_m3]=0,350" >/dev/null
ok "Paramètre enregistré (virgule acceptée) et journalisé" $(yes "[ \"\$(sql \"SELECT valeur FROM parametres WHERE cle='prix_eau_dt_m3'\")\" = '0.350' ] && [ \$(sql \"SELECT COUNT(*) FROM audit_log WHERE action='setting_update'\") -ge 1 ]")
sql "UPDATE parametres SET valeur='0.300' WHERE cle='prix_eau_dt_m3'"

echo "== Tableaux de bord et pages publiques"
ok "Accueil public 200 + compteurs en direct" $(yes "curl -s '$B?action=home' | grep -q 'data-count'")
ok "Tableau de bord agriculteur 200 (navigation horizontale)" $(yes "page f1 'action=dashboard' | grep -q 'class=\"topnav\"'")
ok "Tableau de bord expert 200 (barre latérale)" $(yes "page sp 'action=specialist' | grep -q 'class=\"sidebar\"'")
ok "Tableau de bord admin : graphique d'activité" $(yes "page adm 'action=admin' | grep -q 'chart-line'")
ok "Menu admin : lien Experts présent, absent pour l'expert" $(yes "page adm 'action=admin' | grep -q 'action=admin_experts' && ! page sp 'action=specialist' | grep -q 'action=admin_experts'")
ok "Annuaire : bouton « Demander un avis »" $(yes "page f1 'action=specialists' | grep -q 'consultation_create'")

sql "DELETE FROM consultations; DELETE FROM users WHERE username LIKE 'rd_%'; DELETE FROM notifications WHERE titre LIKE 'RD %'"
kill $SRV 2>/dev/null; rm -rf $J
echo; echo "Résultat : $PASS réussis, $FAIL échoués"
[ $FAIL -eq 0 ]
