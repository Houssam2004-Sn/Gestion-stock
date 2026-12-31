-- Installation neuve uniquement. Aucun article, aucune sortie, aucun compte initial.
CREATE DATABASE IF NOT EXISTS gestion_stock CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gestion_stock;
CREATE TABLE utilisateurs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom_utilisateur VARCHAR(50) NOT NULL UNIQUE,
  mot_de_passe_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','utilisateur') NOT NULL DEFAULT 'utilisateur',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE articles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  numero_article VARCHAR(50) NOT NULL,
  designation VARCHAR(255) NOT NULL,
  quantite INT NOT NULL DEFAULT 0,
  date_entree DATE NOT NULL,
  fournisseur VARCHAR(150) NULL,
  mode_acquisition VARCHAR(150) NOT NULL,
  observation TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CHECK (quantite >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE sorties (
  id INT AUTO_INCREMENT PRIMARY KEY,
  article_id INT NOT NULL,
  quantite INT NOT NULL,
  beneficiaire VARCHAR(150) NOT NULL,
  date_sortie DATE NOT NULL,
  observation TEXT NULL,
  utilisateur_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_sorties_article (article_id,id),
  INDEX idx_sorties_date (date_sortie),
  CHECK (quantite > 0),
  FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE journal (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  action ENUM('ajout','modification','suppression','sortie') NOT NULL,
  article_id INT NULL,
  sortie_id INT NULL,
  utilisateur_id INT NULL,
  acteur VARCHAR(50) NULL,
  details TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_journal_date (created_at,id),
  INDEX idx_journal_article (article_id),
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE tentatives_connexion (
  cle CHAR(64) CHARACTER SET ascii PRIMARY KEY,
  echecs SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  debut BIGINT UNSIGNED NOT NULL DEFAULT 0,
  bloque_jusqua BIGINT UNSIGNED NOT NULL DEFAULT 0,
  INDEX idx_tentatives_age (debut)
) ENGINE=InnoDB;