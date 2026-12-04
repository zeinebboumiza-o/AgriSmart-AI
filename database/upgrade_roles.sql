USE agrismart_ai;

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

INSERT IGNORE INTO permissions (code,libelle,module) VALUES
('specialistes.view','Consulter l''annuaire des spécialistes','M1'),
('specialiste.profile.edit','Gérer son profil professionnel de spécialiste','M1');

INSERT IGNORE INTO role_permissions (role,permission_id) SELECT 'admin', id FROM permissions;
INSERT IGNORE INTO role_permissions (role,permission_id) SELECT 'agriculteur', id FROM permissions WHERE code = 'specialistes.view';
INSERT IGNORE INTO role_permissions (role,permission_id) SELECT 'specialiste', id FROM permissions WHERE code = 'specialiste.profile.edit';
