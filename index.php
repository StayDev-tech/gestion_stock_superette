<?php
require_once 'includes/session.php';
require_once 'includes/produits.php';

// Une personne déjà connectée va directement à sa page
if (isset($_SESSION['login'])) {
    rediriger(pageEntree());
}

// La photo qui représente chaque rayon
const PHOTOS_RAYONS = [
    'legumes' => 'plantain.jpg',
    'epicerie' => 'haricot.jpg',
    'boissons' => 'bissap.jpg',
    'hygiene' => 'savon.jpg',
    'maison' => 'eponge.jpg',
];

$titre = 'Bienvenue';
$pleinePage = true;
require 'includes/entete.php';
?>
<section class="moitie">
    <div class="bienvenue">
        <h1>Bienvenue<br>chez <span class="stay"><?= NOM_SITE ?></span></h1>
        <p>Ta supérette du quartier Essos. Choisis depuis chez toi, on te met tout de côté, et tu passes le chercher quand tu veux.</p>
        <div class="boutons">
            <a class="bouton bouton-rouge" href="rayons.php">Voir les rayons</a>
            <a class="bouton bouton-simple" href="inscription.php">Créer mon compte</a>
        </div>
    </div>
    <div class="image"><img src="photos/entree.jpg" alt=""></div>
</section>

<div class="titre-rayons">
    <h2>Dans nos rayons</h2>
    <a href="rayons.php">Tout le magasin</a>
</div>
<div class="entrees">
    <?php foreach (RAYONS as $cle => $nom) { ?>
        <a href="rayons.php?rayon=<?= $cle ?>"><img src="photos/<?= PHOTOS_RAYONS[$cle] ?>" alt=""><span><?= $nom ?></span></a>
    <?php } ?>
</div>

<section class="credit" id="carnet">
    <div class="texte">
        <h2>Tu prends aujourd’hui, tu paies à la fin du mois.</h2>
        <p>Chez <?= NOM_SITE ?>, le carnet de crédit existe toujours. Avec ton compte, tu vois ce que tu as pris, ce que tu as payé et ce qu’il te reste à régler.</p>
        <a class="bouton" href="inscription.php">Ouvrir mon compte</a>
    </div>
    <div class="page-carnet">
        <p class="total"><span>Exemple : Maman Solange doit</span> <b>9 300 F</b></p>
        <p class="ligne"><b>Riz parfumé, 10 kilos</b><strong>7 500 F</strong><small>Lundi</small></p>
        <p class="ligne"><b>Huile de palme, 2 bouteilles</b><strong>2 400 F</strong><small>Lundi</small></p>
        <p class="ligne"><b>Payé en espèces</b><strong>−5 000 F</strong><small>Samedi</small></p>
        <p class="ligne"><b>Œufs, 2 plateaux</b><strong>4 400 F</strong><small>Mercredi</small></p>
    </div>
</section>
<?php require 'includes/pied.php'; ?>
