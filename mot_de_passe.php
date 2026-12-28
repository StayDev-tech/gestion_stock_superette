<?php
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';
require_once 'includes/comptes.php';
exigerConnexion($pdo);

$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $actuel = champMotDePasse('actuel');
    $nouveau = champMotDePasse('nouveau');

    $requete = $pdo->prepare('SELECT mot_de_passe FROM utilisateur WHERE login = ?');
    $requete->execute([$_SESSION['login']]);

    if (!jetonValide()) {
        $erreur = 'La page a expiré. Réessaie.';
    } elseif (!password_verify($actuel, $requete->fetchColumn())) {
        $erreur = 'Le mot de passe actuel est incorrect.';
    } elseif ($nouveau !== champMotDePasse('confirmation')) {
        $erreur = 'Les deux nouveaux mots de passe sont différents.';
    } else {
        $erreur = verifierMotDePasse($nouveau);
    }

    if (!$erreur) {
        $requete = $pdo->prepare('UPDATE utilisateur SET mot_de_passe = ? WHERE login = ?');
        $requete->execute([password_hash($nouveau, PASSWORD_DEFAULT), $_SESSION['login']]);
        session_regenerate_id(true);
        definirMessage('Ton mot de passe est changé.');
        rediriger(pageEntree());
    }
}

$titre = 'Mon mot de passe';
$sousTitre = 'Compte ' . $_SESSION['login'];
require 'includes/entete.php';
?>
<form class="fiche" method="post">
    <?= champJeton() ?>
    <?php if ($erreur) { ?>
        <p class="message message-erreur" role="alert"><?= e($erreur) ?></p>
    <?php } ?>
    <div class="champ">
        <label for="actuel">Mot de passe actuel</label>
        <input type="password" id="actuel" name="actuel" autocomplete="current-password" required>
    </div>
    <div class="champ">
        <label for="nouveau">Nouveau mot de passe</label>
        <input type="password" id="nouveau" name="nouveau" minlength="8" maxlength="72" autocomplete="new-password" required>
        <p class="aide">Au moins 8 caractères.</p>
    </div>
    <div class="champ">
        <label for="confirmation_mdp">Répète le nouveau mot de passe</label>
        <input type="password" id="confirmation_mdp" name="confirmation" minlength="8" maxlength="72" autocomplete="new-password" required>
    </div>
    <div class="boutons">
        <button class="bouton" type="submit">Changer le mot de passe</button>
        <a href="<?= pageEntree() ?>">Annuler</a>
    </div>
</form>
<?php require 'includes/pied.php'; ?>
