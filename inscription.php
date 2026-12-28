<?php
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';
require_once 'includes/comptes.php';

if (isset($_SESSION['login'])) {
    rediriger(pageEntree());
}

const DEMANDES_MAX = 20; // évite qu'un robot remplisse la page Équipe

// inscription.php crée un compte client ; inscription.php?equipe demande un accès au gérant
$equipe = isset($_GET['equipe']);
$nom = '';
$login = '';
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = champ('nom');
    $login = champ('login');
    $motDePasse = champMotDePasse('mot_de_passe');

    if (!jetonValide()) {
        $erreur = 'La page a expiré. Réessaie.';
    } elseif ($motDePasse !== champMotDePasse('confirmation')) {
        $erreur = 'Les deux mots de passe sont différents.';
    } else {
        $erreur = verifierNom($nom) ?? verifierIdentifiant($login) ?? verifierMotDePasse($motDePasse);
    }
    if (!$erreur && $equipe && nombreDemandes($pdo) >= DEMANDES_MAX) {
        $erreur = 'Trop de demandes sont en attente. Préviens le gérant.';
    }

    if (!$erreur) {
        try {
            // Le rôle est choisi ici, jamais lu dans le formulaire : personne ne peut se donner celui de gérant
            creerCompte($pdo, $login, $nom, $motDePasse, $equipe ? 'vendeur' : 'client', !$equipe);
        } catch (PDOException $e) {
            if (!estDejaUtilise($e)) {
                throw $e;
            }
            $erreur = 'Cet identifiant est déjà pris.';
        }
    }

    if (!$erreur && $equipe) {
        definirMessage('Ta demande est envoyée. Tu pourras te connecter quand le gérant l’aura acceptée.');
        rediriger('connexion.php');
    }
    if (!$erreur) {
        session_regenerate_id(true); // un client entre tout de suite
        $_SESSION['login'] = $login;
        $_SESSION['role'] = 'client';
        $_SESSION['nom'] = $nom;
        definirMessage('Bienvenue chez ' . NOM_SITE . ", $nom. Ton compte est ouvert.");
        rediriger('rayons.php');
    }
}

$titre = $equipe ? 'Demander un accès' : 'Créer mon compte';
$sansHaut = true;
require 'includes/entete.php';
?>
<div class="moitie formulaire">
    <?php require 'includes/image_entree.php'; ?>
    <main>
        <a class="retour" href="index.php">Retour à l’accueil</a>
        <form method="post">
            <h1><?= $equipe ? 'Rejoins l’équipe' : 'Crée ton compte' ?></h1>
            <p class="sous-titre"><?= $equipe ? 'Le gérant doit accepter ta demande avant ta première connexion.' : 'C’est gratuit, et tu peux entrer tout de suite.' ?></p>
            <?= champJeton() ?>
            <?php if ($erreur) { ?>
                <p class="message message-erreur" role="alert"><?= e($erreur) ?></p>
            <?php } ?>
            <div class="champ">
                <label for="nom">Ton nom</label>
                <input type="text" id="nom" name="nom" minlength="2" maxlength="40" autocomplete="name" required value="<?= e($nom) ?>">
            </div>
            <div class="champ">
                <label for="login">Ton identifiant</label>
                <input type="text" id="login" name="login" minlength="3" maxlength="15" autocomplete="username" required value="<?= e($login) ?>">
                <p class="aide">3 à 15 caractères : lettres sans accent, chiffres, point, tiret.</p>
            </div>
            <div class="champ">
                <label for="mot_de_passe">Ton mot de passe</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" minlength="8" maxlength="72" autocomplete="new-password" required>
                <p class="aide">Au moins 8 caractères.</p>
            </div>
            <div class="champ">
                <label for="confirmation_mdp">Répète le mot de passe</label>
                <input type="password" id="confirmation_mdp" name="confirmation" minlength="8" maxlength="72" autocomplete="new-password" required>
            </div>
            <button class="bouton bouton-rouge" type="submit"><?= $equipe ? 'Envoyer ma demande' : 'Créer mon compte' ?></button>
            <?php if ($equipe) { ?>
                <p class="autre-page">Tu es client ? <a href="inscription.php">Créer un compte client</a></p>
            <?php } else { ?>
                <p class="autre-page">Tu travailles chez <?= NOM_SITE ?> ? <a href="inscription.php?equipe">Demander un accès</a></p>
            <?php } ?>
        </form>
    </main>
</div>
</body>
</html>
