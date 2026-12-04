USE agrismart_ai;

INSERT INTO exploitations (user_id, nom, gouvernorat, localite, superficie_ha, latitude, longitude, description)
SELECT u.id, 'Ferme El Amel', 'Sfax', 'Agareb', 12.50, 34.743200, 10.531000, 'Oliviers et cultures céréalières.'
FROM users u WHERE u.username = 'karim'
  AND NOT EXISTS (SELECT 1 FROM exploitations e WHERE e.user_id = u.id AND e.nom = 'Ferme El Amel');

INSERT INTO exploitations (user_id, nom, gouvernorat, localite, superficie_ha, description)
SELECT u.id, 'Serre Les Orangers', 'Nabeul', 'Menzel Bouzelfa', 2.30, 'Maraîchage sous serre (tomate, piment).'
FROM users u WHERE u.username = 'karim'
  AND NOT EXISTS (SELECT 1 FROM exploitations e WHERE e.user_id = u.id AND e.nom = 'Serre Les Orangers');

INSERT INTO specialiste_profils (user_id, specialite, annees_experience, zone_gouvernorat, bio, disponible)
SELECT u.id, 'Irrigation et eau', 8, 'Sfax', 'Ingénieur agronome, conseil en irrigation économe en eau.', 1
FROM users u WHERE u.username = 'specialiste'
  AND NOT EXISTS (SELECT 1 FROM specialiste_profils p WHERE p.user_id = u.id);
