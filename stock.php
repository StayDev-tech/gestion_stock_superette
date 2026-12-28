<?php
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';
require_once 'includes/produits.php';
exigerEquipe($pdo);

$terme = choixAdresse('recherche');
$rayon = isset(RAYONS[choixAdresse('rayon')]) ? choixAdresse('rayon') : '';
$filtre = isset($_GET['a_commander']);

// Étal (photos) ou liste (tableau) : on retient le choix pour les pages suivantes
if (in_array(choixAdresse('vue'), ['etal', 'liste'], true)) {
    $_SESSION['vue'] = choixAdresse('vue');
}
$vue = $_SESSION['vue'] ?? 'etal';

$tous = chercherProduits($pdo);
$valeur = 0;
foreach ($tous as $produit) {
    $valeur += $produit['prix'] * $produit['quantite'];
}

// Les produits épuisés d'abord, puis ceux sous le minimum
$aCommander = array_filter($tous, fn($produit) => etatStock($produit) !== 'ok');
usort($aCommander, fn($a, $b) => etatStock($b) <=> etatStock($a));

$produits = $filtre ? $aCommander : chercherProduits($pdo, $terme, $rayon);

// Garde le rayon ou la recherche quand on passe de l'étal à la liste
function lienVue(string $vue): string
{
    $garder = array_intersect_key($_GET, ['rayon' => 1, 'recherche' => 1, 'a_commander' => 1]);
    return 'stock.php?' . http_build_query(['vue' => $vue] + $garder);
}

function quantiteEnRayon(array $produit): string
{
    return match (etatStock($produit)) {
        'rupture' => 'épuisé',
        'bas' => 'reste ' . quantite($produit['quantite'], $produit['unite']),
        default => quantite($produit['quantite'], $produit['unite']),
    };
}

$nombre = count($produits);
$titre = match (true) {
    $filtre => 'À commander',
    $terme !== '' => "Recherche : $terme",
    $rayon !== '' => RAYONS[$rayon],
    default => 'Rayons',
};
$pleinePage = true;
require 'includes/entete.php';
?>
<h1 class="lecteur"><?= e($titre) ?></h1>
<?php
$pageRayons = 'stock.php';
require 'includes/barre_rayons.php';
?>

<?php if ($terme !== '' || $filtre) { ?>
    <p class="resultat">
        <?php if ($filtre) { ?>
            <strong><?= $nombre ?></strong> <?= $nombre > 1 ? 'produits' : 'produit' ?> à commander.
        <?php } else { ?>
            <strong><?= $nombre ?></strong> <?= $nombre > 1 ? 'produits' : 'produit' ?> pour « <?= e($terme) ?> ».
        <?php } ?>
        <a href="stock.php">Revoir tout le magasin</a>
    </p>
<?php } ?>

<div class="magasin">
    <div class="<?= $vue ?>">
        <?php if (!$produits) { ?>
            <p class="vide">
                <?php if ($terme !== '') { ?>
                    Rien à ce nom. Vérifie l’orthographe, ou cherche avec le code.
                <?php } elseif ($filtre) { ?>
                    Rien à commander : tout est au-dessus du minimum.
                <?php } else { ?>
                    Ce rayon est vide.
                    <?php if (estGerant()) { ?><a href="ajouter.php">Y mettre un produit</a><?php } ?>
                <?php } ?>
            </p>
        <?php } ?>

        <?php foreach (rangerParRayon($produits) as $cle => $liste) { ?>
            <h2><?= RAYONS[$cle] ?> <small><?= count($liste) ?> <?= count($liste) > 1 ? 'produits' : 'produit' ?></small></h2>
            <?php if ($vue === 'etal') { ?>
                <div class="grille">
                    <?php foreach ($liste as $produit) { ?>
                        <a class="produit <?= etatStock($produit) ?>" href="mouvement.php?code=<?= urlencode($produit['code']) ?>">
                            <span class="photo"><?= photo($produit) ?></span>
                            <span class="prix"><?= nombre($produit['prix']) ?> <small>F <?= UNITES[$produit['unite']]['le'] ?></small></span>
                            <span class="nom"><b><?= e($produit['designation']) ?></b> <span class="reste"><?= quantiteEnRayon($produit) ?></span></span>
                        </a>
                    <?php } ?>
                </div>
            <?php } else { ?>
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Produit</th>
                            <th scope="col" class="nombre prix">Prix</th>
                            <th scope="col" class="nombre">En rayon</th>
                            <th scope="col" class="nombre minimum">Minimum</th>
                            <th scope="col" class="nombre"><span class="lecteur">Action</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($liste as $produit) {
                            $code = urlencode($produit['code']); ?>
                            <tr class="<?= etatStock($produit) ?>">
                                <th scope="row">
                                    <div class="article">
                                        <span class="photo"><?= photo($produit) ?></span>
                                        <span><b><?= e($produit['designation']) ?></b> <small><?= e($produit['code']) ?></small></span>
                                    </div>
                                </th>
                                <td class="nombre prix"><?= prix($produit['prix']) ?> <?= UNITES[$produit['unite']]['le'] ?></td>
                                <td class="nombre"><span class="reste"><?= quantiteEnRayon($produit) ?></span></td>
                                <td class="nombre minimum"><?= quantite($produit['minimum'], $produit['unite']) ?></td>
                                <td class="nombre action">
                                    <a href="mouvement.php?code=<?= $code ?>" aria-label="Vendu ou reçu : <?= e($produit['designation']) ?>">Vendu ou reçu</a>
                                    <?php if (estGerant()) { ?>
                                        <a href="modifier.php?code=<?= $code ?>" aria-label="Modifier <?= e($produit['designation']) ?>">Modifier</a>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            <?php } ?>
        <?php } ?>
    </div>

    <?php if ($vue === 'etal') { ?>
        <aside>
            <section>
                <h2>À commander</h2>
                <?php foreach (array_slice($aCommander, 0, 5) as $produit) { ?>
                    <p class="ligne">
                        <b><?= e($produit['designation']) ?></b>
                        <strong><?= $produit['quantite'] > 0 ? quantite($produit['quantite'], $produit['unite']) : 'épuisé' ?></strong>
                        <small>Minimum <?= quantite($produit['minimum'], $produit['unite']) ?></small>
                    </p>
                <?php } ?>
                <?php if ($aCommander) { ?>
                    <a class="bouton" href="stock.php?a_commander&amp;vue=liste">Voir la liste à commander</a>
                <?php } else { ?>
                    <p class="aide">Rien pour le moment.</p>
                <?php } ?>
            </section>
            <section>
                <h2>Aujourd’hui</h2>
                <?php $mouvements = mouvementsDuJour($pdo, 5); ?>
                <?php foreach ($mouvements as $mouvement) { ?>
                    <p class="ligne">
                        <b><?= e($mouvement['designation']) ?></b>
                        <strong><?= variation($mouvement) ?></strong>
                        <small><?= heure($mouvement['date_mouvement']) ?>, <?= e(mb_strtolower($mouvement['motif'])) ?>, <?= e($mouvement['login']) ?></small>
                    </p>
                <?php } ?>
                <?php if (!$mouvements) { ?>
                    <p class="aide">Rien de vendu ni de reçu pour l’instant.</p>
                <?php } ?>
            </section>
            <section>
                <h2><?= prix($valeur) ?></h2>
                <p class="aide">C’est ce que valent les <?= count($tous) ?> produits en rayon.</p>
            </section>
        </aside>
    <?php } ?>
</div>
<?php require 'includes/pied.php'; ?>
