-- Crée la base, ses trois tables et des données de démonstration.
-- Les prix sont des exemples.

SET NAMES utf8mb4;

CREATE DATABASE superette_stay CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE superette_stay;

CREATE TABLE produit (
    code VARCHAR(10) PRIMARY KEY,
    designation VARCHAR(50) NOT NULL,
    rayon VARCHAR(10) NOT NULL,                -- 'legumes', 'epicerie', 'boissons', 'hygiene' ou 'maison'
    prix INT UNSIGNED NOT NULL,                -- en francs CFA, pour une unité
    unite VARCHAR(10) NOT NULL,                -- 'kilo', 'tas', 'bouteille'... (voir includes/produits.php)
    quantite DECIMAL(9,3) NOT NULL DEFAULT 0,  -- change seulement avec un mouvement
    minimum DECIMAL(9,3) NOT NULL DEFAULT 0,   -- en dessous, il faut commander
    photo VARCHAR(50) NULL                     -- nom du fichier dans le dossier photos
) ENGINE=InnoDB;

INSERT INTO produit (code, designation, rayon, prix, unite, quantite, minimum, photo) VALUES
('PLAN', 'Plantain mûr', 'legumes', 500, 'main', 18, 15, 'plantain.jpg'),
('PIM', 'Piment rouge', 'legumes', 300, 'tas', 25, 20, 'piment.jpg'),
('TOM', 'Tomates', 'legumes', 800, 'kilo', 4, 25, 'tomate.jpg'),
('ANA', 'Ananas', 'legumes', 600, 'piece', 11, 8, 'ananas.jpg'),
('AVO', 'Avocats', 'legumes', 200, 'piece', 30, 20, 'avocat.jpg'),
('OIG', 'Oignons', 'legumes', 700, 'kilo', 16.5, 10, 'oignon.jpg'),
('GIN', 'Gingembre', 'legumes', 250, 'tas', 14, 10, 'gingembre.jpg'),
('TARO', 'Taro', 'legumes', 1000, 'tas', 0, 20, 'taro.jpg'),
('HUIL', 'Huile de palme', 'epicerie', 1200, 'bouteille', 24, 12, 'hp.jpg'),
('RIZ', 'Riz parfumé', 'epicerie', 750, 'kilo', 62, 50, 'riz.jpg'),
('ARA', 'Arachides', 'epicerie', 900, 'kilo', 9, 5, 'arachide.jpg'),
('HAR', 'Haricots rouges', 'epicerie', 1100, 'kilo', 3, 20, 'haricot.jpg'),
('SUC', 'Sucre en morceaux', 'epicerie', 1000, 'boite', 22, 12, 'sucre.jpg'),
('OEUF', 'Œufs', 'epicerie', 2200, 'plateau', 0, 15, 'oeuf.jpg'),
('CAFE', 'Café en grains', 'epicerie', 2500, 'paquet', 12, 6, 'cafe.jpg'),
('SPA', 'Spaghetti', 'epicerie', 500, 'paquet', 48, 20, 'spaghetti.jpg'),
('EAU', 'Eau minérale', 'boissons', 400, 'bouteille', 72, 36, 'eau.jpg'),
('JUS', 'Jus de fruits', 'boissons', 700, 'bouteille', 19, 12, 'jus.jpg'),
('FOL', 'Folléré séché', 'boissons', 500, 'tas', 16, 8, 'bissap.jpg'),
('THE', 'Thé vert', 'boissons', 950, 'boite', 40, 15, 'the.jpg'),
('SAV', 'Savon de ménage', 'hygiene', 400, 'piece', 35, 24, 'savon.jpg'),
('DENT', 'Dentifrice', 'hygiene', 900, 'piece', 17, 10, 'dentifrice.jpg'),
('BROS', 'Brosse à dents', 'hygiene', 350, 'piece', 5, 12, 'brosse.jpg'),
('PAP', 'Papier toilette', 'hygiene', 250, 'piece', 64, 30, 'papier.jpg'),
('BOU', 'Bougies', 'maison', 600, 'paquet', 21, 15, 'bougie.jpg'),
('ALL', 'Allumettes', 'maison', 50, 'boite', 90, 40, 'allumette.jpg'),
('BAL', 'Balai en paille', 'maison', 1500, 'piece', 7, 4, 'balai.jpg'),
('EPO', 'Éponges', 'maison', 200, 'piece', 28, 15, 'eponge.jpg');

