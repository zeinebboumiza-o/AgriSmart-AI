SET NAMES utf8mb4;
USE agrismart_ai;

INSERT IGNORE INTO intrants (user_id, nom_intrant, categorie, unite, description)
SELECT u.id, v.nom, v.cat, v.unite, v.descr FROM users u JOIN (
  SELECT 'Engrais NPK 15-15-15' AS nom, 'engrais' AS cat, 'sac' AS unite, 'Engrais de fond, sac de 50 kg.' AS descr
  UNION ALL SELECT 'Urée 46 %', 'engrais', 'kg', 'Engrais azoté de couverture.'
  UNION ALL SELECT 'Semences de blé dur', 'semences', 'kg', 'Variété Karim, certifiée.'
  UNION ALL SELECT 'Fongicide cuivrique', 'phytosanitaires', 'litre', 'Traitement préventif (mildiou).'
  UNION ALL SELECT 'Gasoil agricole', 'carburant', 'litre', 'Tracteur et motopompe.'
  UNION ALL SELECT 'Fumier composté', 'amendements', 'tonne', NULL
) v WHERE u.username = 'karim';

INSERT IGNORE INTO stocks (quantite_disponible, seuil_alerte, id_intrant, id_exploitation)
SELECT s.q, s.seuil, i.id_intrant, e.id
FROM (
  SELECT 'Engrais NPK 15-15-15' AS intrant, 'Ferme El Amel' AS expl, 40.00 AS q, 10.00 AS seuil
  UNION ALL SELECT 'Urée 46 %',            'Ferme El Amel',      120.00, 100.00
  UNION ALL SELECT 'Semences de blé dur',  'Ferme El Amel',      0.00,   50.00
  UNION ALL SELECT 'Gasoil agricole',      'Ferme El Amel',      85.50,  100.00
  UNION ALL SELECT 'Fongicide cuivrique',  'Serre Les Orangers', 12.00,  5.00
  UNION ALL SELECT 'Fumier composté',      'Serre Les Orangers', 2.00,   2.00
) s
JOIN users u ON u.username = 'karim'
JOIN intrants i ON i.user_id = u.id AND i.nom_intrant = s.intrant
JOIN exploitations e ON e.user_id = u.id AND e.nom = s.expl;
