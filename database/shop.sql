-- Crée la base, ses trois tables et des données de démonstration.

SET NAMES utf8mb4;

CREATE DATABASE shop CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE shop;

CREATE TABLE produit (
    code VARCHAR(10) PRIMARY KEY,
    designation VARCHAR(50) NOT NULL,
    prix DECIMAL(8,2) NOT NULL,                -- en dinars, pour une unité, un kilo ou un mètre
    unite CHAR(1) NOT NULL,                    -- 'u' unité, 'k' kilo, 'm' mètre
    quantite DECIMAL(9,3) NOT NULL DEFAULT 0,  -- change seulement avec un mouvement
    minimum DECIMAL(9,3) NOT NULL DEFAULT 0    -- en dessous, il faut commander
) ENGINE=InnoDB;

INSERT INTO produit (code, designation, prix, unite, quantite, minimum) VALUES
('Br-1', 'Brume Evoria', 500, 'u', 12, 5),
('E13T3', 'Déo Flux Passion', 300, 'u', 3, 6),
('Huile', 'Huile machine à coudre', 120, 'u', 8, 4),
('Lame', 'Lame type 4', 50, 'u', 0, 10),
('suc', 'Sucre blanc', 90, 'k', 42.5, 20),
('Tispc', 'Tissu percale', 150, 'm', 6, 15);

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
('Br-1', 2, 'Stock de départ', 'gerant', NOW() - INTERVAL 7 DAY),
('E13T3', 4, 'Stock de départ', 'gerant', NOW() - INTERVAL 7 DAY),
('Huile', 2, 'Stock de départ', 'gerant', NOW() - INTERVAL 7 DAY),
('Lame', 2, 'Stock de départ', 'gerant', NOW() - INTERVAL 7 DAY),
('suc', 50, 'Stock de départ', 'gerant', NOW() - INTERVAL 7 DAY),
('Tispc', 10, 'Stock de départ', 'gerant', NOW() - INTERVAL 7 DAY),
('Huile', 6, 'Livraison', 'gerant', NOW() - INTERVAL 98 HOUR),
('E13T3', -1, 'Produit abîmé', 'vendeur', NOW() - INTERVAL 77 HOUR),
('Tispc', -4, 'Vente', 'vendeur', NOW() - INTERVAL 53 HOUR),
('Br-1', 10, 'Livraison', 'gerant', NOW() - INTERVAL 48 HOUR),
('Lame', -2, 'Vente', 'vendeur', NOW() - INTERVAL 150 MINUTE),
('suc', -7.5, 'Vente', 'vendeur', NOW() - INTERVAL 125 MINUTE);

CREATE TABLE utilisateur (
    login VARCHAR(15) PRIMARY KEY,
    mot_de_passe VARCHAR(255) NOT NULL,        -- haché avec password_hash()
    role VARCHAR(15) NOT NULL,                 -- 'gerant' ou 'vendeur'
    accepte TINYINT(1) NOT NULL DEFAULT 0      -- 0 : attend l'accord du gérant
) ENGINE=InnoDB;

-- Comptes de démonstration : le mot de passe est identique à l'identifiant.
-- À changer dès la première connexion.
INSERT INTO utilisateur (login, mot_de_passe, role, accepte) VALUES
('gerant', '$2y$10$cAhvfcK1.TVTdmBhMp8iT.xFVimD8n07uYnF6NYUsbAwbgzXrGTnW', 'gerant', 1),
('vendeur', '$2y$10$xaBJtQYuuLQRpvppHgv.s.V1U0iWxZocMbtvzd75NK8ukQVm2eSb.', 'vendeur', 1);
