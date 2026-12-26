<?php
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';
require_once 'includes/comptes.php';

if (isset($_SESSION['login'])) {
    rediriger('stock.php');
}

const DEMANDES_MAX = 20; // évite qu'un robot remplisse la base

$login = '';
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = champ('login');
    $motDePasse = champMotDePasse('mot_de_passe');

    if (!jetonValide()) {
        $erreur = 'La page a expiré. Réessaie.';
    } elseif ($motDePasse !== champMotDePasse('confirmation')) {
        $erreur = 'Les deux mots de passe sont différents.';
    } else {
        $erreur = verifierIdentifiant($login) ?? verifierMotDePasse($motDePasse);
    }
    if (!$erreur && nombreDemandes($pdo) >= DEMANDES_MAX) {
        $erreur = 'Trop de demandes sont en attente. Préviens le gérant.';
    }

    if (!$erreur) {
        try {
            // Toujours vendeur et en attente : ces deux valeurs ne viennent pas du formulaire
            creerCompte($pdo, $login, $motDePasse, 'vendeur', false);
            definirMessage('Ta demande est envoyée. Tu pourras te connecter quand le gérant l’aura acceptée.');
            rediriger('connexion.php');
        } catch (PDOException $e) {
            if (!estDejaUtilise($e)) {
                throw $e;
            }
            $erreur = 'Cet identifiant est déjà pris.';
        }
    }
}

$titre = 'Créer un compte';
require 'includes/entete.php';
?>
<div class="connexion">
    <?php require 'includes/accueil.php'; ?>
    <main>
        <form method="post">
            <h1>Créer un compte</h1>
            <?= champJeton() ?>
            <?php if ($erreur) { ?>
                <p class="message message-erreur" role="alert"><?= e($erreur) ?></p>
            <?php } ?>
            <div class="champ">
                <label for="login">Identifiant</label>
                <input type="text" id="login" name="login" minlength="3" maxlength="15" autocomplete="username" required value="<?= e($login) ?>">
                <p class="aide">3 à 15 caractères : lettres sans accent, chiffres, point, tiret.</p>
            </div>
            <div class="champ">
                <label for="mot_de_passe">Mot de passe</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" minlength="8" maxlength="72" autocomplete="new-password" required>
                <p class="aide">Au moins 8 caractères.</p>
            </div>
            <div class="champ">
                <label for="confirmation_mdp">Répète le mot de passe</label>
                <input type="password" id="confirmation_mdp" name="confirmation" minlength="8" maxlength="72" autocomplete="new-password" required>
            </div>
            <button class="bouton" type="submit">Envoyer la demande</button>
            <p class="autre-page">Tu as déjà un compte ? <a href="connexion.php">Se connecter</a></p>
        </form>
    </main>
</div>
</body>
</html>
