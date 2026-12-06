SET NAMES utf8mb4;
USE agrismart_ai;

CREATE TABLE IF NOT EXISTS intrants (
  id_intrant INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  nom_intrant VARCHAR(120) NOT NULL,
  categorie VARCHAR(40) NOT NULL,
  unite VARCHAR(20) NOT NULL,
  description TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_intrant_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY uq_intrant_user_nom (user_id, nom_intrant),
  INDEX idx_intrant_categorie (user_id, categorie)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS stocks (
  id_stock INT AUTO_INCREMENT PRIMARY KEY,
  quantite_disponible DECIMAL(12,2) NOT NULL DEFAULT 0,
  seuil_alerte DECIMAL(12,2) NOT NULL DEFAULT 0,
  date_mise_a_jour DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  id_intrant INT NOT NULL,
  id_exploitation INT NOT NULL,
  CONSTRAINT fk_stock_intrant FOREIGN KEY (id_intrant) REFERENCES intrants(id_intrant) ON DELETE CASCADE,
  CONSTRAINT fk_stock_exploitation FOREIGN KEY (id_exploitation) REFERENCES exploitations(id) ON DELETE CASCADE,
  CONSTRAINT chk_stock_quantite CHECK (quantite_disponible >= 0),
  CONSTRAINT chk_stock_seuil CHECK (seuil_alerte >= 0),
  UNIQUE KEY uq_stock_exploitation_intrant (id_exploitation, id_intrant),
  INDEX idx_stock_intrant (id_intrant),
  INDEX idx_stock_alerte (id_exploitation, quantite_disponible, seuil_alerte)
) ENGINE=InnoDB;

