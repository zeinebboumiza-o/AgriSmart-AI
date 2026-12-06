-- ============================================================================
--  MODULE FORMATIONS : DONNÉES DE DÉMONSTRATION (facultatif)  database/demo_data.sql
-- ============================================================================
--  À importer APRÈS database/install.sql (phpMyAdmin > Importer), dans la base agrismart_formation.
--  Ajoute :
--    - 27 comptes agriculteurs demo01 à demo29, sauf demo10 et demo20 (mot de passe : AgriSmart@2026 ; certains « suspendus » pour tester les filtres),
--    - les exploitations, parcelles, cultures en cours et observations de santé de « karim » (nécessaires aux recommandations personnalisées),
--    - 8 formations publiées + 1 brouillon (contenu pédagogique) et leurs cultures ciblées.
--  Ne crée AUCUNE inscription ni statistique fictive. Si vous le réimportez, les comptes déjà présents sont refusés (doublons) :
--  réimportez d'abord install.sql.
-- ============================================================================
SET NAMES utf8mb4;
USE agrismart_formation;

-- ---- comptes agriculteurs de démonstration
INSERT INTO users (username,email,password,role,statut,nom,prenom,telephone,gouvernorat,last_login_at,created_at) VALUES
('demo01','demo01@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Jebali','Rania','25 696 159','Gabès','2026-05-27 07:15:00','2026-01-21 10:00:00'),
('demo02','demo02@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Saidi','Fedi','23 192 664','Nabeul','2026-06-23 07:15:00','2026-01-02 10:00:00'),
('demo03','demo03@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Trabelsi','Walid','29 699 506','Jendouba','2026-07-28 07:15:00','2026-02-04 10:00:00'),
('demo04','demo04@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Gharbi','Amine','24 529 247','Tunis',NULL,'2026-02-18 10:00:00'),
('demo05','demo05@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Mansouri','Omar','29 684 754','Jendouba','2026-07-15 07:15:00','2026-05-10 10:00:00'),
('demo06','demo06@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Khelifi','Ines','29 310 608','Sfax','2026-05-28 07:15:00','2026-06-18 10:00:00'),
('demo07','demo07@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','suspendu','Saidi','Salah','25 406 354','Gabès','2026-06-28 08:15:00','2026-03-25 10:00:00'),
('demo08','demo08@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Jebali','Anis','24 637 606','Nabeul',NULL,'2026-05-03 10:00:00'),
('demo09','demo09@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Khelifi','Fedi','26 268 875','Médenine','2026-05-13 09:15:00','2026-05-10 10:00:00'),
('demo11','demo11@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Khelifi','Lina','27 170 960','Bizerte','2026-07-25 09:15:00','2026-03-23 10:00:00'),
('demo12','demo12@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Hamdi','Sarra','21 162 848','Médenine',NULL,'2026-06-23 10:00:00'),
('demo13','demo13@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Hamdi','Mariem','25 123 572','Jendouba','2026-06-22 09:15:00','2026-04-22 10:00:00'),
('demo14','demo14@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','suspendu','Jebali','Rania','22 856 353','Jendouba','2026-05-16 08:15:00','2026-04-04 10:00:00'),
('demo15','demo15@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Ayari','Walid','24 240 938','Médenine','2026-06-22 09:15:00','2026-02-03 10:00:00'),
('demo16','demo16@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Saidi','Walid','25 799 489','Kairouan',NULL,'2026-04-23 10:00:00'),
('demo17','demo17@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Jebali','Ines','27 951 703','Sfax','2026-05-17 07:15:00','2026-02-06 10:00:00'),
('demo18','demo18@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Hamdi','Youssef','29 679 426','Kairouan','2026-06-27 08:15:00','2026-02-01 10:00:00'),
('demo19','demo19@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Saidi','Youssef','28 501 507','Jendouba','2026-07-11 08:15:00','2026-06-21 10:00:00'),
('demo21','demo21@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','suspendu','Gharbi','Sarra','20 680 254','Médenine','2026-06-11 07:15:00','2026-01-06 10:00:00'),
('demo22','demo22@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Mansouri','Omar','26 252 749','Bizerte','2026-05-16 09:15:00','2026-01-20 10:00:00'),
('demo23','demo23@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Khelifi','Mehdi','27 591 595','Jendouba','2026-05-13 08:15:00','2026-04-12 10:00:00'),
('demo24','demo24@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Mansouri','Mehdi','25 858 371','Sousse',NULL,'2026-06-04 10:00:00'),
('demo25','demo25@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Jebali','Hela','28 127 876','Béja','2026-07-21 07:15:00','2026-02-01 10:00:00'),
('demo26','demo26@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Hamdi','Omar','25 890 328','Sfax','2026-07-21 07:15:00','2026-03-23 10:00:00'),
('demo27','demo27@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Saidi','Omar','26 857 922','Béja','2026-05-16 07:15:00','2026-06-11 10:00:00'),
('demo28','demo28@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','suspendu','Gharbi','Ines','20 128 909','Béja',NULL,'2026-03-16 10:00:00'),
('demo29','demo29@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','actif','Bouzid','Mehdi','25 473 182','Kairouan','2026-07-21 08:15:00','2026-06-07 10:00:00');

