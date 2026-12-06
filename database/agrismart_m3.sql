SET NAMES utf8mb4;
USE agrismart_ai;

-- Supprime uniquement les tables de M3 (ordre : enfants avant parents)
DROP TABLE IF EXISTS recolte;
DROP TABLE IF EXISTS ressource;
DROP TABLE IF EXISTS activite;

CREATE TABLE activite (
  id_activite INT AUTO_INCREMENT PRIMARY KEY,
  type_activite VARCHAR(30) NOT NULL,
  description TEXT,
  date_prevue DATE NOT NULL,
  statut VARCHAR(20) NOT NULL DEFAULT 'Planifiée',
  id_parcelle_culture INT NOT NULL, -- référence : parcelle_cultures.id (module d'un autre membre)
  INDEX idx_activite_date (date_prevue),
  CONSTRAINT fk_activite_pc FOREIGN KEY (id_parcelle_culture) REFERENCES parcelle_cultures(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE ressource (
  id_ressource INT AUTO_INCREMENT PRIMARY KEY,
  id_activite INT NOT NULL,
  nom VARCHAR(100) NOT NULL,
  type_ressource VARCHAR(30) NOT NULL,
  quantite_necessaire DECIMAL(10,2) NOT NULL,
  unite VARCHAR(20) NOT NULL,
  id_produit INT NULL, -- référence vers le produit du module de Shahine (pas de FK avant intégration)
  CONSTRAINT fk_ressource_activite FOREIGN KEY (id_activite) REFERENCES activite(id_activite) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE recolte (
  id_recolte INT AUTO_INCREMENT PRIMARY KEY,
  id_parcelle_culture INT NOT NULL, -- référence : parcelle_cultures.id (module d'un autre membre)
  id_activite INT NULL,
  date_recolte DATE NOT NULL,
  quantite DECIMAL(10,2) NOT NULL,
  unite VARCHAR(20) NOT NULL,
  qualite VARCHAR(20) NOT NULL,
  INDEX idx_recolte_date (date_recolte),
  CONSTRAINT fk_recolte_pc FOREIGN KEY (id_parcelle_culture) REFERENCES parcelle_cultures(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_recolte_activite FOREIGN KEY (id_activite) REFERENCES activite(id_activite) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


INSERT INTO activite (type_activite, description, date_prevue, statut, id_parcelle_culture)
SELECT 'Irrigation','Arrosage avant 7 h', DATE_ADD(CURDATE(), INTERVAL 1 DAY),'Planifiée', id FROM parcelle_cultures ORDER BY id LIMIT 1 OFFSET 0;
INSERT INTO activite (type_activite, description, date_prevue, statut, id_parcelle_culture)
SELECT 'Fertilisation','Apport d''engrais azoté', DATE_ADD(CURDATE(), INTERVAL 4 DAY),'Planifiée', id FROM parcelle_cultures ORDER BY id LIMIT 1 OFFSET 0;
INSERT INTO activite (type_activite, description, date_prevue, statut, id_parcelle_culture)
SELECT 'Traitement','Traitement préventif', DATE_ADD(CURDATE(), INTERVAL 7 DAY),'Planifiée', id FROM parcelle_cultures ORDER BY id LIMIT 1 OFFSET 2;
INSERT INTO activite (type_activite, description, date_prevue, statut, id_parcelle_culture)
SELECT 'Entretien','Taille des branches', DATE_SUB(CURDATE(), INTERVAL 5 DAY),'Terminée', id FROM parcelle_cultures ORDER BY id LIMIT 1 OFFSET 1;
INSERT INTO activite (type_activite, description, date_prevue, statut, id_parcelle_culture)
SELECT 'Irrigation','Irrigation goutte à goutte', DATE_SUB(CURDATE(), INTERVAL 2 DAY),'Terminée', id FROM parcelle_cultures ORDER BY id LIMIT 1 OFFSET 3;

INSERT INTO ressource (id_activite, nom, type_ressource, quantite_necessaire, unite, id_produit)
SELECT id_activite,'Engrais NPK','Engrais',25,'kg',NULL FROM activite WHERE type_activite='Fertilisation' ORDER BY id_activite LIMIT 1;
INSERT INTO ressource (id_activite, nom, type_ressource, quantite_necessaire, unite, id_produit)
SELECT id_activite,'Fongicide cuivre','Produit agricole',3,'L',NULL FROM activite WHERE type_activite='Traitement' ORDER BY id_activite LIMIT 1;
INSERT INTO ressource (id_activite, nom, type_ressource, quantite_necessaire, unite, id_produit)
SELECT id_activite,'Eau d''irrigation','Produit agricole',500,'L',NULL FROM activite WHERE type_activite='Irrigation' ORDER BY id_activite LIMIT 1;

INSERT INTO recolte (id_parcelle_culture, id_activite, date_recolte, quantite, unite, qualite)
SELECT id, NULL, DATE_SUB(CURDATE(), INTERVAL 10 DAY),320,'kg','Bonne' FROM parcelle_cultures ORDER BY id LIMIT 1 OFFSET 0;
INSERT INTO recolte (id_parcelle_culture, id_activite, date_recolte, quantite, unite, qualite)
SELECT id, NULL, DATE_SUB(CURDATE(), INTERVAL 20 DAY),1.5,'tonne','Excellente' FROM parcelle_cultures ORDER BY id LIMIT 1 OFFSET 2;
INSERT INTO recolte (id_parcelle_culture, id_activite, date_recolte, quantite, unite, qualite)
SELECT id, NULL, DATE_SUB(CURDATE(), INTERVAL 30 DAY),800,'kg','Moyenne' FROM parcelle_cultures ORDER BY id LIMIT 1 OFFSET 1;
