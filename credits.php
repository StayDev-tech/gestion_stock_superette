<?php
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';

$titre = 'Crédits des photos';
$sousTitre = 'Merci aux personnes qui partagent leurs photos. Elles ont été recadrées pour le site.';
require 'includes/entete.php';
?>
<ul class="credits">
    <?php foreach (require 'includes/liste_credits.php' as $fichier => [$nom, $auteur, $licence, $page]) { ?>
        <li>
            <img src="photos/<?= e($fichier) ?>" alt="" loading="lazy">
            <span><a href="<?= e($page) ?>"><?= e($nom) ?></a> <small><?= e($auteur) ?>, <?= e($licence) ?></small></span>
        </li>
    <?php } ?>
</ul>
<?php require 'includes/pied.php'; ?>
