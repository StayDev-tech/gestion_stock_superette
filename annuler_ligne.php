<?php
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';
require_once 'includes/produits.php';
require_once 'includes/carnet.php';
exigerGerant($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !jetonValide()) {
    rediriger('carnet.php');
}

$requete = $pdo->prepare('SELECT * FROM ligne_carnet WHERE id = ?');
$requete->execute([(int) champ('ligne')]);
$ligne = $requete->fetch();
if (!$ligne) {
    definirMessage('Cette ligne n’existe pas.', 'erreur');
    rediriger('carnet.php');
}

$erreur = annulerLigne($pdo, $ligne);
definirMessage($erreur ?? 'La ligne est annulée. Elle reste visible, barrée.', $erreur ? 'erreur' : 'succes');
rediriger("carnet.php?client={$ligne['id_client']}");
