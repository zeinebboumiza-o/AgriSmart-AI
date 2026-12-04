CREATE DATABASE IF NOT EXISTS agrismart_ai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE agrismart_ai;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('agriculteur','specialiste','admin') NOT NULL DEFAULT 'agriculteur',
  statut ENUM('actif','suspendu') NOT NULL DEFAULT 'actif',
  nom VARCHAR(80) NULL,
  prenom VARCHAR(80) NULL,
  telephone VARCHAR(30) NULL,
  gouvernorat VARCHAR(60) NULL,
  langue ENUM('fr','ar') NOT NULL DEFAULT 'fr',
  last_login_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_users_role (role), INDEX idx_users_statut (statut)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS permissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(60) NOT NULL UNIQUE,
  libelle VARCHAR(150) NOT NULL,
  module VARCHAR(10) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS role_permissions (
  role ENUM('agriculteur','specialiste','admin') NOT NULL,
  permission_id INT NOT NULL,
  PRIMARY KEY (role, permission_id),
  FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS exploitations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  nom VARCHAR(120) NOT NULL,
  gouvernorat VARCHAR(60) NOT NULL,
  localite VARCHAR(120) NULL,
  superficie_ha DECIMAL(10,2) NOT NULL DEFAULT 0,
  latitude DECIMAL(9,6) NULL,
  longitude DECIMAL(9,6) NULL,
  description TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_expl_user (user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_pr_token (token_hash)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_log (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action VARCHAR(80) NOT NULL,
  cible VARCHAR(120) NULL,
  ip VARCHAR(45) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_audit_user (user_id), INDEX idx_audit_date (created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  type ENUM('irrigation','meteo','diagnostic','systeme','finance') NOT NULL DEFAULT 'systeme',
  titre VARCHAR(150) NOT NULL,
  message VARCHAR(500) NULL,
  lien VARCHAR(200) NULL,
  lu TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_notif_user (user_id, lu)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS specialiste_profils (
  user_id INT PRIMARY KEY,
  specialite VARCHAR(100) NOT NULL,
  annees_experience TINYINT UNSIGNED NOT NULL DEFAULT 0,
  zone_gouvernorat VARCHAR(60) NULL,
  bio VARCHAR(600) NULL,
  disponible TINYINT(1) NOT NULL DEFAULT 1,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_spec_zone (zone_gouvernorat)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS parametres (
  cle VARCHAR(60) PRIMARY KEY,
  valeur VARCHAR(255) NOT NULL,
  description VARCHAR(255) NULL,
  statut_valeur ENUM('hypothese_demo','valide') NOT NULL DEFAULT 'hypothese_demo'
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS parcelles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  exploitation_id INT NOT NULL,
  nom VARCHAR(120) NOT NULL,
  surface_ha DECIMAL(10,2) NOT NULL,
  type_sol ENUM('sableux','limoneux','argileux','calcaire','autre') NOT NULL DEFAULT 'limoneux',
  source_eau ENUM('puits','forage','reseau_sonede','barrage_cra','pluvial','autre') NOT NULL DEFAULT 'puits',
  methode_irrigation ENUM('goutte_a_goutte','aspersion','gravitaire','aucune') NOT NULL DEFAULT 'goutte_a_goutte',
  latitude DECIMAL(9,6) NULL,
  longitude DECIMAL(9,6) NULL,
  statut ENUM('active','en_jachere','archivee') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (exploitation_id) REFERENCES exploitations(id) ON DELETE CASCADE,
  INDEX idx_parc_expl (exploitation_id), INDEX idx_parc_statut (statut)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cultures (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(80) NOT NULL UNIQUE,
  categorie ENUM('arboriculture','cereale','maraichage','legumineuse','fourrage','autre') NOT NULL,
  cycle_jours INT NOT NULL DEFAULT 120,
  besoin_eau_m3_ha_saison DECIMAL(10,2) NOT NULL,
  kc_moyen DECIMAL(4,2) NULL,
  besoin_engrais_dt_ha DECIMAL(10,2) NOT NULL DEFAULT 0,
  actif TINYINT(1) NOT NULL DEFAULT 1,
  statut_valeur ENUM('hypothese_demo','valide') NOT NULL DEFAULT 'hypothese_demo'
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS parcelle_cultures (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parcelle_id INT NOT NULL,
  culture_id INT NOT NULL,
  surface_ha DECIMAL(10,2) NOT NULL,
  date_semis DATE NOT NULL,
  date_recolte_prevue DATE NULL,
  stade ENUM('installation','croissance','floraison','maturation','recolte') NOT NULL DEFAULT 'installation',
  statut ENUM('en_cours','recoltee','abandonnee') NOT NULL DEFAULT 'en_cours',
  FOREIGN KEY (parcelle_id) REFERENCES parcelles(id) ON DELETE CASCADE,
  FOREIGN KEY (culture_id) REFERENCES cultures(id) ON DELETE RESTRICT,
  INDEX idx_pc_parcelle (parcelle_id), INDEX idx_pc_culture (culture_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS irrigations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parcelle_id INT NOT NULL,
  parcelle_culture_id INT NULL,
  date_irrigation DATE NOT NULL,
  volume_m3 DECIMAL(10,2) NOT NULL,
  duree_min INT NULL,
  methode ENUM('goutte_a_goutte','aspersion','gravitaire','manuel') NOT NULL DEFAULT 'goutte_a_goutte',
  cout_dt DECIMAL(10,2) NOT NULL DEFAULT 0,
  type ENUM('realisee','planifiee') NOT NULL DEFAULT 'realisee',
  notes VARCHAR(255) NULL,
  FOREIGN KEY (parcelle_id) REFERENCES parcelles(id) ON DELETE CASCADE,
  FOREIGN KEY (parcelle_culture_id) REFERENCES parcelle_cultures(id) ON DELETE SET NULL,
  INDEX idx_irr_parcelle_date (parcelle_id, date_irrigation)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS stress_seuils (
  id INT AUTO_INCREMENT PRIMARY KEY,
  culture_id INT NULL,
  stade ENUM('installation','croissance','floraison','maturation','recolte') NULL,
  seuil_faible DECIMAL(4,2) NOT NULL,
  seuil_surveiller DECIMAL(4,2) NOT NULL,
  statut_valeur ENUM('hypothese_demo','valide') NOT NULL DEFAULT 'hypothese_demo',
  UNIQUE KEY uq_seuil (culture_id, stade),
  FOREIGN KEY (culture_id) REFERENCES cultures(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS alertes_meteo (
  id INT AUTO_INCREMENT PRIMARY KEY,
  exploitation_id INT NOT NULL,
  type ENUM('canicule','gel','vent','pluie','sechesse') NOT NULL,
  niveau ENUM('info','attention','danger') NOT NULL DEFAULT 'info',
  message VARCHAR(255) NOT NULL,
  date_alerte DATE NOT NULL,
  source ENUM('api','manuel') NOT NULL DEFAULT 'api',
  FOREIGN KEY (exploitation_id) REFERENCES exploitations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS maladies (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(120) NOT NULL UNIQUE,
  type_cause ENUM('champignon','bacterie','virus','ravageur','carence','stress_abiotique','autre') NOT NULL,
  symptomes TEXT NULL,
  description TEXT NULL,
  actif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS traitements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  maladie_id INT NOT NULL,
  libelle VARCHAR(150) NOT NULL,
  type ENUM('preventif','curatif','cultural','biologique') NOT NULL DEFAULT 'cultural',
  description TEXT NULL,
  precautions TEXT NULL,
  FOREIGN KEY (maladie_id) REFERENCES maladies(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS diagnostics (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  parcelle_id INT NULL,
  parcelle_culture_id INT NULL,
  image_path VARCHAR(255) NOT NULL,
  image_sha256 CHAR(64) NOT NULL,
  mode_analyse ENUM('ia','demo','manuel') NOT NULL,
  moteur VARCHAR(80) NULL,
  confiance DECIMAL(5,2) NULL,
  statut ENUM('en_attente_analyse','analyse','avis_demande','valide','corrige') NOT NULL DEFAULT 'en_attente_analyse',
  specialiste_id INT NULL,
  commentaire_agriculteur VARCHAR(500) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  validated_at DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (parcelle_id) REFERENCES parcelles(id) ON DELETE SET NULL,
  FOREIGN KEY (parcelle_culture_id) REFERENCES parcelle_cultures(id) ON DELETE SET NULL,
  FOREIGN KEY (specialiste_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_diag_user (user_id), INDEX idx_diag_statut (statut)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS diagnostic_maladies (
  diagnostic_id INT NOT NULL,
  maladie_id INT NOT NULL,
  probabilite DECIMAL(5,2) NOT NULL,
  retenue_par_specialiste TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (diagnostic_id, maladie_id),
  FOREIGN KEY (diagnostic_id) REFERENCES diagnostics(id) ON DELETE CASCADE,
  FOREIGN KEY (maladie_id) REFERENCES maladies(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS observations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  date_observation DATE NOT NULL,
  description TEXT NOT NULL,
  photo VARCHAR(255) NULL,
  symptomes VARCHAR(255) NOT NULL,
  statut ENUM('ouverte','conseillee','resolue') NOT NULL DEFAULT 'ouverte',
  parcelle_culture_id INT NOT NULL,
  user_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (parcelle_culture_id) REFERENCES parcelle_cultures(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY uq_obs_jour (parcelle_culture_id, date_observation),
  INDEX idx_obs_user (user_id), INDEX idx_obs_statut (statut)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS conseils (
  id INT AUTO_INCREMENT PRIMARY KEY,
  contenu TEXT NOT NULL,
  date_conseil DATETIME NOT NULL,
  type_conseil ENUM('traitement','prevention','irrigation','fertilisation','surveillance') NOT NULL,
  observation_id INT NOT NULL,
  user_id INT NOT NULL,
  applique TINYINT(1) NULL,
  efficacite ENUM('efficace','partiel','inefficace') NULL,
  commentaire_retour VARCHAR(500) NULL,
  date_retour DATETIME NULL,
  FOREIGN KEY (observation_id) REFERENCES observations(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_cons_obs (observation_id), INDEX idx_cons_user (user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS scenarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  parcelle_id INT NOT NULL,
  nom VARCHAR(120) NOT NULL,
  type ENUM('reference','irrigation','culture','engrais','calendrier') NOT NULL,
  culture_id INT NULL,
  surface_ha DECIMAL(10,2) NOT NULL,
  variation_irrigation_pct DECIMAL(6,2) NOT NULL DEFAULT 0,
  variation_prix_engrais_pct DECIMAL(6,2) NOT NULL DEFAULT 0,
  nb_irrigations_saison INT NULL,
  volume_par_irrigation_m3 DECIMAL(10,2) NULL,
  prix_eau_dt_m3 DECIMAL(6,3) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (parcelle_id) REFERENCES parcelles(id) ON DELETE CASCADE,
  FOREIGN KEY (culture_id) REFERENCES cultures(id) ON DELETE SET NULL,
  INDEX idx_scen_user (user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS resultats (
  id INT AUTO_INCREMENT PRIMARY KEY,
  scenario_id INT NOT NULL,
  besoin_eau_m3 DECIMAL(12,2) NOT NULL,
  eau_apportee_m3 DECIMAL(12,2) NOT NULL,
  cout_eau_dt DECIMAL(12,2) NOT NULL,
  cout_engrais_dt DECIMAL(12,2) NOT NULL,
  ratio_apport_besoin DECIMAL(6,3) NOT NULL,
  risque_stress ENUM('faible','a_surveiller','eleve') NOT NULL,
  seuils_utilises VARCHAR(120) NOT NULL,
  calcule_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (scenario_id) REFERENCES scenarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS recoltes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parcelle_culture_id INT NOT NULL,
  date_recolte DATE NOT NULL,
  quantite_kg DECIMAL(12,2) NOT NULL,
  prix_vente_dt_kg DECIMAL(8,3) NOT NULL DEFAULT 0,
  qualite ENUM('extra','premiere','deuxieme','refus') NOT NULL DEFAULT 'premiere',
  notes VARCHAR(255) NULL,
  FOREIGN KEY (parcelle_culture_id) REFERENCES parcelle_cultures(id) ON DELETE CASCADE,
  INDEX idx_rec_date (date_recolte)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS depenses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parcelle_culture_id INT NOT NULL,
  date_depense DATE NOT NULL,
  categorie ENUM('eau','engrais','semences','main_oeuvre','traitement','carburant_energie','materiel','autre') NOT NULL,
  montant_dt DECIMAL(12,2) NOT NULL,
  description VARCHAR(255) NULL,
  FOREIGN KEY (parcelle_culture_id) REFERENCES parcelle_cultures(id) ON DELETE CASCADE,
  INDEX idx_dep_date (date_depense), INDEX idx_dep_cat (categorie)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rapports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  exploitation_id INT NOT NULL,
  periode_debut DATE NOT NULL,
  periode_fin DATE NOT NULL,
  total_recoltes_dt DECIMAL(14,2) NOT NULL,
  total_depenses_dt DECIMAL(14,2) NOT NULL,
  benefice_dt DECIMAL(14,2) NOT NULL,
  eau_m3 DECIMAL(14,2) NOT NULL DEFAULT 0,
  rendement_kg_ha DECIMAL(12,2) NULL,
  productivite_eau_kg_m3 DECIMAL(10,3) NULL,
  genere_par INT NULL,
  genere_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (exploitation_id) REFERENCES exploitations(id) ON DELETE CASCADE,
  FOREIGN KEY (genere_par) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS consultations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  agriculteur_id INT NOT NULL,
  specialiste_id INT NULL,
  exploitation_id INT NULL,
  categorie ENUM('irrigation','maladie','sol','culture','autre') NOT NULL DEFAULT 'autre',
  priorite ENUM('normale','urgente') NOT NULL DEFAULT 'normale',
  sujet VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  statut ENUM('en_attente','en_cours','repondue','cloturee') NOT NULL DEFAULT 'en_attente',
  reponse TEXT NULL,
  recommandations TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  repondue_le DATETIME NULL,
  FOREIGN KEY (agriculteur_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (specialiste_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (exploitation_id) REFERENCES exploitations(id) ON DELETE SET NULL,
  INDEX idx_cons_agri (agriculteur_id), INDEX idx_cons_spec (specialiste_id, statut), INDEX idx_cons_statut (statut)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;
