SET NAMES utf8mb4;
USE agrismart_ai;

UPDATE maladies SET symptomes = 'Pustules jaune-orangé alignées sur les feuilles de céréales (blé, orge), jaunissement des feuilles, retard de croissance.' WHERE nom = 'Rouille jaune';
UPDATE maladies SET symptomes = 'Feutrage blanc poudreux sur les feuilles, feuilles qui jaunissent et se déforment. Tomate, piment, pastèque, blé, orge.' WHERE nom = 'Oïdium';
UPDATE maladies SET symptomes = 'Taches huileuses jaunâtres sur les feuilles, duvet blanchâtre au revers, pourriture brune des fruits et tubercules. Tomate, pomme de terre.' WHERE nom = 'Mildiou';
UPDATE maladies SET symptomes = 'Taches circulaires sombres entourées d''un halo jaune sur la face supérieure des feuilles d''olivier, chute des feuilles.' WHERE nom LIKE 'Œil de paon%';

INSERT IGNORE INTO maladies (nom, type_cause, symptomes, description) VALUES
('Pucerons', 'ravageur', 'Petits insectes verts ou noirs en colonies sur les jeunes pousses, feuilles enroulées et déformées, miellat collant, retard de croissance. Tomate, piment, agrumes, pastèque, pomme de terre.', 'Ravageur très fréquent au printemps, peut aussi transmettre des virus.'),
('Mouche de l''olive', 'ravageur', 'Insectes (mouches) pondant dans les olives, fruits piqués qui pourrissent et chutent avant la récolte. Olivier.', 'Principal ravageur de l''olivier en Tunisie, surtout en fin d''été.'),
('Cochenilles', 'ravageur', 'Petits insectes fixés comme des carapaces sur les rameaux et les feuilles, dépôt noir (fumagine), jaunissement et chute des feuilles. Agrumes, olivier.', 'Ravageur des arbres fruitiers, favorisé par un feuillage dense.'),
('Mineuse de la tomate (Tuta absoluta)', 'ravageur', 'Galeries et taches blanchâtres dans les feuilles, petites chenilles et insectes visibles, fruits troués qui pourrissent. Tomate, pomme de terre.', 'Ravageur très destructeur sous serre et en plein champ.'),
('Acariens (araignée rouge)', 'ravageur', 'Minuscules insectes (acariens) au revers des feuilles, fines toiles, petites taches jaunes, feuilles qui se dessèchent et chutent. Tomate, piment, agrumes, pastèque.', 'Favorisés par la chaleur et le temps sec.'),
('Alternariose', 'champignon', 'Taches brunes à cercles concentriques sur les feuilles âgées, jaunissement autour des taches, chute des feuilles. Tomate, pomme de terre.', 'Maladie fongique favorisée par l''alternance de chaleur et d''humidité.'),
('Fusariose', 'champignon', 'Flétrissement d''un seul côté de la plante, jaunissement des feuilles basses, brunissement de la tige, retard de croissance. Tomate, pastèque, piment.', 'Champignon du sol qui bouche les vaisseaux de la plante.'),
('Verticilliose', 'champignon', 'Flétrissement et dessèchement brutal de rameaux, chute des feuilles, retard de croissance. Olivier, tomate.', 'Champignon du sol, fréquent dans les jeunes oliveraies irriguées.'),
('Pourriture grise (Botrytis)', 'champignon', 'Pourriture molle des fruits, fleurs et tiges, couverte d''un duvet gris (moisissure). Tomate, piment, pastèque.', 'Favorisée par une forte humidité et un manque d''aération.'),
('Septoriose', 'champignon', 'Taches brunes allongées avec de petits points noirs sur les feuilles, jaunissement puis dessèchement. Blé, orge.', 'Maladie fongique des céréales favorisée par la pluie.'),
('Gommose', 'champignon', 'Écoulement de gomme et pourriture au pied de l''arbre, jaunissement et chute des feuilles, retard de croissance. Agrumes.', 'Due à un champignon du sol (Phytophthora), favorisée par l''eau stagnante.'),
('Virus des feuilles jaunes en cuillère (TYLCV)', 'virus', 'Feuilles enroulées vers le haut et déformées, jaunissement des bords, fort retard de croissance, plants nains. Tomate.', 'Virus transmis par l''aleurode (mouche blanche).'),
('Mosaïque virale', 'virus', 'Feuilles marbrées en mosaïque jaune et vert, feuilles déformées, retard de croissance. Piment, pastèque, tomate.', 'Virus transmis par les pucerons ou les outils.'),
('Chlorose ferrique', 'carence', 'Jaunissement entre les nervures des jeunes feuilles, nervures restant vertes, retard de croissance. Agrumes, olivier.', 'Manque de fer assimilable, fréquent en sol calcaire.'),
('Pourriture apicale', 'carence', 'Tache noire puis pourriture sèche à l''extrémité des fruits. Tomate, piment, pastèque.', 'Manque de calcium dans le fruit, souvent dû à une irrigation irrégulière.'),
('Coup de soleil', 'stress_abiotique', 'Taches blanchâtres ou brûlées sur les fruits et les feuilles exposés, flétrissement en milieu de journée par forte chaleur. Piment, tomate, pastèque.', 'Dégât dû à une forte chaleur et à un rayonnement intense.'),
('Asphyxie racinaire (excès d''eau)', 'stress_abiotique', 'Jaunissement général, flétrissement malgré un sol humide, pourriture des racines, retard de croissance.', 'Trop d''eau ou mauvais drainage : les racines manquent d''oxygène.');

