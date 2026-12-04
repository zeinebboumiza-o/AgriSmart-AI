USE agrismart_ai;

SET @karim := (SELECT id FROM users WHERE username = 'karim');
SET @spec  := (SELECT id FROM users WHERE username = 'specialiste');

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

SET @o1 := (SELECT id FROM observations WHERE parcelle_culture_id = @pc_tomate AND date_observation = DATE_SUB(CURDATE(), INTERVAL 40 DAY));
SET @o2 := (SELECT id FROM observations WHERE parcelle_culture_id = @pc_tomate AND date_observation = DATE_SUB(CURDATE(), INTERVAL 30 DAY));
SET @o3 := (SELECT id FROM observations WHERE parcelle_culture_id = @pc_tomate AND date_observation = DATE_SUB(CURDATE(), INTERVAL 20 DAY));
SET @o4 := (SELECT id FROM observations WHERE parcelle_culture_id = @pc_oli    AND date_observation = DATE_SUB(CURDATE(), INTERVAL 15 DAY));
SET @o5 := (SELECT id FROM observations WHERE parcelle_culture_id = @pc_ble    AND date_observation = DATE_SUB(CURDATE(), INTERVAL 12 DAY));
SET @o6 := (SELECT id FROM observations WHERE parcelle_culture_id = @pc_tomate AND date_observation = DATE_SUB(CURDATE(), INTERVAL 2 DAY));

INSERT INTO conseils (contenu, date_conseil, type_conseil, observation_id, user_id, applique, efficacite, commentaire_retour, date_retour)
SELECT 'Retirer les feuilles touchées et appliquer un fongicide à base de cuivre, deux passages à 7 jours d''intervalle.',
       DATE_SUB(NOW(), INTERVAL 39 DAY), 'traitement', @o1, @spec, 1, 'efficace', 'Plus de nouvelles taches après le 2e passage.', DATE_SUB(NOW(), INTERVAL 30 DAY) FROM DUAL
WHERE @o1 IS NOT NULL AND @spec IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM conseils c WHERE c.observation_id = @o1 AND c.user_id = @spec AND c.type_conseil = 'traitement');
INSERT INTO conseils (contenu, date_conseil, type_conseil, observation_id, user_id, applique, efficacite, commentaire_retour, date_retour)
SELECT 'Aérer la serre chaque matin et traiter avec un produit anti-oïdium homologué.',
       DATE_SUB(NOW(), INTERVAL 29 DAY), 'traitement', @o2, @spec, 1, 'efficace', 'Le duvet a disparu en une semaine.', DATE_SUB(NOW(), INTERVAL 20 DAY) FROM DUAL
WHERE @o2 IS NOT NULL AND @spec IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM conseils c WHERE c.observation_id = @o2 AND c.user_id = @spec AND c.type_conseil = 'traitement');
INSERT INTO conseils (contenu, date_conseil, type_conseil, observation_id, user_id, applique, efficacite, commentaire_retour, date_retour)
SELECT 'Même traitement cuivre que le mois dernier, limité au rang 3, et arroser au pied sans mouiller le feuillage.',
       DATE_SUB(NOW(), INTERVAL 19 DAY), 'traitement', @o3, @spec, 1, 'efficace', NULL, DATE_SUB(NOW(), INTERVAL 12 DAY) FROM DUAL
WHERE @o3 IS NOT NULL AND @spec IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM conseils c WHERE c.observation_id = @o3 AND c.user_id = @spec AND c.type_conseil = 'traitement');
INSERT INTO conseils (contenu, date_conseil, type_conseil, observation_id, user_id, applique, efficacite, commentaire_retour, date_retour)
SELECT 'Probablement des pucerons. Surveiller deux fois par semaine ; poser des pièges jaunes avant tout traitement.',
       DATE_SUB(NOW(), INTERVAL 10 DAY), 'surveillance', @o4, @spec, NULL, NULL, NULL, NULL FROM DUAL
WHERE @o4 IS NOT NULL AND @spec IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM conseils c WHERE c.observation_id = @o4 AND c.user_id = @spec AND c.type_conseil = 'surveillance');
INSERT INTO conseils (contenu, date_conseil, type_conseil, observation_id, user_id, applique, efficacite, commentaire_retour, date_retour)
SELECT 'Carence azotée probable : apport d''engrais azoté fractionné (2 apports).',
       DATE_SUB(NOW(), INTERVAL 11 DAY), 'fertilisation', @o5, @spec, 1, 'inefficace', 'Appliqué, mais aucune amélioration après une semaine.', DATE_SUB(NOW(), INTERVAL 4 DAY) FROM DUAL
WHERE @o5 IS NOT NULL AND @spec IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM conseils c WHERE c.observation_id = @o5 AND c.user_id = @spec AND c.type_conseil = 'fertilisation');
INSERT INTO conseils (contenu, date_conseil, type_conseil, observation_id, user_id, applique, efficacite, commentaire_retour, date_retour)
SELECT 'Vérifier les goutteurs bouchés et augmenter la durée d''irrigation de 15 % aux heures chaudes.',
       DATE_SUB(NOW(), INTERVAL 1 DAY), 'irrigation', @o6, @spec, NULL, NULL, NULL, NULL FROM DUAL
WHERE @o6 IS NOT NULL AND @spec IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM conseils c WHERE c.observation_id = @o6 AND c.user_id = @spec AND c.type_conseil = 'irrigation');
