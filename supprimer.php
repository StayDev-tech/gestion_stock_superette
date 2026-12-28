<?php
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';
require_once 'includes/produits.php';
exigerGerant($pdo);

// Un simple lien ne doit jamais supprimer : il faut un formulaire avec jeton
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !jetonValide()) {
    rediriger('stock.php');
}

$produit = trouverProduit($pdo, champ('code'));
if ($produit) {
    // Son historique part avec lui (ON DELETE CASCADE dans la base)
    $pdo->prepare('DELETE FROM produit WHERE code = ?')->execute([$produit['code']]);
    supprimerPhoto($produit['photo']);
    definirMessage("Le produit « {$produit['designation']} » est supprimé.");
} else {
    definirMessage('Ce produit n’existe pas.', 'erreur');
}
rediriger('stock.php');
