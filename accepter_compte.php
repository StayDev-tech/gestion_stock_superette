<?php
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';
exigerGerant($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && jetonValide()) {
    $login = champ('login');
    $requete = $pdo->prepare('UPDATE utilisateur SET accepte = 1 WHERE login = ? AND accepte = 0');
    $requete->execute([$login]);
    if ($requete->rowCount() === 1) {
        definirMessage("Le compte $login est accepté. Cette personne peut se connecter.");
    } else {
        definirMessage('Cette demande n’existe plus.', 'erreur');
    }
}
rediriger('comptes.php');
