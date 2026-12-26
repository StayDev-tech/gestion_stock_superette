<?php
require_once 'includes/session.php';

if (isset($_SESSION['login'])) {
    rediriger('stock.php');
}

$login = '';
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'includes/base_de_donnees.php';
    require_once 'includes/comptes.php';
    $login = champ('login');

    $requete = $pdo->prepare('SELECT * FROM utilisateur WHERE login = ?');
    $requete->execute([$login]);
    $utilisateur = $requete->fetch();

    if (!jetonValide()) {
        $erreur = 'La page a expiré. Réessaie.';
    } elseif ($utilisateur && password_verify(champMotDePasse('mot_de_passe'), $utilisateur['mot_de_passe'])) {
        if ($utilisateur['accepte']) {
            session_regenerate_id(true); // nouveau numéro de session après la connexion
            $_SESSION['login'] = $utilisateur['login'];
            $_SESSION['role'] = $utilisateur['role'];
            rediriger('stock.php');
        }
        $erreur = 'Le gérant n’a pas encore accepté ta demande.';
    } else {
        $erreur = 'Identifiant ou mot de passe incorrect.';
    }
}

$titre = 'Connexion';
require 'includes/entete.php';
?>
<div class="connexion">
    <?php require 'includes/accueil.php'; ?>
    <main>
        <form method="post">
            <h1>Connexion</h1>
            <?= champJeton() ?>
            <?php if ($erreur) { ?>
                <p class="message message-erreur" role="alert"><?= e($erreur) ?></p>
            <?php } elseif ($message) { ?>
                <p class="message message-<?= e($message['type']) ?>" role="status"><?= e($message['texte']) ?></p>
            <?php } ?>
            <div class="champ">
                <label for="login">Identifiant</label>
                <input type="text" id="login" name="login" autocomplete="username" required value="<?= e($login) ?>">
            </div>
            <div class="champ">
                <label for="mot_de_passe">Mot de passe</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="current-password" required>
            </div>
            <button class="bouton" type="submit">Se connecter</button>
            <p class="autre-page">Pas encore de compte ? <a href="inscription.php">Créer un compte</a></p>
        </form>
    </main>
</div>
</body>
</html>
