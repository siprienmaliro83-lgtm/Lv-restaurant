-- =============================================================
-- LV-RESTAURANT -- Base de donnÃ©es MySQL
-- Projet TP e-commerce -- Butembo, RDC
-- Ã€ importer via phpMyAdmin ou :
--   mysql -u root --default-character-set=utf8mb4 < database/lv_restaurant.sql
-- =============================================================

-- (InfinityFree) Base déjà créée par l'hébergeur : ne pas exécuter CREATE DATABASE.
-- (InfinityFree) Sélectionnez votre base dans phpMyAdmin avant l'import (ex. if0_XXXX_lv_restaurant).
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS details_commande;
DROP TABLE IF EXISTS commandes;
DROP TABLE IF EXISTS messages_contact;
DROP TABLE IF EXISTS repas;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS utilisateurs;

SET FOREIGN_KEY_CHECKS = 1;

-- -------------------------------------------------------------
-- Utilisateurs (clients + administrateurs)
-- Mots de passe hashÃ©s avec password_hash() :
-- admin123  -> $2y$10$M3sGNDx5kMM9n/wX43A0JeZVe8GKzEmAsx9T.aFXCZan/wBhLiFHK
-- client123 -> $2y$10$Ie/BfkYCSUNhVBLXR12rveZUlPHwDReCdfhXqYHhXRbAcxLpCFPIO
-- -------------------------------------------------------------
CREATE TABLE utilisateurs (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom              VARCHAR(120) NOT NULL,
    telephone        VARCHAR(30) NOT NULL UNIQUE,
    adresse          VARCHAR(255) NOT NULL DEFAULT '',
    email            VARCHAR(150) NULL UNIQUE,
    mot_de_passe     VARCHAR(255) NOT NULL,
    role             ENUM('client', 'admin') NOT NULL DEFAULT 'client',
    actif            TINYINT(1) NOT NULL DEFAULT 1,
    date_inscription DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- CatÃ©gories
-- -------------------------------------------------------------
CREATE TABLE categories (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom         VARCHAR(80) NOT NULL UNIQUE,
    slug        VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Repas
-- -------------------------------------------------------------
CREATE TABLE repas (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    categorie_id INT UNSIGNED NOT NULL,
    nom          VARCHAR(120) NOT NULL,
    description  TEXT NOT NULL,
    prix         DECIMAL(10,2) NOT NULL,
    image        VARCHAR(255) NOT NULL DEFAULT 'default.svg',
    disponible   TINYINT(1) NOT NULL DEFAULT 1,
    populaire    TINYINT(1) NOT NULL DEFAULT 0,
    date_ajout   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_repas_categorie FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_repas_dispo (disponible),
    INDEX idx_repas_populaire (populaire)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Commandes
-- -------------------------------------------------------------
CREATE TABLE commandes (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    numero         VARCHAR(30) NOT NULL UNIQUE,
    utilisateur_id INT UNSIGNED NOT NULL,
    nom_client     VARCHAR(120) NOT NULL,
    telephone      VARCHAR(30) NOT NULL,
    adresse        VARCHAR(255) NOT NULL DEFAULT '',
    mode_livraison ENUM('livraison', 'retrait') NOT NULL DEFAULT 'livraison',
    remarque       TEXT NULL,
    total          DECIMAL(10,2) NOT NULL,
    statut         ENUM('en attente', 'confirmÃ©e', 'en prÃ©paration', 'prÃªte', 'livrÃ©e', 'annulÃ©e') NOT NULL DEFAULT 'en attente',
    date_commande  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_commandes_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_commandes_statut (statut),
    INDEX idx_commandes_date (date_commande)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- DÃ©tails des commandes (prix figÃ© au moment de la commande)
-- -------------------------------------------------------------
CREATE TABLE details_commande (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    commande_id   INT UNSIGNED NOT NULL,
    repas_id      INT UNSIGNED NULL,
    nom_repas     VARCHAR(120) NOT NULL,
    prix_unitaire DECIMAL(10,2) NOT NULL,
    quantite      INT UNSIGNED NOT NULL,
    CONSTRAINT fk_details_commande FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_details_repas FOREIGN KEY (repas_id) REFERENCES repas(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_details_commande (commande_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Messages du formulaire de contact
-- -------------------------------------------------------------
CREATE TABLE messages_contact (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom          VARCHAR(120) NOT NULL,
    telephone    VARCHAR(30) NOT NULL,
    email        VARCHAR(150) NULL,
    message      TEXT NOT NULL,
    lu           TINYINT(1) NOT NULL DEFAULT 0,
    date_message DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_messages_lu (lu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- DONNÃ‰ES DE DÃ‰MONSTRATION
-- =============================================================

INSERT INTO utilisateurs (nom, telephone, adresse, email, mot_de_passe, role, actif) VALUES
('Administration LV', '+243970000001', 'Butembo, RDC', 'admin@lvrestaurant.cd', '$2y$10$M3sGNDx5kMM9n/wX43A0JeZVe8GKzEmAsx9T.aFXCZan/wBhLiFHK', 'admin', 1),
('Client Test', '+243970000002', 'Avenue du Commercial, Butembo', 'client@lvrestaurant.cd', '$2y$10$Ie/BfkYCSUNhVBLXR12rveZUlPHwDReCdfhXqYHhXRbAcxLpCFPIO', 'client', 1),
('Muhindo Serge', '+243970000003', 'Quartier Matsoni, Butembo', 'serge@example.cd', '$2y$10$Ie/BfkYCSUNhVBLXR12rveZUlPHwDReCdfhXqYHhXRbAcxLpCFPIO', 'client', 1);

INSERT INTO categories (nom, slug, description) VALUES
('Plats principaux', 'plats-principaux', 'Nos plats complets pour un repas gÃ©nÃ©reux.'),
('Poulet', 'poulet', 'Toutes nos spÃ©cialitÃ©s Ã  base de poulet.'),
('Poissons', 'poissons', 'Poissons frais grillÃ©s et prÃ©parÃ©s maison.'),
('Accompagnements', 'accompagnements', 'Pour complÃ©ter votre assiette.'),
('Snacks', 'snacks', 'Petites bouchÃ©es Ã  toute heure.'),
('Boissons', 'boissons', 'Boissons fraÃ®ches et naturelles.'),
('Desserts', 'desserts', 'Une touche de douceur pour finir.');

INSERT INTO repas (categorie_id, nom, description, prix, image, disponible, populaire) VALUES
(1, 'Riz et viande', 'Riz parfumÃ©, viande braisÃ©e et sa sauce maison, servi avec son accompagnement.', 8500.00, 'riz-viande.svg', 1, 1),
(1, 'Riz et haricots', 'Le classique riz et haricots prÃ©parÃ© avec des Ã©pices douces et de lâ€™huile de palme.', 6500.00, 'riz-haricots.svg', 1, 1),
(1, 'Poulet-frites', 'Poulet dorÃ© et croustillant accompagnÃ© de frites maison et dâ€™une salade fraÃ®che.', 9000.00, 'poulet-frites.svg', 1, 1),
(2, 'Poulet grillÃ©', 'Poulet marinÃ© puis grillÃ© au feu de bois, avec riz ou frites au choix.', 9500.00, 'poulet-grille.svg', 1, 1),
(2, 'Poulet Ã  la crÃ¨me', 'Poulet tendre dans une sauce crÃ©meuse aux champignons et aux herbes fraÃ®ches.', 10000.00, 'poulet-creme.svg', 1, 0),
(3, 'Poisson grillÃ©', 'Poisson frais du lac, grillÃ© et accompagnÃ© de banane plantain ou de riz.', 12000.00, 'poisson-grille.svg', 1, 1),
(3, 'Poisson frit', 'Poisson panÃ© et frit, servi avec une sauce piquante maison et du riz.', 11000.00, 'poisson-frit.svg', 1, 0),
(4, 'Banane plantain', 'Bananes plantains mÃ»res et frites, lâ€™accompagnement incontournable.', 3500.00, 'banane-plantain.svg', 1, 1),
(4, 'Frites maison', 'Frites de pommes de terre fraÃ®ches, salÃ©es et servies bien chaudes.', 3000.00, 'frites.svg', 1, 0),
(4, 'Salade fraÃ®che', 'Salade de lÃ©gumes croquants, tomates, concombres et vinaigrette maison.', 4000.00, 'salade.svg', 1, 0),
(5, 'Sambusa', 'Petits triangles frits garnis de viande et dâ€™Ã©pices, servis Ã  quatre.', 2500.00, 'sambusa.svg', 1, 1),
(5, 'Pizza', 'Pizza maison au fromage, tomate et viande, cuite au four Ã  bois.', 12000.00, 'pizza.svg', 1, 1),
(5, 'Hamburger', 'Hamburger garni de viande, fromage, salade et sauce spÃ©ciale LV.', 8000.00, 'hamburger.svg', 1, 1),
(6, 'Jus naturel', 'Jus de fruits frais pressÃ©s du jour (orange, ananas ou mangue).', 2500.00, 'jus-naturel.svg', 1, 0),
(6, 'Eau minÃ©rale', 'Bouteille dâ€™eau minÃ©rale fraÃ®che de 50 cl.', 1500.00, 'eau-minerale.svg', 1, 0),
(7, 'GÃ¢teau au chocolat', 'GÃ¢teau moelleux au chocolat, fait maison et servi avec une sauce.', 4500.00, 'gateau.svg', 1, 0),
(7, 'Glace vanille', 'Boule de glace Ã  la vanille, parfaite pour terminer le repas.', 3000.00, 'glace.svg', 0, 0);

INSERT INTO commandes (numero, utilisateur_id, nom_client, telephone, adresse, mode_livraison, remarque, total, statut, date_commande) VALUES
('LV-20261128-0001', 2, 'Client Test', '+243970000002', 'Avenue du Commercial, Butembo', 'livraison', 'Appeler Ã  lâ€™arrivÃ©e.', 18000.00, 'livrÃ©e', '2026-11-28 12:30:00'),
('LV-20261129-0002', 3, 'Muhindo Serge', '+243970000003', '', 'retrait', 'Sans oignon.', 8500.00, 'en prÃ©paration', '2026-11-29 18:10:00'),
('LV-20261130-0003', 2, 'Client Test', '+243970000002', 'Avenue du Commercial, Butembo', 'livraison', NULL, 15500.00, 'en attente', '2026-11-30 09:45:00');

INSERT INTO details_commande (commande_id, repas_id, nom_repas, prix_unitaire, quantite) VALUES
(1, 3, 'Poulet-frites', 9000.00, 2),
(2, 1, 'Riz et viande', 8500.00, 1),
(3, 6, 'Poisson grillÃ©', 12000.00, 1),
(3, 8, 'Banane plantain', 3500.00, 1);

INSERT INTO messages_contact (nom, telephone, email, message, lu, date_message) VALUES
('Kavira Mbala', '+243970000002', 'client@lvrestaurant.cd', 'Bonjour, livrez-vous dans le quartier Matsoni le dimanche ? Merci.', 0, '2026-11-30 08:15:00'),
('Muhindo Serge', '+243970000003', NULL, 'Le poisson grillÃ© est-il disponible ce soir ?', 1, '2026-11-29 17:40:00');

-- =============================================================
-- FIN DU FICHIER
-- =============================================================

