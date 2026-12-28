<?php
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';
require_once 'includes/produits.php';
exigerGerant($pdo);

$produit = ['code' => '', 'designation' => '', 'prix' => '', 'rayon' => 'legumes', 'unite' => 'piece', 'minimum' => '0', 'quantite' => '0'];
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($produit as $nom => $valeur) {
        $produit[$nom] = champ($nom);
    }
    $erreur = jetonValide() ? verifierProduit($produit) : 'La page a expiré. Réessaie.';
    $photo = null;
    if (!$erreur) {
        [$photo, $erreur] = enregistrerPhoto($_FILES['photo'] ?? null);
    }

    if (!$erreur) {
        $quantite = lireNombre($produit['quantite'], 3);
        try {
            $pdo->beginTransaction();
            $requete = $pdo->prepare('INSERT INTO produit (code, designation, rayon, prix, unite, quantite, minimum, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $requete->execute([
                $produit['code'], $produit['designation'], $produit['rayon'], lireNombre($produit['prix'], 0),
                $produit['unite'], $quantite, lireNombre($produit['minimum'], 3), $photo,
            ]);
            if ($quantite > 0) {
                ecrireMouvement($pdo, $produit['code'], $quantite, 'Stock de départ');
            }
            $pdo->commit();
            definirMessage("{$produit['designation']} est en rayon.");
            rediriger('stock.php?rayon=' . $produit['rayon']);
        } catch (PDOException $e) {
            $pdo->rollBack();
            supprimerPhoto($photo); // le produit n'existe pas : sa photo ne sert à rien
            if (!estDejaUtilise($e)) {
                throw $e;
            }
            $erreur = 'Ce code est déjà pris par un autre produit.';
        }
    }
}

$nouveau = true;
$titre = 'Nouveau produit';
require 'includes/entete.php';
require 'includes/formulaire_produit.php';
require 'includes/pied.php';