CREATE TABLE mouvement (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code_produit VARCHAR(10) NOT NULL,
    quantite DECIMAL(9,3) NOT NULL,            -- positif pour une entrée, négatif pour une sortie
    motif VARCHAR(30) NOT NULL,
    login VARCHAR(15) NOT NULL,                -- qui l'a noté (gardé même si le compte est supprimé)
    date_mouvement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (code_produit) REFERENCES produit (code) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO mouvement (code_produit, quantite, motif, login, date_mouvement) VALUES
('PLAN', 6, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('PIM', 25, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('TOM', 20.5, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('ANA', 11, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('AVO', 30, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('OIG', 20, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('GIN', 14, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('TARO', 13, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('HUIL', 16, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('RIZ', 27, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('ARA', 9, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('HAR', 7, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('SUC', 22, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('OEUF', 3, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('CAFE', 12, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('SPA', 18, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('EAU', 78, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('JUS', 19, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('FOL', 16, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('THE', 40, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('SAV', 41, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('DENT', 17, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('BROS', 6, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('PAP', 64, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('BOU', 24, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('ALL', 90, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('BAL', 7, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('EPO', 28, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('BOU', -3, 'Vente', 'rosine', NOW() - INTERVAL 7290 MINUTE),
('TOM', -9, 'Vente', 'blaise', NOW() - INTERVAL 7245 MINUTE),
('TARO', -8, 'Vente', 'blaise', NOW() - INTERVAL 5930 MINUTE),
('HUIL', -2, 'Vente', 'blaise', NOW() - INTERVAL 5870 MINUTE),
('SAV', -6, 'Vente', 'rosine', NOW() - INTERVAL 4510 MINUTE),
('RIZ', -15, 'Vente', 'blaise', NOW() - INTERVAL 4460 MINUTE),
('HUIL', -4, 'Vente', 'blaise', NOW() - INTERVAL 4380 MINUTE),
('HUIL', 20, 'Livraison', 'rosine', NOW() - INTERVAL 3140 MINUTE),
('SPA', 30, 'Livraison', 'rosine', NOW() - INTERVAL 3135 MINUTE),
('PLAN', 12, 'Livraison', 'rosine', NOW() - INTERVAL 3130 MINUTE),
('HUIL', -1, 'Produit abîmé', 'rosine', NOW() - INTERVAL 2970 MINUTE),
('OIG', -3.5, 'Vente', 'blaise', NOW() - INTERVAL 2920 MINUTE),
('BROS', -1, 'Vente', 'blaise', NOW() - INTERVAL 1740 MINUTE),
('HAR', -4, 'Vente', 'rosine', NOW() - INTERVAL 1700 MINUTE),
('TARO', -5, 'Vente', 'blaise', NOW() - INTERVAL 1640 MINUTE),
('TOM', -6, 'Vente', 'blaise', NOW() - INTERVAL 1570 MINUTE),
('HUIL', -3, 'Vente', 'blaise', NOW() - INTERVAL 1520 MINUTE),
('TOM', -1.5, 'Produit abîmé', 'rosine', NOW() - INTERVAL 170 MINUTE),
('RIZ', 50, 'Livraison', 'rosine', NOW() - INTERVAL 150 MINUTE),
('EAU', -6, 'Vente', 'blaise', NOW() - INTERVAL 95 MINUTE),
('OEUF', -3, 'Vente', 'blaise', NOW() - INTERVAL 60 MINUTE),
('HUIL', -2, 'Vente', 'blaise', NOW() - INTERVAL 25 MINUTE);

CREATE TABLE utilisateur (
    login VARCHAR(15) PRIMARY KEY,
    nom VARCHAR(40) NOT NULL DEFAULT '',
    mot_de_passe VARCHAR(255) NOT NULL,        -- haché avec password_hash()
    role VARCHAR(15) NOT NULL,                 -- 'gerant', 'vendeur' ou 'client'
    accepte TINYINT(1) NOT NULL DEFAULT 0      -- 0 : attend l'accord du gérant (équipe seulement)
) ENGINE=InnoDB;

-- Comptes de démonstration : le mot de passe est identique à l'identifiant.
-- À changer dès la première connexion.
INSERT INTO utilisateur (login, nom, mot_de_passe, role, accepte) VALUES
('rosine', 'Rosine Atangana', '$2y$10$s62/cWr5EcM7dcNTxC4e1uHrMncS.EVeiFunKUbBAjf.NsdJ/qMq2', 'gerant', 1),
('blaise', 'Blaise Nkoulou', '$2y$10$KrA9wW7PtmjMFgChJMUb7OM2ev6aetoAydA.z9Db8v2HhuAa1jn2O', 'vendeur', 1),
('solange', 'Solange Mbarga', '$2y$10$uPmXjMToMICTCHZ0DWue/.BW1w8n2jt7sDKp4x8gWQsG7ceLB/CA6', 'client', 1);
