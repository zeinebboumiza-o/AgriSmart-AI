USE agrismart_ai;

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