-- ---- exploitations, parcelles, cultures et observations de « karim »
SET @karim := (SELECT id FROM users WHERE username = 'karim');

INSERT INTO exploitations (user_id, nom, gouvernorat, localite, superficie_ha, latitude, longitude, description)
SELECT @karim, 'Ferme El Amel', 'Sfax', 'Agareb', 12.50, 34.743200, 10.531000, 'Oliviers et cultures céréalières.'
FROM DUAL WHERE @karim IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM exploitations e WHERE e.user_id = @karim AND e.nom = 'Ferme El Amel');
INSERT INTO exploitations (user_id, nom, gouvernorat, localite, superficie_ha, description)
SELECT @karim, 'Serre Les Orangers', 'Nabeul', 'Menzel Bouzelfa', 2.30, 'Maraîchage sous serre (tomate, piment).'
FROM DUAL WHERE @karim IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM exploitations e WHERE e.user_id = @karim AND e.nom = 'Serre Les Orangers');

SET @amel  := (SELECT id FROM exploitations WHERE user_id = @karim AND nom = 'Ferme El Amel' LIMIT 1);
SET @serre := (SELECT id FROM exploitations WHERE user_id = @karim AND nom = 'Serre Les Orangers' LIMIT 1);

INSERT INTO parcelles (exploitation_id, nom, surface_ha, type_sol, source_eau, methode_irrigation, statut)
SELECT @amel, 'Oliviers Nord', 8.00, 'limoneux', 'puits', 'goutte_a_goutte', 'active' FROM DUAL
WHERE @amel IS NOT NULL AND NOT EXISTS (SELECT 1 FROM parcelles WHERE exploitation_id = @amel AND nom = 'Oliviers Nord');
INSERT INTO parcelles (exploitation_id, nom, surface_ha, type_sol, source_eau, methode_irrigation, statut)
SELECT @amel, 'Blé Sud', 4.00, 'argileux', 'pluvial', 'aucune', 'active' FROM DUAL
WHERE @amel IS NOT NULL AND NOT EXISTS (SELECT 1 FROM parcelles WHERE exploitation_id = @amel AND nom = 'Blé Sud');
INSERT INTO parcelles (exploitation_id, nom, surface_ha, type_sol, source_eau, methode_irrigation, statut)
SELECT @serre, 'Serre 1', 1.20, 'sableux', 'forage', 'goutte_a_goutte', 'active' FROM DUAL
WHERE @serre IS NOT NULL AND NOT EXISTS (SELECT 1 FROM parcelles WHERE exploitation_id = @serre AND nom = 'Serre 1');

SET @p_oli   := (SELECT id FROM parcelles WHERE exploitation_id = @amel AND nom = 'Oliviers Nord' LIMIT 1);
SET @p_ble   := (SELECT id FROM parcelles WHERE exploitation_id = @amel AND nom = 'Blé Sud' LIMIT 1);
SET @p_serre := (SELECT id FROM parcelles WHERE exploitation_id = @serre AND nom = 'Serre 1' LIMIT 1);

