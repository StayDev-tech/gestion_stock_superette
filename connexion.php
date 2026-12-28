<?php
require_once 'includes/session.php';

if (isset($_SESSION['login'])) {
    rediriger(pageEntree());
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
            $_SESSION['nom'] = $utilisateur['nom'];
            rediriger(pageApresConnexion()); // l'équipe et les clients n'arrivent pas au même endroit
        }
        $erreur = 'Le gérant n’a pas encore accepté ta demande.';
    } else {
        $erreur = 'Identifiant ou mot de passe incorrect.';
    }
}

$titre = 'Connexion';
$sansHaut = true;
require 'includes/entete.php';
?>
<div class="moitie formulaire">
    <?php require 'includes/image_entree.php'; ?>
    <main>
        <a class="retour" href="index.php">Retour à l’accueil</a>
        <form method="post">
            <h1>Content de te revoir</h1>
            <p class="sous-titre">Les clients et l’équipe entrent par ici.</p>
            <?= champJeton() ?>
            <?php if ($erreur) { ?>
                <p class="message message-erreur" role="alert"><?= e($erreur) ?></p>
            <?php } elseif ($message) { ?>
                <p class="message message-<?= e($message['type']) ?>" role="status"><?= e($message['texte']) ?></p>
            <?php } ?>
            <div class="champ">
                <label for="login">Ton identifiant</label>
                <input type="text" id="login" name="login" autocomplete="username" required value="<?= e($login) ?>">
            </div>
            <div class="champ">
                <label for="mot_de_passe">Ton mot de passe</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="current-password" required>
                <label class="voir" hidden><input type="checkbox" data-champ="mot_de_passe"> Voir mon mot de passe</label>
            </div>
            <button class="bouton bouton-rouge" type="submit">Me connecter</button>
            <p class="autre-page">Première visite ? <a href="inscription.php"><b>Créer mon compte</b></a></p>
        </form>
    </main>
</div>
</body>
</html>
