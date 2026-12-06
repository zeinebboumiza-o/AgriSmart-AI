-- ============================================================================
--  MODULE FORMATIONS AGRICOLES (AgriSmart AI) : INSTALLATION DE LA BASE  (database/install.sql)
-- ============================================================================
--  Crée une base INDÉPENDANTE « agrismart_formation » (elle ne touche jamais à la base du
--  projet principal « agrismart_ai » ni à une autre base : mysql, phpmyadmin, etc.).
--
--  /!\ Ce script RÉINITIALISE les 14 tables ci-dessous dans « agrismart_formation »
--      (DROP TABLE IF EXISTS) : leurs données sont perdues si vous le réimportez.
--
--  Utilisation : phpMyAdmin > onglet « Importer » > choisir ce fichier > Exécuter.
--  Données de démonstration facultatives : database/demo_data.sql (à importer APRÈS).
--
--  Contenu
--    A. Tables du module :  formations, formation_cultures, inscriptions_formations, notifications_formations
--    B. Tables « de support » : copie fidèle (mêmes noms, mêmes colonnes) des tables du projet principal dont le module dépend :
--       users, permissions, role_permissions (authentification + droits), exploitations, parcelles, cultures, parcelle_cultures,
--       observations (profil agricole : formulaire d'inscription, recommandations), notifications (alertes dans l'application),
--       audit_log (journal des actions). Ces tables sont GÉRÉES par le projet principal ; dans le module seul le strict nécessaire est utilisé.
--    C. Données initiales : 2 comptes, les 2 permissions du module, le catalogue de 8 cultures.
--
--  Comptes créés (mot de passe : AgriSmart@2026) :
--      admin@agrismart.local (profil Administrateur)  |  karim@agrismart.local (profil Agriculteur)
--  Compatible MySQL 5.7+ / MariaDB 10.3+ (versions fournies avec XAMPP).
-- ============================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS agrismart_formation CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE agrismart_formation;

-- ---------------------------------------------------------------------------
-- 0. Réinitialisation des tables du module uniquement (dans agrismart_formation)
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS observations;
DROP TABLE IF EXISTS parcelle_cultures;
DROP TABLE IF EXISTS cultures;
DROP TABLE IF EXISTS parcelles;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS audit_log;
DROP TABLE IF EXISTS exploitations;
DROP TABLE IF EXISTS role_permissions;
DROP TABLE IF EXISTS permissions;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS notifications_formations;
DROP TABLE IF EXISTS inscriptions_formations;
DROP TABLE IF EXISTS formation_cultures;
DROP TABLE IF EXISTS formations;

-- ---------------------------------------------------------------------------
-- B. Tables de support : définitions identiques à celles d'AgriSmart AI (database/install.sql du projet principal)
-- ---------------------------------------------------------------------------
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