INSERT INTO parcelle_cultures (parcelle_id, culture_id, surface_ha, date_semis, stade, statut)
SELECT @p_oli, c.id, 8.00, DATE_SUB(CURDATE(), INTERVAL 3000 DAY), 'maturation', 'en_cours' FROM cultures c
WHERE c.nom = 'Olivier' AND @p_oli IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM parcelle_cultures pc WHERE pc.parcelle_id = @p_oli AND pc.culture_id = c.id);
INSERT INTO parcelle_cultures (parcelle_id, culture_id, surface_ha, date_semis, stade, statut)
SELECT @p_ble, c.id, 4.00, DATE_SUB(CURDATE(), INTERVAL 50 DAY), 'croissance', 'en_cours' FROM cultures c
WHERE c.nom = 'Blé' AND @p_ble IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM parcelle_cultures pc WHERE pc.parcelle_id = @p_ble AND pc.culture_id = c.id);
INSERT INTO parcelle_cultures (parcelle_id, culture_id, surface_ha, date_semis, stade, statut)
SELECT @p_serre, c.id, 0.80, DATE_SUB(CURDATE(), INTERVAL 75 DAY), 'floraison', 'en_cours' FROM cultures c
WHERE c.nom = 'Tomate' AND @p_serre IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM parcelle_cultures pc WHERE pc.parcelle_id = @p_serre AND pc.culture_id = c.id);

INSERT INTO parcelle_cultures (parcelle_id, culture_id, surface_ha, date_semis, date_recolte_prevue, stade, statut)
SELECT @p_serre, c.id, 0.40, DATE_SUB(CURDATE(), INTERVAL 260 DAY), DATE_SUB(CURDATE(), INTERVAL 130 DAY), 'recolte', 'recoltee' FROM cultures c
WHERE c.nom = 'Piment' AND @p_serre IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM parcelle_cultures pc WHERE pc.parcelle_id = @p_serre AND pc.culture_id = c.id);

SET @pc_oli    := (SELECT pc.id FROM parcelle_cultures pc JOIN cultures c ON c.id = pc.culture_id WHERE pc.parcelle_id = @p_oli AND c.nom = 'Olivier' LIMIT 1);
SET @pc_ble    := (SELECT pc.id FROM parcelle_cultures pc JOIN cultures c ON c.id = pc.culture_id WHERE pc.parcelle_id = @p_ble AND c.nom = 'Blé' LIMIT 1);
SET @pc_tomate := (SELECT pc.id FROM parcelle_cultures pc JOIN cultures c ON c.id = pc.culture_id WHERE pc.parcelle_id = @p_serre AND c.nom = 'Tomate' LIMIT 1);

