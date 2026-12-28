<?php
// Haut de chaque page. La page définit avant de l'inclure :
// $titre, et si besoin $sousTitre, $pleinePage (la page s'occupe de son titre)
// ou $sansHaut (connexion et inscription).
$message = prendreMessage();
$pageActuelle = basename($_SERVER['SCRIPT_NAME']);
// Une page ouverte depuis une autre garde le même onglet allumé
$pageActuelle = ['produit.php' => 'stock.php', 'modifier.php' => 'stock.php', 'client.php' => 'carnet.php'][$pageActuelle] ?? $pageActuelle;

$connecte = isset($_SESSION['login']);

if (!$connecte) {
    $menu = ['rayons.php' => 'Les rayons', 'panier.php' => 'Panier', 'index.php#carnet' => 'Le carnet de crédit'];
} elseif (estClient()) {
    $menu = ['rayons.php' => 'Les rayons', 'panier.php' => 'Panier', 'mes_commandes.php' => 'Commandes', 'mon_carnet.php' => 'Mon carnet'];
} else {
    $menu = ['stock.php' => 'Rayons', 'precommandes.php' => 'Précommandes', 'carnet.php' => 'Carnet de crédit', 'journal.php' => 'Journal'];
}
if (estGerant()) {
    $menu += ['ajouter.php' => 'Ajouter', 'comptes.php' => 'Équipe'];
}
$prenom = $connecte ? explode(' ', ($_SESSION['nom'] ?? '') ?: ucfirst($_SESSION['login']))[0] : '';

// Les petits nombres à côté d'un lien : [combien, ce que ça veut dire]
$pastilles = ['panier.php' => [count($_SESSION['panier'] ?? []), 'dans le panier']];
if ($connecte && !estClient()) {
    $pastilles['precommandes.php'] = [nombreAPreparer($pdo), 'à préparer'];
}
if (estGerant()) {
    $pastilles['comptes.php'] = [nombreDemandes($pdo), 'en attente'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre) ?> - <?= NOM_SITE ?></title>
    <link rel="icon" href="assets/img/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Sofia+Sans:wght@400;600;700&family=Sofia+Sans+Extra+Condensed:wght@800&display=swap">
    <link rel="stylesheet" href="assets/css/style.css?v=10">
    <script src="assets/js/app.js?v=10" defer></script>
</head>
<body>
<?php if (empty($sansHaut)) { ?>
<header class="haut<?= $connecte ? '' : ' public' ?><?= empty($_SESSION['panier']) ? '' : ' rempli' ?>">
    <a class="stay" href="index.php"><?= NOM_SITE ?></a>
    <nav aria-label="Menu">
        <?php foreach ($menu as $lien => $texteLien) { ?>
            <a href="<?= $lien ?>" <?= $lien === $pageActuelle ? 'aria-current="page"' : '' ?>>
                <?= $texteLien ?>
                <?php if (!empty($pastilles[$lien][0])) { ?>
                    <span class="pastille" role="img" aria-label="<?= implode(' ', $pastilles[$lien]) ?>"><?= $pastilles[$lien][0] ?></span>
                <?php } ?>
            </a>
        <?php } ?>
    </nav>
    <?php if (!$connecte) { ?>
        <div class="entrer">
            <a href="connexion.php">Me connecter</a>
            <a class="etiquette" href="inscription.php">Créer mon compte</a>
        </div>
    <?php } else { ?>
    <form action="deconnexion.php" method="post">
        <?= champJeton() ?>
        <a href="mot_de_passe.php" title="Changer mon mot de passe"><?= e($prenom) ?></a>
        <button type="submit">Sortir</button>
    </form>
    <?php } ?>
</header>
<main class="<?= empty($pleinePage) ? 'contenu' : '' ?>">
    <?php if (empty($pleinePage)) { ?>
        <h1><?= e($titre) ?></h1>
        <?php if (!empty($sousTitre)) { ?>
            <p class="sous-titre"><?= e($sousTitre) ?></p>
        <?php } ?>
    <?php } ?>
    <?php if ($message) { ?>
        <p class="message message-<?= e($message['type']) ?>" role="status"><?= e($message['texte']) ?></p>
    <?php } ?>
<?php } ?>
