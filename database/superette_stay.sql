-- Crée la base, ses sept tables et des données de démonstration.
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
    motif VARCHAR(50) NOT NULL,
    login VARCHAR(15) NOT NULL,                -- qui l'a noté (gardé même si le compte est supprimé)
    date_mouvement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (code_produit) REFERENCES produit (code) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO mouvement (code_produit, quantite, motif, login, date_mouvement) VALUES
('PLAN', 8, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('PIM', 25, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('TOM', 20.5, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('ANA', 13, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('AVO', 30, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('OIG', 20, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('GIN', 14, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('TARO', 14, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('HUIL', 20, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('RIZ', 38, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('ARA', 11, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('HAR', 7, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('SUC', 23, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('OEUF', 5, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('CAFE', 13, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('SPA', 21, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('EAU', 78, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('JUS', 22, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('FOL', 16, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('THE', 41, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('SAV', 45, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('DENT', 17, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('BROS', 6, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('PAP', 64, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('BOU', 24, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('ALL', 90, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('BAL', 7, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('EPO', 31, 'Stock de départ', 'rosine', NOW() - INTERVAL 7 DAY),
('CAFE', -1, 'Carnet : Solange Mbarga', 'rosine', NOW() - INTERVAL 8760 MINUTE),
('ARA', -2, 'Carnet : Solange Mbarga', 'rosine', NOW() - INTERVAL 8758 MINUTE),
('OEUF', -2, 'Carnet : Solange Mbarga', 'blaise', NOW() - INTERVAL 7400 MINUTE),
('BOU', -3, 'Vente', 'rosine', NOW() - INTERVAL 7290 MINUTE),
('TOM', -9, 'Vente', 'blaise', NOW() - INTERVAL 7245 MINUTE),
('HUIL', -2, 'Carnet : Franck, le mécanicien', 'blaise', NOW() - INTERVAL 6060 MINUTE),
('SPA', -3, 'Carnet : Franck, le mécanicien', 'blaise', NOW() - INTERVAL 6059 MINUTE),
('RIZ', -1, 'Carnet : Franck, le mécanicien', 'blaise', NOW() - INTERVAL 6058 MINUTE),
('TARO', -8, 'Vente', 'blaise', NOW() - INTERVAL 5930 MINUTE),
('HUIL', -2, 'Vente', 'blaise', NOW() - INTERVAL 5870 MINUTE),
('SAV', -4, 'Carnet : Coiffure Élégance', 'blaise', NOW() - INTERVAL 5790 MINUTE),
('EPO', -3, 'Carnet : Coiffure Élégance', 'blaise', NOW() - INTERVAL 5788 MINUTE),
('SUC', -1, 'Précommande n° 1', 'solange', NOW() - INTERVAL 4820 MINUTE),
('THE', -1, 'Précommande n° 1', 'solange', NOW() - INTERVAL 4820 MINUTE),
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
('PLAN', -2, 'Carnet : Voisine du 2e', 'rosine', NOW() - INTERVAL 1590 MINUTE),
('TARO', -1, 'Carnet : Voisine du 2e', 'rosine', NOW() - INTERVAL 1589 MINUTE),
('TOM', -6, 'Vente', 'blaise', NOW() - INTERVAL 1570 MINUTE),
('HUIL', -3, 'Vente', 'blaise', NOW() - INTERVAL 1520 MINUTE),
('ANA', -2, 'Précommande n° 2', 'solange', NOW() - INTERVAL 1470 MINUTE),
('JUS', -3, 'Précommande n° 2', 'solange', NOW() - INTERVAL 1470 MINUTE),
('RIZ', -10, 'Carnet : Solange Mbarga', 'rosine', NOW() - INTERVAL 220 MINUTE),
('HUIL', -2, 'Carnet : Solange Mbarga', 'rosine', NOW() - INTERVAL 218 MINUTE),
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
('rosine', 'Rosine Atangana', '$2y$10$RoNZUgxIP..LhO.l3U4/sOuBGDBeM4HIwWo25BST2v633azLedvbe', 'gerant', 1),
('blaise', 'Blaise Nkoulou', '$2y$10$N60bBUyQ0.wydzR5fdGNye6kqaqKgMM9KbXbpwGJ2iwHzmZb7Dhl2', 'vendeur', 1),
('solange', 'Solange Mbarga', '$2y$10$ByCdoM91lpgpZqKzBffK.O6suBmreyNg/Yg8xZiqsPW9HwtneTInm', 'client', 1);

-- Un client peut avoir un carnet sans avoir de compte sur le site : login reste alors vide
CREATE TABLE client (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(40) NOT NULL,
    limite INT UNSIGNED NOT NULL DEFAULT 0,    -- crédit maximum en francs ; 0 : carnet pas encore ouvert
    login VARCHAR(15) NULL UNIQUE,
    FOREIGN KEY (login) REFERENCES utilisateur (login) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO client (id, nom, limite, login) VALUES
(1, 'Solange Mbarga', 25000, 'solange'),
(2, 'Papa Joseph', 15000, NULL),
(3, 'Coiffure Élégance', 20000, NULL),
(4, 'Franck, le mécanicien', 10000, NULL),
(5, 'Voisine du 2e', 5000, NULL);

CREATE TABLE ligne_carnet (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_client INT UNSIGNED NOT NULL,
    montant INT NOT NULL,                      -- positif pour un achat, négatif pour un paiement
    libelle VARCHAR(100) NOT NULL,             -- le texte reste, même si le produit change de nom ou de prix
    code_produit VARCHAR(10) NULL,
    quantite DECIMAL(9,3) NULL,
    login VARCHAR(15) NOT NULL,                -- qui l'a noté
    date_ligne DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    annulee TINYINT(1) NOT NULL DEFAULT 0,     -- une erreur se barre, elle ne s'efface pas
    FOREIGN KEY (id_client) REFERENCES client (id) ON DELETE CASCADE,
    FOREIGN KEY (code_produit) REFERENCES produit (code) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO ligne_carnet (id_client, montant, libelle, code_produit, quantite, login, date_ligne) VALUES
(2, 12500, 'Repris du cahier papier', NULL, NULL, 'rosine', NOW() - INTERVAL 89280 MINUTE),
(1, 600, 'Repris du cahier papier', NULL, NULL, 'rosine', NOW() - INTERVAL 40320 MINUTE),
(3, 5800, 'Repris du cahier papier', NULL, NULL, 'rosine', NOW() - INTERVAL 31680 MINUTE),
(1, 2500, 'Café en grains, 1 paquet', 'CAFE', 1, 'rosine', NOW() - INTERVAL 8760 MINUTE),
(1, 1800, 'Arachides, 2 kilos', 'ARA', 2, 'rosine', NOW() - INTERVAL 8758 MINUTE),
(1, 4400, 'Œufs, 2 plateaux', 'OEUF', 2, 'blaise', NOW() - INTERVAL 7400 MINUTE),
(4, 2400, 'Huile de palme, 2 bouteilles', 'HUIL', 2, 'blaise', NOW() - INTERVAL 6060 MINUTE),
(4, 1500, 'Spaghetti, 3 paquets', 'SPA', 3, 'blaise', NOW() - INTERVAL 6059 MINUTE),
(4, 750, 'Riz parfumé, 1 kilo', 'RIZ', 1, 'blaise', NOW() - INTERVAL 6058 MINUTE),
(3, 1600, 'Savon de ménage, 4 pièces', 'SAV', 4, 'blaise', NOW() - INTERVAL 5790 MINUTE),
(3, 600, 'Éponges, 3 pièces', 'EPO', 3, 'blaise', NOW() - INTERVAL 5788 MINUTE),
(1, -5000, 'Paiement en espèces', NULL, NULL, 'blaise', NOW() - INTERVAL 2910 MINUTE),
(5, 1000, 'Plantain mûr, 2 mains', 'PLAN', 2, 'rosine', NOW() - INTERVAL 1590 MINUTE),
(5, 1000, 'Taro, 1 tas', 'TARO', 1, 'rosine', NOW() - INTERVAL 1589 MINUTE),
(1, 7500, 'Riz parfumé, 10 kilos', 'RIZ', 10, 'rosine', NOW() - INTERVAL 220 MINUTE),
(1, 2400, 'Huile de palme, 2 bouteilles', 'HUIL', 2, 'rosine', NOW() - INTERVAL 218 MINUTE);

-- Une précommande : les produits sortent du stock tout de suite, le client paie en venant la chercher
CREATE TABLE commande (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_client INT UNSIGNED NOT NULL,
    etat VARCHAR(10) NOT NULL DEFAULT 'attente', -- 'attente', 'prete', 'remise' ou 'annulee'
    passage DATETIME NOT NULL,                   -- quand le client vient la chercher
    paiement VARCHAR(10) NULL,                   -- 'especes' ou 'carnet', une fois remise
    date_commande DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_client) REFERENCES client (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE ligne_commande (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_commande INT UNSIGNED NOT NULL,
    code_produit VARCHAR(10) NULL,
    libelle VARCHAR(100) NOT NULL,
    quantite DECIMAL(9,3) NOT NULL,
    montant INT UNSIGNED NOT NULL,               -- au prix du jour de la commande
    FOREIGN KEY (id_commande) REFERENCES commande (id) ON DELETE CASCADE,
    FOREIGN KEY (code_produit) REFERENCES produit (code) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO commande (id, id_client, etat, passage, paiement, date_commande) VALUES
(1, 1, 'remise', CURDATE() - INTERVAL 3 DAY + INTERVAL 17 HOUR, 'especes', NOW() - INTERVAL 4820 MINUTE),
(2, 1, 'attente', CURDATE() + INTERVAL 1 DAY + INTERVAL 17 HOUR, NULL, NOW() - INTERVAL 1470 MINUTE);

INSERT INTO ligne_commande (id_commande, code_produit, libelle, quantite, montant) VALUES
(1, 'SUC', 'Sucre en morceaux, 1 boîte', 1, 1000),
(1, 'THE', 'Thé vert, 1 boîte', 1, 950),
(2, 'ANA', 'Ananas, 2 pièces', 2, 1200),
(2, 'JUS', 'Jus de fruits, 3 bouteilles', 3, 2100);