INSERT INTO traitements (maladie_id, libelle, type, description, precautions)
SELECT m.id, x.libelle, x.type, x.description, x.precautions
FROM (
  SELECT 'Oïdium' AS nom, 'Traitement au soufre' AS libelle, 'curatif' AS type, 'Appliquer un soufre homologué dès les premières taches blanches.' AS description, 'Ne pas traiter par forte chaleur ; respecter la notice.' AS precautions
  UNION ALL SELECT 'Rouille jaune', 'Variétés résistantes et fongicide homologué', 'curatif', 'Choisir des variétés résistantes ; traiter si les pustules progressent.', 'Respecter le délai avant récolte.'
  UNION ALL SELECT 'Pucerons', 'Savon noir et auxiliaires', 'biologique', 'Pulvériser du savon noir dilué, favoriser les coccinelles.', 'Traiter tôt le matin ou le soir.'
  UNION ALL SELECT 'Mouche de l''olive', 'Pièges et récolte précoce', 'preventif', 'Installer des pièges jaunes ou à phéromones, ramasser les olives tombées.', 'Surveiller les pièges chaque semaine.'
  UNION ALL SELECT 'Cochenilles', 'Huile blanche et taille d''aération', 'curatif', 'Tailler pour aérer et pulvériser une huile blanche homologuée.', 'Éviter le traitement en pleine floraison.'
  UNION ALL SELECT 'Mineuse de la tomate (Tuta absoluta)', 'Pièges à phéromones et filets', 'biologique', 'Pièges à phéromones, filets anti-insectes, élimination des feuilles minées.', 'Détruire les déchets de culture.'
  UNION ALL SELECT 'Acariens (araignée rouge)', 'Augmenter l''humidité et acaricide homologué', 'curatif', 'Brumiser le feuillage ; utiliser un acaricide si l''attaque est forte.', 'Alterner les produits pour éviter les résistances.'
  UNION ALL SELECT 'Alternariose', 'Supprimer les feuilles touchées', 'cultural', 'Retirer les feuilles tachées, espacer les plants, fongicide homologué si besoin.', 'Ne pas mouiller le feuillage lors de l''irrigation.'
  UNION ALL SELECT 'Fusariose', 'Rotation et variétés résistantes', 'preventif', 'Arracher les plants atteints, faire une rotation de 3 à 4 ans.', 'Désinfecter les outils.'
  UNION ALL SELECT 'Verticilliose', 'Taille des rameaux atteints', 'cultural', 'Couper et brûler les rameaux secs, éviter les cultures sensibles entre les arbres.', 'Désinfecter les outils de taille.'
  UNION ALL SELECT 'Pourriture grise (Botrytis)', 'Aérer et retirer les parties pourries', 'cultural', 'Aérer la serre, retirer fruits et feuilles pourris.', 'Éviter l''excès d''azote et d''humidité.'
  UNION ALL SELECT 'Septoriose', 'Fongicide homologué au stade sensible', 'curatif', 'Traiter si les taches atteignent les feuilles supérieures.', 'Respecter le délai avant récolte.'
  UNION ALL SELECT 'Gommose', 'Drainage et soin du collet', 'curatif', 'Dégager le collet, améliorer le drainage, traitement cuprique homologué.', 'Éviter que l''eau touche le tronc.'
  UNION ALL SELECT 'Virus des feuilles jaunes en cuillère (TYLCV)', 'Arracher les plants et lutter contre l''aleurode', 'preventif', 'Arracher les plants malades, poser des filets et pièges jaunes.', 'Aucun traitement ne guérit un plant virosé.'
  UNION ALL SELECT 'Mosaïque virale', 'Arracher les plants et lutter contre les pucerons', 'preventif', 'Arracher les plants malades, désinfecter les outils.', 'Aucun traitement ne guérit un plant virosé.'
  UNION ALL SELECT 'Chlorose ferrique', 'Apport de fer chélaté', 'curatif', 'Apporter un fer chélaté au sol ou en pulvérisation foliaire.', 'Faire une analyse de sol avant.'
  UNION ALL SELECT 'Pourriture apicale', 'Irrigation régulière et calcium', 'cultural', 'Arroser régulièrement, apport de calcium foliaire si besoin.', 'Éviter les gros écarts d''arrosage.'
  UNION ALL SELECT 'Coup de soleil', 'Ombrage et irrigation adaptée', 'preventif', 'Filet d''ombrage, garder le feuillage, irriguer tôt le matin.', 'Ne pas tailler fortement en été.'
  UNION ALL SELECT 'Asphyxie racinaire (excès d''eau)', 'Réduire l''irrigation et drainer', 'cultural', 'Espacer les irrigations, créer des rigoles de drainage.', 'Vérifier l''humidité du sol avant d''arroser.'
) x
JOIN maladies m ON m.nom = x.nom
WHERE NOT EXISTS (SELECT 1 FROM traitements t WHERE t.maladie_id = m.id AND t.libelle = x.libelle);
