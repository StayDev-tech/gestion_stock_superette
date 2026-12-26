<?php
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';
exigerGerant($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !jetonValide()) {
    rediriger('comptes.php');
}

// La base compare sans tenir compte des majuscules : on relit donc le vrai identifiant
$requete = $pdo->prepare('SELECT login FROM utilisateur WHERE login = ?');
$requete->execute([champ('login')]);
$login = $requete->fetchColumn();

if ($login === false) {
    definirMessage('Ce compte n’existe pas.', 'erreur');
} elseif ($login === $_SESSION['login']) {
    // Ainsi, il reste toujours au moins un compte gérant
    definirMessage('Tu ne peux pas supprimer ton propre compte.', 'erreur');
} else {
    $pdo->prepare('DELETE FROM utilisateur WHERE login = ?')->execute([$login]);
    definirMessage("Le compte $login est supprimé.");
}
rediriger('comptes.php');
