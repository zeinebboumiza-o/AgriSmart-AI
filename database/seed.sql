USE agrismart_ai;

INSERT INTO users (username,email,password,role,nom,prenom,gouvernorat) VALUES
('admin','admin@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','admin','Admin','AgriSmart','Tunis'),
('specialiste','specialiste@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','specialiste','Spécialiste','Agronome','Sfax'),
('karim','karim@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','Ben Salah','Karim','Sfax');

INSERT INTO permissions (code,libelle,module) VALUES
('profile.edit','Modifier son propre profil','M1'),
('users.manage','Créer, modifier, suspendre, supprimer les comptes','M1'),
('roles.manage','Gérer les rôles et les permissions','M1'),
('audit.view','Consulter l\'historique des actions','M1'),
('settings.manage','Gérer les paramètres (tarifs, seuils, hypothèses)','M1'),
('exploitations.manage_own','Gérer ses exploitations','M1'),
('agri_data.view_all','Consulter les données agricoles de tous les agriculteurs (lecture seule)','M1'),
('specialistes.view','Consulter l\'annuaire des spécialistes','M1'),
('specialiste.profile.edit','Gérer son profil professionnel de spécialiste','M1'),
('parcelles.manage_own','Gérer ses parcelles et y associer des cultures','M2'),
('cultures.catalog.manage','Gérer le catalogue des cultures et les seuils','M2'),
('irrigation.manage_own','Planifier et enregistrer ses irrigations','M2'),
('diagnostics.create','Envoyer une photo et créer un diagnostic','M3'),
('diagnostics.view_own','Consulter ses propres diagnostics','M3'),
('diagnostics.view_all','Consulter tous les diagnostics','M3'),
('diagnostics.validate','Valider ou corriger un diagnostic','M3'),
('conseils.add','Ajouter des conseils et recommandations','M3'),
('maladies.manage','Gérer la base des maladies et traitements','M3'),
('simulator.use','Utiliser le simulateur Et si… ?','M4'),
('finance.manage_own','Gérer ses récoltes et dépenses','M5'),
('reports.generate_own','Générer ses rapports de rentabilité','M5'),
('dashboard.admin','Accéder au tableau de bord administratif','M5');

INSERT INTO role_permissions (role,permission_id) SELECT 'admin', id FROM permissions;

INSERT INTO role_permissions (role,permission_id) SELECT 'agriculteur', id FROM permissions WHERE code IN
('profile.edit','exploitations.manage_own','specialistes.view','parcelles.manage_own','irrigation.manage_own','diagnostics.create','diagnostics.view_own','simulator.use','finance.manage_own','reports.generate_own');

INSERT INTO role_permissions (role,permission_id) SELECT 'specialiste', id FROM permissions WHERE code IN
('profile.edit','agri_data.view_all','specialiste.profile.edit','diagnostics.view_all','diagnostics.validate','conseils.add');

INSERT INTO parametres (cle,valeur,description) VALUES
('prix_eau_dt_m3','0.300','Tarif de l\'eau (DT/m3). Déduit de l\'exemple de la diapo 12 : 1200 m3 = 360 DT. Hypothèse de démonstration.'),
('seuil_faible_defaut','0.90','Ratio apport/besoin minimal pour un risque FAIBLE (hypothèse de démonstration)'),
('seuil_surveiller_defaut','0.70','Ratio apport/besoin minimal pour un risque A SURVEILLER ; en dessous : ELEVE (hypothèse de démonstration)'),
('diagnostic_mode','demo','Mode du moteur de diagnostic : demo | ia (nécessite config/ai.php + clé API)'),
('session_lifetime','1800','Expiration de session par inactivité, en secondes (workshop 5.5)');