-- ---------------------------------------------------------------------------
-- A. Module « Formations agricoles » : formations, cultures ciblées, inscriptions,
--    historique des notifications SMS / e-mail (définitions identiques au projet principal)
--    Suppression : on n'efface physiquement une formation que si elle n'a jamais reçu d'inscription,
--    sinon elle est ARCHIVÉE (archived_at) ; la clé étrangère vers formations est en RESTRICT.
--    Inscriptions : aucune donnée personnelle dupliquée (nom, e-mail, téléphone, gouvernorat lus dans `users`) ;
--    UNIQUE (formation_id, user_id) : pas de doublon, après annulation la même ligne est réactivée (cycle + 1).
--    Notifications : dedup_key UNIQUE = une notification (inscription + cycle + événement + canal) au plus.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS formations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(150) NOT NULL,
  description_courte VARCHAR(255) NOT NULL,
  description_detaillee TEXT NULL,
  categorie VARCHAR(30) NOT NULL,
  objectifs TEXT NULL,
  programme TEXT NULL,
  public_cible VARCHAR(255) NULL,
  niveau ENUM('debutant','intermediaire','avance') NOT NULL DEFAULT 'debutant',
  date_debut DATETIME NOT NULL,
  date_fin DATETIME NOT NULL,
  duree_heures SMALLINT UNSIGNED NOT NULL DEFAULT 7,
  lieu VARCHAR(160) NOT NULL,
  gouvernorat VARCHAR(60) NULL,
  formateur VARCHAR(120) NULL,
  capacite_max SMALLINT UNSIGNED NOT NULL DEFAULT 20,
  image VARCHAR(80) NULL,
  conditions TEXT NULL,
  statut_publication ENUM('brouillon','publiee') NOT NULL DEFAULT 'brouillon',
  inscriptions_ouvertes TINYINT(1) NOT NULL DEFAULT 1,
  ouverture_inscriptions_le DATETIME NULL,
  annulation_limite_jours TINYINT UNSIGNED NOT NULL DEFAULT 2,
  exige_exploitation TINYINT(1) NOT NULL DEFAULT 0,
  sols_cibles SET('sableux','limoneux','argileux','calcaire') NULL,
  irrigations_cibles SET('goutte_a_goutte','aspersion','gravitaire','aucune') NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  archived_at DATETIME NULL,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_form_pub (statut_publication, archived_at, date_debut),
  INDEX idx_form_cat (categorie),
  INDEX idx_form_niveau (niveau)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS formation_cultures (
  formation_id INT NOT NULL,
  culture_id INT NOT NULL,
  PRIMARY KEY (formation_id, culture_id),
  FOREIGN KEY (formation_id) REFERENCES formations(id) ON DELETE CASCADE,
  FOREIGN KEY (culture_id) REFERENCES cultures(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inscriptions_formations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  formation_id INT NOT NULL,
  user_id INT NOT NULL,
  exploitation_id INT NULL,
  parcelle_id INT NULL,
  motivation VARCHAR(600) NULL,
  statut ENUM('en_attente','confirmee','refusee','annulee') NOT NULL DEFAULT 'en_attente',
  cycle TINYINT UNSIGNED NOT NULL DEFAULT 1,
  motif_refus VARCHAR(255) NULL,
  traite_par INT NULL,
  traite_le DATETIME NULL,
  annule_le DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_inscription (formation_id, user_id),
  FOREIGN KEY (formation_id) REFERENCES formations(id) ON DELETE RESTRICT,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (exploitation_id) REFERENCES exploitations(id) ON DELETE SET NULL,
  FOREIGN KEY (parcelle_id) REFERENCES parcelles(id) ON DELETE SET NULL,
  FOREIGN KEY (traite_par) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_insc_statut (formation_id, statut),
  INDEX idx_insc_user (user_id),
  INDEX idx_insc_date (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications_formations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  inscription_id INT NOT NULL,
  user_id INT NOT NULL,
  canal ENUM('email','sms') NOT NULL,
  evenement ENUM('demande_recue','confirmation','refus','annulation') NOT NULL,
  modele VARCHAR(60) NOT NULL,
  sujet VARCHAR(200) NULL,
  contenu TEXT NULL,
  statut ENUM('en_attente','envoye','echoue') NOT NULL DEFAULT 'en_attente',
  tentatives TINYINT UNSIGNED NOT NULL DEFAULT 0,
  fournisseur_id VARCHAR(120) NULL,
  erreur VARCHAR(500) NULL,
  dedup_key VARCHAR(80) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  derniere_tentative_le DATETIME NULL,
  envoye_le DATETIME NULL,
  UNIQUE KEY uq_notif_dedup (dedup_key),
  FOREIGN KEY (inscription_id) REFERENCES inscriptions_formations(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_nf_statut (statut, canal),
  INDEX idx_nf_date (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------------
-- C. Données initiales indispensables
-- ---------------------------------------------------------------------------
INSERT INTO users (username,email,password,role,nom,prenom,gouvernorat) VALUES
('admin','admin@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','admin','Admin','AgriSmart','Tunis'),
('karim','karim@agrismart.local','$2y$10$5zgHjpb61J5a5.v6bcVw9.MykhALK7L6HmkXayMKccYIrvW2TItLa','agriculteur','Ben Salah','Karim','Sfax');

-- Permissions du module (RBAC) : admin = gestion complète ; agriculteur = catalogue + ses inscriptions.
INSERT INTO permissions (code,libelle,module) VALUES
('formations.browse','Consulter les formations et gérer ses inscriptions','M6'),
('formations.manage','Gérer les formations, les inscriptions et les notifications','M6');

INSERT INTO role_permissions (role,permission_id) SELECT 'admin', id FROM permissions WHERE code IN ('formations.browse','formations.manage');
INSERT INTO role_permissions (role,permission_id) SELECT 'agriculteur', id FROM permissions WHERE code = 'formations.browse';

-- Catalogue de cultures (sert au ciblage des formations et aux recommandations)
INSERT INTO cultures (nom,categorie,cycle_jours,besoin_eau_m3_ha_saison,kc_moyen,besoin_engrais_dt_ha) VALUES
('Olivier','arboriculture',365,4500,0.65,250),
('Blé','cereale',180,3500,1.00,300),
('Tomate','maraichage',120,6000,1.10,900),
('Pomme de terre','maraichage',110,5000,1.05,800),
('Piment','maraichage',130,5500,1.00,700),
('Orge','cereale',170,3000,0.95,250),
('Agrumes','arboriculture',365,7500,0.75,600),
('Pastèque','maraichage',100,4500,1.00,500);
