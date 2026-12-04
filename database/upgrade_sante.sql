USE agrismart_ai;

SET FOREIGN_KEY_CHECKS = 0;

SET @old := (SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'conseils' AND COLUMN_NAME = 'diagnostic_id');
SET @sql := IF(@old > 0, 'DROP TABLE conseils', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET FOREIGN_KEY_CHECKS = 1;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
