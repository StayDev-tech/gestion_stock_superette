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
$erreurs = []; // une erreur par champ, affichée juste en dessous

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = champ('nom');
    $login = champ('login');
    $motDePasse = champMotDePasse('mot_de_passe');

    if (!jetonValide()) {
        $erreurs['page'] = 'La page a expiré. Réessaie.';
    } elseif ($equipe && nombreDemandes($pdo) >= DEMANDES_MAX) {
        $erreurs['page'] = 'Trop de demandes sont en attente. Préviens le gérant.';
    } else {
        $erreurs = array_filter([
            'nom' => verifierNom($nom),
            'login' => verifierIdentifiant($login),
            'mot_de_passe' => verifierMotDePasse($motDePasse),
        ]);
        if (!isset($erreurs['login']) && identifiantPris($pdo, $login)) {
            $propose = identifiantLibre($pdo, $login);
            $erreurs['login'] = "« $login » est déjà pris. « $propose » est libre : garde-le, ou choisis-en un autre.";
            $login = $propose;
        }
    }

    if (!$erreurs) {
        try {
            // Le rôle est choisi ici, jamais lu dans le formulaire : personne ne peut se donner celui de gérant
            if ($equipe) {
                creerCompte($pdo, $login, $nom, $motDePasse, 'vendeur', false);
            } else {
                creerCompteClient($pdo, $login, $nom, $motDePasse);
            }
        } catch (PDOException $e) {
            if (!estDejaUtilise($e)) {
                throw $e;
            }
            // Deux personnes ont choisi le même au même instant
            $erreurs['login'] = 'Cet identifiant vient d’être pris. Choisis-en un autre.';
        }
    }

    if (!$erreurs && $equipe) {
        definirMessage('Ta demande est envoyée. Tu pourras te connecter quand le gérant l’aura acceptée.');
        rediriger('connexion.php');
    }
    if (!$erreurs) {
        session_regenerate_id(true); // un client entre tout de suite
        $_SESSION['login'] = $login;
        $_SESSION['role'] = 'client';
        $_SESSION['nom'] = $nom;
        definirMessage('Bienvenue chez ' . NOM_SITE . ", $nom. Ton compte est ouvert.");
        rediriger(pageApresConnexion());
    }
}

// À mettre dans un champ : le relie à son erreur
function signaler(array $erreurs, string $champ): string
{
    return isset($erreurs[$champ]) ? "aria-invalid=\"true\" aria-describedby=\"erreur_$champ\"" : '';
}

// L'erreur du champ, ou son aide s'il n'y a pas d'erreur
function sousChamp(array $erreurs, string $champ, string $aide = ''): string
{
    if (isset($erreurs[$champ])) {
        return "<p class=\"erreur\" id=\"erreur_$champ\">" . e($erreurs[$champ]) . '</p>';
    }
    return $aide ? "<p class=\"aide\">$aide</p>" : '';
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
            <?php if ($erreurs) { ?>
                <p class="message message-erreur" role="alert"><?= e($erreurs['page'] ?? 'Ton compte n’est pas encore créé : corrige ce qui est en rouge, puis remets ton mot de passe.') ?></p>
            <?php } ?>
            <div class="champ">
                <label for="nom">Ton nom</label>
                <input type="text" id="nom" name="nom" minlength="2" maxlength="40" autocomplete="name" required value="<?= e($nom) ?>" <?= signaler($erreurs, 'nom') ?>>
                <?= sousChamp($erreurs, 'nom') ?>
            </div>
            <div class="champ">
                <label for="login">Ton identifiant</label>
                <input type="text" id="login" name="login" minlength="3" maxlength="15" autocomplete="username" required value="<?= e($login) ?>" <?= signaler($erreurs, 'login') ?>>
                <?= sousChamp($erreurs, 'login', 'Le nom court qui te servira à te connecter. 3 à 15 caractères, sans espace ni accent.') ?>
            </div>
            <div class="champ">
                <label for="mot_de_passe">Ton mot de passe</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" minlength="8" maxlength="72" autocomplete="new-password" required <?= signaler($erreurs, 'mot_de_passe') ?>>
                <?= sousChamp($erreurs, 'mot_de_passe', 'Au moins 8 caractères.') ?>
                <?php // Affiché par app.js : sans JavaScript, la case ne servirait à rien ?>
                <label class="voir" hidden><input type="checkbox" data-champ="mot_de_passe"> Voir mon mot de passe</label>
            </div>
            <button class="bouton bouton-rouge" type="submit"><?= $equipe ? 'Envoyer ma demande' : 'Créer mon compte' ?></button>
            <?php if ($equipe) { ?>
                <p class="autre-page">Tu es client ? <a href="inscription.php">Créer un compte client</a></p>
            <?php } else { ?>
                <p class="autre-page">Tu as déjà un compte ? <a href="connexion.php">Me connecter</a></p>
                <p class="autre-page suite">Tu travailles chez <?= NOM_SITE ?> ? <a href="inscription.php?equipe">Demander un accès</a></p>
            <?php } ?>
        </form>
    </main>
</div>
</body>
</html>