INSERT IGNORE INTO observations (date_observation, description, photo, symptomes, statut, parcelle_culture_id, user_id) VALUES
(DATE_SUB(CURDATE(), INTERVAL 40 DAY), 'Taches brunes sur les feuilles basses, quelques feuilles jaunissent.', NULL, 'taches_feuilles,jaunissement', 'resolue', @pc_tomate, @karim),
(DATE_SUB(CURDATE(), INTERVAL 30 DAY), 'Duvet blanc sous les feuilles après plusieurs jours humides dans la serre.', NULL, 'moisissure', 'resolue', @pc_tomate, @karim),
(DATE_SUB(CURDATE(), INTERVAL 20 DAY), 'Nouvelles taches sur les feuilles du rang 3, progression lente.', NULL, 'taches_feuilles', 'resolue', @pc_tomate, @karim),
(DATE_SUB(CURDATE(), INTERVAL 15 DAY), 'Petits insectes sur les jeunes pousses, certaines feuilles enroulées.', NULL, 'insectes,deformation', 'conseillee', @pc_oli, @karim),
(DATE_SUB(CURDATE(), INTERVAL 12 DAY), 'Feuilles jaunes et plants plus petits que d''habitude sur la moitié de la parcelle.', NULL, 'jaunissement,retard_croissance', 'ouverte', @pc_ble, @karim),
(DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Plants qui flétrissent en milieu de journée malgré l''irrigation.', NULL, 'fletrissement', 'conseillee', @pc_tomate, @karim),
(DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Chute de feuilles inhabituelle sur une dizaine d''arbres.', NULL, 'chute_feuilles', 'ouverte', @pc_oli, @karim);

-- ---- 8 formations publiées + 1 brouillon (sans inscription) (ex seed_demo_formations.sql)
-- Données de DÉMONSTRATION du module Formations (contenu pédagogique, aucune inscription, aucune statistique).
-- Les dates sont calculées à partir d'aujourd'hui pour que le catalogue soit toujours à jour.
-- Idempotent : ne s'insère que si le catalogue est vide. À supprimer / remplacer par les vraies formations.

INSERT INTO formations (titre, description_courte, description_detaillee, categorie, objectifs, programme, public_cible, niveau, date_debut, date_fin, duree_heures, lieu, gouvernorat, formateur, capacite_max, conditions, statut_publication, inscriptions_ouvertes, ouverture_inscriptions_le, annulation_limite_jours, exige_exploitation, sols_cibles, irrigations_cibles, created_by)
SELECT * FROM (
SELECT 'Irrigation intelligente : produire plus avec moins d''eau' AS titre,
 'Planifier ses arrosages selon la culture, le sol et la saison pour réduire sa consommation d''eau sans perdre de rendement.' AS dc,
 'Dans un pays où chaque mètre cube compte, cette formation pratique vous apprend à calculer les besoins en eau de vos cultures, à régler un goutte-à-goutte, à détecter les fuites et à décider du bon moment pour irriguer. Les exercices s''appuient sur des cas réels de parcelles tunisiennes.' AS dd,
 'irrigation' AS cat,
 'Calculer le besoin en eau d''une culture à partir de son stade\nRégler et entretenir un réseau goutte-à-goutte\nRéduire les pertes d''eau et le coût de l''irrigation\nLire les signes de stress hydrique sur la plante' AS obj,
 'Matin : bilan hydrique et besoins des cultures\nMatin : tarification de l''eau et calcul du coût par hectare\nAprès-midi : atelier de réglage d''un goutte-à-goutte sur parcelle\nAprès-midi : planifier sa saison d''irrigation' AS prog,
 'Agriculteurs irrigants, responsables d''exploitation' AS pub, 'debutant' AS niv,
 DATE_ADD(CONCAT(CURDATE(), ' 09:00:00'), INTERVAL 14 DAY) AS d1, DATE_ADD(CONCAT(CURDATE(), ' 16:30:00'), INTERVAL 14 DAY) AS d2,
 7 AS h, 'Centre de formation agricole' AS lieu, 'Sfax' AS gouv, 'Ingénieur agronome, spécialiste en irrigation' AS form, 30 AS cap,
 'Apporter une tenue adaptée au terrain. Déjeuner prévu sur place.' AS cond, 'publiee' AS pub2, 1 AS ouv, NULL AS ouv_le, 2 AS annul, 0 AS expl,
 'sableux,limoneux,argileux,calcaire' AS sols, 'goutte_a_goutte,aspersion,gravitaire' AS irr
UNION ALL SELECT 'Maladies des cultures : reconnaître, prévenir, agir à temps',
 'Identifier les maladies et ravageurs fréquents (mildiou, oïdium, œil de paon) et mettre en place une prévention efficace.',
 'Une maladie détectée tôt coûte dix fois moins cher qu''une maladie installée. Cette formation vous entraîne à observer vos plantes, à reconnaître les symptômes les plus fréquents en Tunisie et à choisir entre prévention, traitement cultural ou intervention d''un expert.',
 'maladies',
 'Reconnaître les principales maladies fongiques et les carences\nAdopter les bons gestes de prévention\nSavoir quand demander l''avis d''un spécialiste\nTenir un carnet d''observation de ses parcelles',
 'Matin : cycle des maladies et conditions favorables\nMatin : reconnaître les symptômes sur échantillons\nAprès-midi : stratégies de prévention et rotation\nAprès-midi : observer et documenter ses parcelles',
 'Maraîchers, arboriculteurs, céréaliers', 'intermediaire',
 DATE_ADD(CONCAT(CURDATE(), ' 09:00:00'), INTERVAL 21 DAY), DATE_ADD(CONCAT(CURDATE(), ' 17:00:00'), INTERVAL 22 DAY),
 14, 'Station agricole régionale', 'Nabeul', 'Phytopathologiste, partenaire CRDA', 25,
 'Les participants sont invités à apporter une photo ou un échantillon d''une plante malade.', 'publiee', 1, NULL, 3, 0, NULL, NULL
UNION ALL SELECT 'Sols vivants : améliorer la fertilité et la qualité de vos terres',
 'Comprendre son sol, lire une analyse et améliorer durablement sa fertilité organique.',
 'Le sol est le premier capital de l''exploitation. Vous apprendrez à interpréter une analyse de sol, à corriger l''acidité ou la salinité et à enrichir la matière organique avec du compost, des engrais verts et des rotations adaptées.',
 'sol',
 'Interpréter une analyse de sol\nAugmenter la matière organique\nLimiter l''érosion et la salinisation\nChoisir les bons amendements',
 'Matin : texture, structure, pH et salinité\nMatin : lire une analyse de sol\nAprès-midi : compostage et engrais verts\nAprès-midi : plan d''amélioration d''une parcelle',
 'Tous les agriculteurs', 'debutant',
 DATE_ADD(CONCAT(CURDATE(), ' 09:00:00'), INTERVAL 30 DAY), DATE_ADD(CONCAT(CURDATE(), ' 16:00:00'), INTERVAL 30 DAY),
 6, 'Ferme pédagogique', 'Kairouan', 'Pédologue, ingénieur principal', 30,
 NULL, 'publiee', 1, NULL, 2, 0, 'sableux,limoneux,argileux,calcaire', NULL
UNION ALL SELECT 'Oliveraie performante : taille, fertilisation et irrigation',
 'Optimiser la production et la qualité de l''huile grâce à une taille raisonnée, une fertilisation ciblée et une irrigation de complément.',
 'L''olivier est au cœur de l''agriculture tunisienne. Cette formation couvre la taille de formation et de production, le calendrier de fertilisation, l''irrigation de complément et la prévention des principaux problèmes sanitaires, avec démonstrations en verger.',
 'oliviers',
 'Pratiquer une taille adaptée à l''âge et à la variété\nÉtablir un plan de fertilisation annuel\nPlanifier une irrigation de complément\nAméliorer la qualité de la récolte',
 'Jour 1 : taille de formation et de production (démonstration)\nJour 1 : fertilisation et analyse foliaire\nJour 2 : irrigation de complément et gestion de l''eau\nJour 2 : sanitaire, récolte et qualité de l''huile',
 'Oléiculteurs', 'intermediaire',
 DATE_ADD(CONCAT(CURDATE(), ' 08:30:00'), INTERVAL 38 DAY), DATE_ADD(CONCAT(CURDATE(), ' 16:30:00'), INTERVAL 39 DAY),
 16, 'Verger de démonstration', 'Sidi Bouzid', 'Ingénieur oléicole', 24,
 'Prévoir des chaussures de marche. Les outils de taille sont fournis.', 'publiee', 1, NULL, 3, 1, 'limoneux,calcaire,argileux', 'goutte_a_goutte,aspersion,aucune'
UNION ALL SELECT 'Réussir tomates et légumes sous serre',
 'De la plantation à la récolte : conduite, fertigation, protection et commercialisation des cultures maraîchères.',
 'Pour les producteurs de tomate, piment et pomme de terre : choix des variétés, conduite en serre, fertigation, gestion du climat et protection sanitaire. Un module est consacré à la planification des récoltes pour mieux vendre.',
 'maraichage',
 'Planifier une campagne maraîchère rentable\nMaîtriser la fertigation en goutte-à-goutte\nPrévenir mildiou et ravageurs sous serre\nPlanifier ses récoltes selon le marché',
 'Matin : variétés, calendrier de culture\nMatin : fertigation et conduite de la plante\nAprès-midi : climat et protection de la serre\nAprès-midi : récolte, tri et vente',
 'Maraîchers et serristes', 'intermediaire',
 DATE_ADD(CONCAT(CURDATE(), ' 09:00:00'), INTERVAL 45 DAY), DATE_ADD(CONCAT(CURDATE(), ' 17:00:00'), INTERVAL 46 DAY),
 14, 'Station de recherche horticole', 'Nabeul', 'Ingénieur horticole', 20,
 NULL, 'publiee', 1, DATE_ADD(NOW(), INTERVAL 7 DAY), 3, 0, 'sableux,limoneux', 'goutte_a_goutte'
UNION ALL SELECT 'Le numérique au service de la ferme : capteurs, données et décisions',
 'Découvrir des outils numériques simples pour suivre ses parcelles, son eau et ses dépenses.',
 'Smartphone, capteurs d''humidité, cartes satellites, tableaux de suivi : vous découvrirez ce qui est réellement utile à une exploitation et comment utiliser les données pour décider, sans équipement coûteux.',
 'technologies',
 'Identifier les outils numériques utiles à son exploitation\nSuivre ses parcelles avec un smartphone\nLire un tableau de bord de suivi\nÉvaluer le coût et le bénéfice d''un équipement',
 'Matin : panorama des outils AgriTech\nMatin : prise en main d''un suivi de parcelle\nAprès-midi : capteurs et données météo\nAprès-midi : calculer le retour sur investissement',
 'Agriculteurs curieux du numérique, jeunes exploitants', 'debutant',
 DATE_ADD(CONCAT(CURDATE(), ' 14:00:00'), INTERVAL 52 DAY), DATE_ADD(CONCAT(CURDATE(), ' 18:00:00'), INTERVAL 52 DAY),
 4, 'Pépinière d''entreprises agricoles', 'Tunis', 'Ingénieur AgriTech', 40,
 'Apporter un smartphone.', 'publiee', 1, NULL, 1, 0, NULL, NULL
UNION ALL SELECT 'Fertilisation raisonnée des céréales : blé et orge',
 'Calculer ses apports d''engrais pour réduire les coûts et améliorer le rendement des céréales.',
 'Les engrais représentent une grande part des charges d''une exploitation céréalière. Apprenez à fractionner les apports d''azote, à adapter la dose au sol et au rendement visé et à éviter le gaspillage.',
 'fertilisation',
 'Calculer une dose d''engrais selon l''objectif de rendement\nFractionner les apports d''azote\nRéduire le coût de fertilisation\nLimiter l''impact environnemental',
 'Matin : besoins du blé et de l''orge\nMatin : lire les résultats d''analyse\nAprès-midi : calcul de dose, étude de cas\nAprès-midi : calendrier d''apports',
 'Céréaliers', 'avance',
 DATE_ADD(CONCAT(CURDATE(), ' 09:00:00'), INTERVAL 60 DAY), DATE_ADD(CONCAT(CURDATE(), ' 16:00:00'), INTERVAL 60 DAY),
 6, 'Centre technique des céréales', 'Béja', 'Ingénieur grandes cultures', 25,
 NULL, 'publiee', 1, NULL, 2, 0, 'limoneux,argileux', NULL
UNION ALL SELECT 'S''adapter au changement climatique : cultures et calendriers',
 'Anticiper sécheresses, canicules et pluies tardives et adapter variétés, dates de semis et pratiques.',
 'Les saisons changent. Cette formation présente les tendances climatiques observées en Tunisie et les adaptations concrètes : choix variétal, paillage, gestion de l''eau, assurance et alertes météo.',
 'climat',
 'Comprendre les tendances climatiques régionales\nAdapter ses dates de semis\nProtéger ses cultures des extrêmes\nUtiliser les alertes météo',
 'Matin : tendances et risques climatiques\nMatin : variétés et calendriers adaptés\nAprès-midi : paillage, ombrage, gestion de l''eau\nAprès-midi : plan d''adaptation d''exploitation',
 'Tous les agriculteurs', 'debutant',
 DATE_ADD(CONCAT(CURDATE(), ' 09:00:00'), INTERVAL 70 DAY), DATE_ADD(CONCAT(CURDATE(), ' 16:00:00'), INTERVAL 70 DAY),
 6, 'Maison de l''agriculteur', 'Gafsa', 'Climatologue agricole', 35,
 NULL, 'publiee', 1, NULL, 2, 0, NULL, NULL
UNION ALL SELECT 'Agriculture durable : rotation, biodiversité et rentabilité',
 'Brouillon : programme en cours de finalisation avant publication.',
 'Formation en préparation.', 'durable', 'À définir', 'À définir', 'Tous les agriculteurs', 'debutant',
 DATE_ADD(CONCAT(CURDATE(), ' 09:00:00'), INTERVAL 90 DAY), DATE_ADD(CONCAT(CURDATE(), ' 16:00:00'), INTERVAL 90 DAY),
 6, 'À confirmer', NULL, NULL, 30, NULL, 'brouillon', 1, NULL, 2, 0, NULL, NULL
) AS x
JOIN (SELECT id AS adm FROM users WHERE role = 'admin' ORDER BY id LIMIT 1) a
WHERE NOT EXISTS (SELECT 1 FROM formations);

-- Cultures ciblées (sert aux recommandations basées sur les parcelles de l'agriculteur)
INSERT IGNORE INTO formation_cultures (formation_id, culture_id)
SELECT f.id, c.id FROM formations f JOIN cultures c ON
     (f.titre LIKE 'Irrigation intelligente%'    AND c.nom IN ('Olivier','Tomate','Pomme de terre','Agrumes','Pastèque','Piment'))
  OR (f.titre LIKE 'Maladies des cultures%'       AND c.nom IN ('Olivier','Tomate','Pomme de terre','Blé','Piment'))
  OR (f.titre LIKE 'Oliveraie performante%'       AND c.nom IN ('Olivier'))
  OR (f.titre LIKE 'Réussir tomates%'             AND c.nom IN ('Tomate','Piment','Pomme de terre','Pastèque'))
  OR (f.titre LIKE 'Fertilisation raisonnée%'     AND c.nom IN ('Blé','Orge'));
