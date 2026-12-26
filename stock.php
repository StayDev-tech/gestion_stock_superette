<?php
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';
require_once 'includes/produits.php';
exigerConnexion($pdo);

const ETATS = ['ok' => 'En stock', 'bas' => 'Stock bas', 'rupture' => 'Rupture'];

$tous = chercherProduits($pdo);
$valeur = 0;
foreach ($tous as $produit) {
    $valeur += $produit['prix'] * $produit['quantite'];
}

// Les ruptures d'abord, puis les stocks bas
$aCommander = array_filter($tous, fn($produit) => etatStock($produit) !== 'ok');
usort($aCommander, fn($a, $b) => etatStock($b) <=> etatStock($a));

$terme = is_string($_GET['recherche'] ?? null) ? trim($_GET['recherche']) : '';
$filtre = isset($_GET['a_commander']);
$produits = match (true) {
    $terme !== '' => chercherProduits($pdo, $terme),
    $filtre => $aCommander,
    default => $tous,
};

$nombre = count($tous);
$nombreACommander = count($aCommander);
$resultats = count($produits);

$titre = $filtre && $terme === '' ? 'À commander' : 'Stock';
$sousTitre = $terme !== ''
    ? $resultats . ($resultats > 1 ? ' résultats' : ' résultat') . " pour « $terme »"
    : $nombre . ($nombre > 1 ? ' produits, ' : ' produit, ') . prix($valeur) . ' en rayon';
$boutonAjouter = estGerant();
require 'includes/entete.php';
?>
<?php if ($aCommander && !$filtre && $terme === '') { ?>
    <section class="a-commander">
        <h2>À commander</h2>
        <div class="etiquettes">
            <?php foreach (array_slice($aCommander, 0, 3) as $produit) {
                $etat = etatStock($produit); ?>
                <a class="etiquette <?= $etat ?>" href="mouvement.php?code=<?= urlencode($produit['code']) ?>">
                    <span><?= e($produit['designation']) ?></span>
                    <span><?= ETATS[$etat] ?></span>
                    <strong><?= quantite($produit['quantite'], $produit['unite']) ?></strong>
                    <span>minimum <?= quantite($produit['minimum'], $produit['unite']) ?></span>
                </a>
            <?php } ?>
        </div>
        <?php if ($nombreACommander > 3) { ?>
            <a class="tout-voir" href="stock.php?a_commander">Voir les <?= $nombreACommander ?> produits à commander</a>
        <?php } ?>
        <?php // Sur téléphone, un résumé remplace les étiquettes ?>
        <a class="resume" href="stock.php?a_commander">
            <strong><?= $nombreACommander ?></strong>
            <span><?= $nombreACommander > 1 ? 'produits' : 'produit' ?> à commander</span>
            <u>Voir</u>
        </a>
    </section>
<?php } ?>

<a class="bouton noter" href="mouvement.php">Noter une entrée ou une sortie</a>

<div class="carte liste">
    <form class="recherche" method="get" role="search">
        <label for="recherche">Rechercher un produit</label>
        <div>
            <input type="search" id="recherche" name="recherche" placeholder="Nom ou code" value="<?= e($terme) ?>">
            <button class="bouton bouton-simple" type="submit">Rechercher</button>
            <?php if ($terme !== '' || $filtre) { ?>
                <a href="stock.php">Tout afficher</a>
            <?php } ?>
        </div>
    </form>

    <?php if (!$produits) { ?>
        <div class="vide">
            <?php if ($terme !== '') { ?>
                <p>Aucun produit trouvé</p>
                <p>Vérifie l’orthographe ou essaie avec le code.</p>
            <?php } elseif ($filtre) { ?>
                <p>Rien à commander</p>
                <p>Tous les produits sont au-dessus de leur minimum.</p>
            <?php } else { ?>
                <p>Le stock est vide</p>
                <p><?= estGerant() ? 'Commence par ajouter un produit.' : 'Le gérant n’a pas encore ajouté de produit.' ?></p>
            <?php } ?>
        </div>
    <?php } else { ?>
        <table class="produits">
            <thead>
                <tr>
                    <th scope="col">Produit</th>
                    <th scope="col" class="nombre">Prix</th>
                    <th scope="col" class="nombre">Quantité</th>
                    <th scope="col" class="nombre">Minimum</th>
                    <th scope="col">État</th>
                    <th scope="col" class="nombre">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($produits as $produit) {
                    $etat = etatStock($produit);
                    $code = urlencode($produit['code']); ?>
                    <tr>
                        <th scope="row" class="nom">
                            <?php if (estGerant()) { ?>
                                <a href="modifier.php?code=<?= $code ?>"><?= e($produit['designation']) ?></a>
                            <?php } else { ?>
                                <strong><?= e($produit['designation']) ?></strong>
                            <?php } ?>
                            <small><?= e($produit['code']) ?></small>
                        </th>
                        <td class="nombre prix"><?= prixProduit($produit) ?></td>
                        <td class="nombre quantite"><strong><?= quantiteLongue($produit['quantite'], $produit['unite']) ?></strong></td>
                        <td class="nombre minimum"><?= quantite($produit['minimum'], $produit['unite']) ?></td>
                        <td class="etat"><span class="<?= $etat ?>"><?= ETATS[$etat] ?></span></td>
                        <td class="nombre action">
                            <a href="mouvement.php?code=<?= $code ?>" aria-label="Entrée ou sortie : <?= e($produit['designation']) ?>">Entrée ou sortie</a>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    <?php } ?>
</div>
<?php require 'includes/pied.php'; ?>
