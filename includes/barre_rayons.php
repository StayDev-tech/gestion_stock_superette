<?php // Barre noire : rayons et recherche. Utilise $pageRayons, $rayon et $terme. Sur stock.php, $vue ajoute « Étal | Liste ». ?>
<div class="outils">
    <nav class="rayons" aria-label="Rayons">
        <a href="<?= $pageRayons ?>" <?= $rayon === '' && $terme === '' && empty($filtre) ? 'aria-current="page"' : '' ?>>Tout le magasin</a>
        <?php foreach (RAYONS as $cle => $nom) { ?>
            <a href="<?= $pageRayons ?>?rayon=<?= $cle ?>" <?= $cle === $rayon ? 'aria-current="page"' : '' ?>><?= $nom ?></a>
        <?php } ?>
    </nav>
    <form action="<?= $pageRayons ?>" method="get" role="search">
        <input type="search" name="recherche" aria-label="Chercher un produit" placeholder="Chercher un produit" value="<?= e($terme) ?>">
    </form>
    <?php if (isset($vue)) { ?>
        <div class="vue">
            <a href="<?= e(lienVue('etal')) ?>" <?= $vue === 'etal' ? 'aria-current="true"' : '' ?>>Étal</a>
            <a href="<?= e(lienVue('liste')) ?>" <?= $vue === 'liste' ? 'aria-current="true"' : '' ?>>Liste</a>
        </div>
    <?php } ?>
</div>
