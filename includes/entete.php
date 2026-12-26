<?php
// Haut de chaque page. La page définit avant de l'inclure :
// $titre, et si besoin $sousTitre et $boutonAjouter.
$message = prendreMessage();
$pageActuelle = basename($_SERVER['SCRIPT_NAME']);

$menu = ['stock.php' => 'Stock', 'mouvement.php' => 'Entrée ou sortie'];
if (estGerant()) {
    $menu += ['ajouter.php' => 'Nouveau produit', 'comptes.php' => 'Comptes'];
}
$menu['mot_de_passe.php'] = 'Mon mot de passe';
$demandes = estGerant() ? nombreDemandes($pdo) : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre) ?> - <?= NOM_SITE ?></title>
    <link rel="icon" href="assets/img/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@75..100,400..800&display=swap">
    <link rel="stylesheet" href="assets/css/style.css?v=5">
    <script src="assets/js/app.js?v=5" defer></script>
</head>
<body>
<?php if (isset($_SESSION['login'])) { ?>
<div class="page">
    <header class="cote">
        <div class="marque"><img src="assets/img/logo.svg" alt="" width="34" height="26"><?= NOM_SITE ?></div>
        <button class="bouton-menu" type="button" aria-label="Menu" aria-expanded="false" hidden>
            <svg width="20" height="16" viewBox="0 0 20 16" aria-hidden="true"><path d="M0 2h20M0 8h20M0 14h20" stroke="currentColor" stroke-width="2"/></svg>
        </button>
        <div class="menu">
            <nav aria-label="Menu">
                <?php foreach ($menu as $lien => $nom) { ?>
                    <a href="<?= $lien ?>" <?= $lien === $pageActuelle ? 'aria-current="page"' : '' ?>>
                        <?= $nom ?>
                        <?php if ($lien === 'comptes.php' && $demandes > 0) { ?>
                            <span class="pastille" role="img" aria-label="<?= $demandes ?> en attente"><?= $demandes ?></span>
                        <?php } ?>
                    </a>
                <?php } ?>
            </nav>
            <form action="deconnexion.php" method="post">
                <?= champJeton() ?>
                <span>Connexion : <?= e($_SESSION['login']) ?></span>
                <button type="submit">Se déconnecter</button>
            </form>
        </div>
    </header>
    <main class="contenu">
        <div class="titre-page">
            <div>
                <h1><?= e($titre) ?></h1>
                <?php if (!empty($sousTitre)) { ?>
                    <p><?= e($sousTitre) ?></p>
                <?php } ?>
            </div>
            <?php if (!empty($boutonAjouter)) { ?>
                <a class="bouton" href="ajouter.php">Ajouter un produit</a>
            <?php } ?>
        </div>
        <?php if ($message) { ?>
            <p class="message message-<?= e($message['type']) ?>" role="status"><?= e($message['texte']) ?></p>
        <?php } ?>
<?php } ?>