INSERT INTO cultures (nom,categorie,cycle_jours,besoin_eau_m3_ha_saison,kc_moyen,besoin_engrais_dt_ha) VALUES
('Olivier','arboriculture',365,4500,0.65,250),
('Blé','cereale',180,3500,1.00,300),
('Tomate','maraichage',120,6000,1.10,900),
('Pomme de terre','maraichage',110,5000,1.05,800),
('Piment','maraichage',130,5500,1.00,700),
('Orge','cereale',170,3000,0.95,250),
('Agrumes','arboriculture',365,7500,0.75,600),
('Pastèque','maraichage',100,4500,1.00,500);

INSERT INTO stress_seuils (culture_id,stade,seuil_faible,seuil_surveiller) VALUES
(NULL,NULL,0.90,0.70);
INSERT INTO stress_seuils (culture_id,stade,seuil_faible,seuil_surveiller)
SELECT id,NULL,0.85,0.65 FROM cultures WHERE nom='Olivier';
INSERT INTO stress_seuils (culture_id,stade,seuil_faible,seuil_surveiller)
SELECT id,'floraison',0.95,0.80 FROM cultures WHERE nom='Tomate';
INSERT INTO stress_seuils (culture_id,stade,seuil_faible,seuil_surveiller)
SELECT id,NULL,0.90,0.75 FROM cultures WHERE nom='Tomate';
INSERT INTO stress_seuils (culture_id,stade,seuil_faible,seuil_surveiller)
SELECT id,NULL,0.90,0.70 FROM cultures WHERE nom='Blé';

INSERT INTO maladies (nom,type_cause,symptomes,description) VALUES
('Œil de paon (Spilocaea oleagina)','champignon','Taches circulaires sombres entourées d\'un halo jaune sur la face supérieure des feuilles d\'olivier.','Maladie fongique favorisée par l\'humidité. Peut provoquer une chute des feuilles.'),
('Carence nutritionnelle','carence','Jaunissement uniforme ou entre les nervures, croissance ralentie.','Manque d\'azote, de fer ou de magnésium selon les symptômes.'),
('Mildiou','champignon','Taches huileuses jaunâtres, duvet blanchâtre au revers des feuilles.','Fréquent sur tomate et pomme de terre en conditions humides.'),
('Oïdium','champignon','Feutrage blanc poudreux sur les feuilles.','Favorisé par temps chaud et sec le jour, humide la nuit.'),
('Stress hydrique','stress_abiotique','Flétrissement, bords de feuilles brunis, enroulement.','Manque d\'eau : à distinguer d\'une maladie avant tout traitement.'),
('Rouille jaune','champignon','Pustules jaune-orangé alignées sur les feuilles de céréales.','Maladie fongique fréquente sur blé.');

INSERT INTO traitements (maladie_id,libelle,type,description,precautions)
SELECT id,'Isoler la zone et observer l\'évolution','cultural','Isoler les arbres touchés, éviter l\'irrigation par aspersion, surveiller l\'extension sur 7 jours.','Ne pas traiter sans avis d\'un spécialiste.' FROM maladies WHERE nom LIKE 'Œil de paon%';
INSERT INTO traitements (maladie_id,libelle,type,description,precautions)
SELECT id,'Analyse de sol / foliaire','preventif','Faire analyser le sol ou les feuilles avant tout apport d\'engrais.','Un apport inadapté peut aggraver le déséquilibre.' FROM maladies WHERE nom='Carence nutritionnelle';
INSERT INTO traitements (maladie_id,libelle,type,description,precautions)
SELECT id,'Aérer et réduire l\'humidité du feuillage','cultural','Espacer les plants, irriguer au goutte-à-goutte, retirer les feuilles atteintes.','Respecter les délais avant récolte pour tout produit.' FROM maladies WHERE nom='Mildiou';
INSERT INTO traitements (maladie_id,libelle,type,description,precautions)
SELECT id,'Ajuster le calendrier d\'irrigation','cultural','Vérifier l\'humidité du sol et adapter les apports.','Confirmer qu\'il ne s\'agit pas d\'une maladie.' FROM maladies WHERE nom='Stress hydrique';
