<?php
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';
require_once 'includes/produits.php';
require_once 'includes/carnet.php';
exigerGerant($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !jetonValide()) {
    rediriger('carnet.php');
}

$id = (int) champ('client');
$erreur = toutOuRien($pdo, function () use ($pdo, $id) {
    $client = reserverClient($pdo, $id);
    if (!$client) {
        return 'Ce client n’existe pas.';
    }
    if (solde(lignesCarnet($pdo, $id)) !== 0) {
        return "{$client['nom']} doit encore de l’argent : le carnet reste ouvert.";
    }
    // Ses lignes partent avec le client (ON DELETE CASCADE dans la base)
    $pdo->prepare('DELETE FROM client WHERE id = ?')->execute([$id]);
    if ($client['login'] !== null) {
        $pdo->prepare("DELETE FROM utilisateur WHERE login = ? AND role = 'client'")->execute([$client['login']]);
    }
    return null;
});

definirMessage($erreur ?? 'Le client est supprimé.', $erreur ? 'erreur' : 'succes');
rediriger('carnet.php');
