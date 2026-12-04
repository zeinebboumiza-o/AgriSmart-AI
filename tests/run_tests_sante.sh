#!/usr/bin/env bash
cd "$(dirname "$0")/.."
PORT=8098; B="http://127.0.0.1:$PORT/index.php"; PASS=0; FAIL=0
php -S 127.0.0.1:$PORT >/tmp/phpserver_sante.log 2>&1 & SRV=$!; sleep 1.5
J=$(mktemp -d)
ok(){ if [ "$2" = "1" ]; then echo "  ✔ $1"; PASS=$((PASS+1)); else echo "  ✘ $1"; FAIL=$((FAIL+1)); fi; }
yes(){ if eval "$1"; then echo 1; else echo 0; fi; }
sql(){ mysql -u root -N agrismart_ai -e "$1"; }
tok(){ curl -s -b $J/$1 -c $J/$1 "$B?action=$2" | grep -o 'name="csrf_token" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
login(){ T=$(tok $1 login); curl -s -o /dev/null -b $J/$1 -c $J/$1 --data-urlencode "csrf_token=$T" --data-urlencode "email=$2" --data-urlencode "password=$PW" --data-urlencode "role=$3" "$B?action=login"
         eval "TK_$1=\$(tok $1 profil)"; }
get(){ curl -s -o $J/out.html -w '%{http_code}' -b $J/$1 -c $J/$1 "$B?$2"; }
post(){ local s=$1 q=$2; shift 2; local t; eval "t=\$TK_$s"; curl -s -o $J/out.html -w '%{http_code}|%{redirect_url}' -b $J/$s -c $J/$s -F "csrf_token=$t" "$@" "$B?$q"; }
has(){ grep -q "$1" $J/out.html; }
PW='AgriSmart@2026'; TODAY=$(date +%F); TOMORROW=$(date -d tomorrow +%F 2>/dev/null || date -v+1d +%F)

HASH=$(sql "SELECT password FROM users WHERE username='karim'")
sql "DELETE FROM users WHERE username LIKE 'st_%'; UPDATE users SET statut='actif' WHERE username IN ('karim','specialiste','admin');"
sql "DELETE FROM observations WHERE user_id = (SELECT id FROM users WHERE username='karim')"
mysql -u root agrismart_ai < database/seed_demo_sante.sql
sql "INSERT INTO users (username,email,password,role,statut,nom,prenom,gouvernorat) VALUES
     ('st_farmer2','st_farmer2@t.tn','$HASH','agriculteur','actif','Autre','Fermier','Tunis'),
     ('st_spec2','st_spec2@t.tn','$HASH','specialiste','actif','Deux','Expert','Sousse')"
KID=$(sql "SELECT id FROM users WHERE username='karim'"); SID=$(sql "SELECT id FROM users WHERE username='specialiste'")
F2=$(sql "SELECT id FROM users WHERE username='st_farmer2'")
sql "INSERT INTO exploitations (user_id,nom,gouvernorat,superficie_ha) VALUES ($F2,'ST Ferme','Tunis',5)"
sql "INSERT INTO parcelles (exploitation_id,nom,surface_ha) SELECT id,'ST Parcelle',5 FROM exploitations WHERE user_id=$F2"
sql "INSERT INTO parcelle_cultures (parcelle_id,culture_id,surface_ha,date_semis,statut) SELECT p.id,(SELECT id FROM cultures WHERE nom='Blé'),5,DATE_SUB(CURDATE(),INTERVAL 40 DAY),'en_cours' FROM parcelles p WHERE p.nom='ST Parcelle'"
PC_F2=$(sql "SELECT pc.id FROM parcelle_cultures pc JOIN parcelles p ON p.id=pc.parcelle_id WHERE p.nom='ST Parcelle'")
sql "INSERT INTO observations (date_observation,description,symptomes,statut,parcelle_culture_id,user_id) VALUES (DATE_SUB(CURDATE(),INTERVAL 3 DAY),'ST observation d un autre agriculteur','jaunissement','ouverte',$PC_F2,$F2)"
O_F2=$(sql "SELECT id FROM observations WHERE user_id=$F2")
PC_TOM=$(sql "SELECT pc.id FROM parcelle_cultures pc JOIN cultures c ON c.id=pc.culture_id JOIN parcelles p ON p.id=pc.parcelle_id JOIN exploitations e ON e.id=p.exploitation_id WHERE e.user_id=$KID AND c.nom='Tomate'")
PC_PIM=$(sql "SELECT pc.id FROM parcelle_cultures pc JOIN cultures c ON c.id=pc.culture_id JOIN parcelles p ON p.id=pc.parcelle_id JOIN exploitations e ON e.id=p.exploitation_id WHERE e.user_id=$KID AND c.nom='Piment'")
O_RES=$(sql "SELECT id FROM observations WHERE user_id=$KID AND statut='resolue' ORDER BY date_observation LIMIT 1")
O_INS=$(sql "SELECT id FROM observations WHERE user_id=$KID AND symptomes='insectes,deformation'")
C_INS=$(sql "SELECT id FROM conseils WHERE observation_id=$O_INS")
C_RES=$(sql "SELECT id FROM conseils WHERE observation_id=$O_RES")
C_RECENT=$(sql "SELECT id FROM conseils WHERE type_conseil='irrigation' AND user_id=$SID ORDER BY id DESC LIMIT 1")

login f1 karim@agrismart.local agriculteur; login f2 st_farmer2@t.tn agriculteur
login sp specialiste@agrismart.local specialiste; login sp2 st_spec2@t.tn specialiste; login adm admin@agrismart.local admin

echo "== Agriculteur : READ"
ok "Liste de ses observations (200)" $(yes "[ \$(get f1 action=observations) = 200 ] && has 'Santé des cultures'")
ok "Ne voit pas les observations d'autrui" $(yes "! has 'Fermier'")
ok "Filtre par statut" $(yes "[ \$(get f1 'action=observations&statut=resolue') = 200 ] && grep -q 'sym-tag.>Moisissure' $J/out.html && ! grep -q 'sym-tag.>Insectes' $J/out.html")
ok "Détail + conseils joints + badge « éprouvé »" $(yes "[ \$(get f1 action=observation_show\&id=$O_RES) = 200 ] && has 'fongicide' && has 'Conseil éprouvé'")
ok "R1 : observation d'autrui -> 404" $(yes "[ \$(get f1 action=observation_show\&id=$O_F2) = 404 ]")
ok "Expert exclu de l'espace agriculteur (403)" $(yes "[ \$(get sp action=observations) = 403 ]")

echo "== Agriculteur : CREATE (validation PHP)"
ok "Formulaire : la culture récoltée n'est pas proposée" $(yes "[ \$(get f1 action=observation_create) = 200 ] && ! grep -q 'value=\"$PC_PIM\"' $J/out.html")
post f1 action=observation_create -F parcelle_culture_id=$PC_TOM -F date_observation=$TODAY -F description=court >/dev/null
ok "R4 description trop courte + aucun symptôme" $(yes "has '10 à 1000' && has 'au moins un symptôme'")
post f1 action=observation_create -F parcelle_culture_id=$PC_PIM -F date_observation=$TODAY -F "description=Une description assez longue" -F "symptomes[]=jaunissement" >/dev/null
ok "R2 culture récoltée refusée" $(yes "has 'récoltée ou abandonnée'")
post f1 action=observation_create -F parcelle_culture_id=$PC_F2 -F date_observation=$TODAY -F "description=Une description assez longue" -F "symptomes[]=jaunissement" >/dev/null
ok "R1 culture d'un autre agriculteur refusée" $(yes "has 'récoltée ou abandonnée'")
post f1 action=observation_create -F parcelle_culture_id=$PC_TOM -F date_observation=$TOMORROW -F "description=Une description assez longue" -F "symptomes[]=jaunissement" >/dev/null
ok "R3 date future refusée" $(yes "has 'dans le futur'")
post f1 action=observation_create -F parcelle_culture_id=$PC_TOM -F date_observation=2020-01-01 -F "description=Une description assez longue" -F "symptomes[]=jaunissement" >/dev/null
ok "R3 date avant le semis refusée" $(yes "has 'précéder le semis'")
D2=$(sql "SELECT date_observation FROM observations WHERE parcelle_culture_id=$PC_TOM ORDER BY date_observation DESC LIMIT 1")
post f1 action=observation_create -F parcelle_culture_id=$PC_TOM -F date_observation=$D2 -F "description=Une description assez longue" -F "symptomes[]=jaunissement" >/dev/null
ok "R8 doublon (même culture, même jour) refusé" $(yes "has 'déjà une observation'")
post f1 action=observation_create -F parcelle_culture_id=$PC_TOM -F date_observation=$TODAY -F "description=Une description assez longue" -F "symptomes[]=pirate" >/dev/null
ok "Symptôme hors liste refusé" $(yes "has 'Symptôme inconnu'")
echo "pas une image" > $J/faux.png
post f1 action=observation_create -F parcelle_culture_id=$PC_TOM -F date_observation=$TODAY -F "description=Une description assez longue" -F "symptomes[]=jaunissement" -F "photo=@$J/faux.png;type=image/png" >/dev/null
ok "R5 faux PNG refusé (type réel lu dans le fichier)" $(yes "has 'Format refusé'")
php -r '$i=imagecreatetruecolor(20,20);imagepng($i,$argv[1]);' $J/ok.png
R=$(post f1 action=observation_create -F parcelle_culture_id=$PC_TOM -F date_observation=$TODAY -F "description=Feuilles marbrées sur le rang 2" -F "symptomes[]=jaunissement" -F "symptomes[]=deformation" -F "photo=@$J/ok.png;type=image/png")
NEW=$(sql "SELECT MAX(id) FROM observations WHERE user_id=$KID")
ok "Création valide -> détail" $(yes "echo '$R' | grep -q 'observation_show&id=$NEW'")
ok "Statut imposé « ouverte »" $(yes "[ \"\$(sql \"SELECT statut FROM observations WHERE id=$NEW\")\" = ouverte ]")
PH=$(sql "SELECT photo FROM observations WHERE id=$NEW")
ok "Photo renommée et stockée hors accès direct" $(yes "echo '$PH' | grep -Eq '^[a-f0-9]{32}\.png$' && [ -f uploads/observations/$PH ]")
ok "Photo refusée à un autre agriculteur (404)" $(yes "[ \$(get f2 action=observation_photo\&id=$NEW) = 404 ]")
ok "Photo accessible à l'expert" $(yes "[ \$(get sp action=observation_photo\&id=$NEW) = 200 ]")

echo "== Agriculteur : UPDATE / DELETE (R7)"
post f1 "action=observation_edit&id=$NEW" -F parcelle_culture_id=$PC_TOM -F date_observation=$TODAY -F "description=Feuilles marbrées sur les rangs 2 et 3" -F "symptomes[]=jaunissement" -F retirer_photo=1 >/dev/null
ok "Modification enregistrée + photo retirée" $(yes "[ \"\$(sql \"SELECT COALESCE(photo,'NULL') FROM observations WHERE id=$NEW\")\" = NULL ] && [ ! -f uploads/observations/$PH ]")
post f1 action=observation_delete -F id=$O_INS >/dev/null
ok "R7 suppression refusée si un conseil existe" $(yes "[ \$(sql \"SELECT COUNT(*) FROM observations WHERE id=$O_INS\") = 1 ]")
R=$(post f2 action=observation_delete -F id=$NEW)
ok "R1 suppression par un autre agriculteur -> 404" $(yes "echo '$R' | grep -q '^404'")

echo "== Expert : conseils (R10, R12, R13, R14, R15)"
ok "Liste de toutes les observations" $(yes "[ \$(get sp action=expert_observations) = 200 ] && has 'Fermier'")
ok "Aucun e-mail d'agriculteur exposé" $(yes "[ \$(get sp action=expert_observation\&id=$NEW) = 200 ] && ! has 'karim@agrismart.local'")
post sp action=conseil_create -F observation_id=$NEW -F type_conseil=traitement -F "contenu=Trop court" >/dev/null
ok "R12 contenu trop court refusé" $(yes "[ \$(sql \"SELECT COUNT(*) FROM conseils WHERE observation_id=$NEW\") = 0 ]")
post sp action=conseil_create -F observation_id=$O_RES -F type_conseil=traitement -F "contenu=Un conseil suffisamment long pour passer" >/dev/null
ok "R10 observation résolue : refus" $(yes "[ \$(sql \"SELECT COUNT(*) FROM conseils WHERE observation_id=$O_RES\") = 1 ]")
post sp action=conseil_create -F observation_id=$NEW -F type_conseil=prevention -F "contenu=Pulvériser une décoction de prêle et surveiller 7 jours." >/dev/null
ok "Conseil créé" $(yes "[ \$(sql \"SELECT COUNT(*) FROM conseils WHERE observation_id=$NEW\") = 1 ]")
ok "R15 observation « conseillée » + agriculteur notifié" $(yes "[ \"\$(sql \"SELECT statut FROM observations WHERE id=$NEW\")\" = conseillee ] && [ \$(sql \"SELECT COUNT(*) FROM notifications WHERE user_id=$KID AND titre LIKE 'Nouveau conseil%'\") -ge 1 ]")
post sp action=conseil_create -F observation_id=$NEW -F type_conseil=traitement -F "contenu=Second conseil du même expert sans retour" >/dev/null
ok "R13 deuxième conseil sans retour du même expert : refus" $(yes "[ \$(sql \"SELECT COUNT(*) FROM conseils WHERE observation_id=$NEW\") = 1 ]")
post sp2 action=conseil_create -F observation_id=$NEW -F type_conseil=traitement -F "contenu=Avis d'un second expert : soufre en préventif." >/dev/null
ok "Un autre expert peut conseiller" $(yes "[ \$(sql \"SELECT COUNT(*) FROM conseils WHERE observation_id=$NEW\") = 2 ]")
CID=$(sql "SELECT id FROM conseils WHERE observation_id=$NEW AND user_id=$SID"); C2=$(sql "SELECT id FROM conseils WHERE observation_id=$NEW AND user_id<>$SID")
ok "Conseil d'un autre expert : 404" $(yes "[ \$(get sp action=conseil_edit\&id=$C2) = 404 ]")
post sp "action=conseil_edit&id=$CID" -F type_conseil=traitement -F "contenu=Version corrigée : décoction de prêle tous les 5 jours." >/dev/null
ok "Modification de son conseil" $(yes "[ \"\$(sql \"SELECT type_conseil FROM conseils WHERE id=$CID\")\" = traitement ]")
ok "R14 conseil avec retour : modification refusée" $(yes "[ \$(get sp action=conseil_edit\&id=$C_RES) = 302 ]")
post sp2 action=conseil_delete -F id=$C2 >/dev/null
ok "Suppression de son conseil sans retour" $(yes "[ \$(sql \"SELECT COUNT(*) FROM conseils WHERE id=$C2\") = 0 ]")

echo "== Métier avancé : retour de l'agriculteur"
post f1 action=conseil_retour -F id=$C_RECENT -F applique=1 -F efficacite=efficace >/dev/null
ok "Retour avant 3 jours refusé" $(yes "[ -z \"\$(sql \"SELECT date_retour FROM conseils WHERE id=$C_RECENT AND date_retour IS NOT NULL\")\" ]")
R=$(post f2 action=conseil_retour -F id=$C_INS -F applique=1 -F efficacite=efficace)
ok "Retour par un autre agriculteur -> 404" $(yes "echo '$R' | grep -q '^404'")
post f1 action=conseil_retour -F id=$C_INS -F applique=1 -F efficacite=inefficace >/dev/null
ok "Inefficace sans commentaire refusé" $(yes "[ -z \"\$(sql \"SELECT date_retour FROM conseils WHERE id=$C_INS AND date_retour IS NOT NULL\")\" ]")
post f1 action=conseil_retour -F id=$C_INS -F applique=1 -F efficacite=inefficace -F "commentaire_retour=Les insectes sont toujours là" >/dev/null
ok "Retour inefficace -> observation ROUVERTE + expert notifié" $(yes "[ \"\$(sql \"SELECT statut FROM observations WHERE id=$O_INS\")\" = ouverte ] && [ \$(sql \"SELECT COUNT(*) FROM notifications WHERE user_id=$SID AND message LIKE '%ROUVERTE%'\") -ge 1 ]")
post f1 action=conseil_retour -F id=$C_INS -F applique=1 -F efficacite=efficace >/dev/null
ok "Un seul retour par conseil" $(yes "[ \"\$(sql \"SELECT efficacite FROM conseils WHERE id=$C_INS\")\" = inefficace ]")
post sp action=conseil_create -F observation_id=$O_INS -F type_conseil=traitement -F "contenu=Savon noir sur les pousses atteintes, à renouveler après 8 jours." >/dev/null
ok "Après réouverture, nouveau conseil possible" $(yes "[ \"\$(sql \"SELECT statut FROM observations WHERE id=$O_INS\")\" = conseillee ]")
sql "UPDATE conseils SET date_conseil = DATE_SUB(NOW(), INTERVAL 5 DAY) WHERE observation_id=$O_INS AND date_retour IS NULL"
C_NEW=$(sql "SELECT id FROM conseils WHERE observation_id=$O_INS AND date_retour IS NULL")
post f1 action=conseil_retour -F id=$C_NEW -F applique=1 -F efficacite=efficace >/dev/null
ok "Retour efficace -> observation RÉSOLUE" $(yes "[ \"\$(sql \"SELECT statut FROM observations WHERE id=$O_INS\")\" = resolue ]")
ok "Statistiques expert (200)" $(yes "[ \$(get sp action=expert_efficacite) = 200 ] && has 'Traitement · Tomate'")

echo "== Back Office"
ok "Liste de toutes les observations" $(yes "[ \$(get adm action=admin_observations) = 200 ] && has 'Fermier' && has 'Superviser'")
ok "Supervision d'une observation (200)" $(yes "[ \$(get adm action=admin_observation\&id=$O_INS) = 200 ] && has 'Supprimer (modération)'")
ok "Statistiques d'efficacité (200)" $(yes "[ \$(get adm action=admin_sante_stats) = 200 ] && has 'Classement des experts'")
ok "Agriculteur / expert exclus du back office (403)" $(yes "[ \$(get f1 action=admin_observations) = 403 ] && [ \$(get sp action=admin_sante_stats) = 403 ]")
post adm action=admin_conseil_delete -F id=$C_NEW >/dev/null
ok "Modération d'un conseil + statut recalculé" $(yes "[ \$(sql \"SELECT COUNT(*) FROM conseils WHERE id=$C_NEW\") = 0 ] && [ \"\$(sql \"SELECT statut FROM observations WHERE id=$O_INS\")\" = ouverte ]")
post adm action=admin_observation_delete -F id=$O_F2 >/dev/null
ok "Suppression d'une observation (conseils en cascade)" $(yes "[ \$(sql \"SELECT COUNT(*) FROM observations WHERE id=$O_F2\") = 0 ]")

sql "DELETE FROM observations WHERE user_id = $KID; DELETE FROM users WHERE username LIKE 'st_%'"
mysql -u root agrismart_ai < database/seed_demo_sante.sql
kill $SRV 2>/dev/null; rm -rf $J
echo; echo "Résultat : $PASS réussis, $FAIL échoués"
[ $FAIL -eq 0 ]
