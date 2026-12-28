<?php
// Les rayons vus par un visiteur ou un client : les prix, ce qui est disponible et le panier,
// jamais les quantités exactes. L'équipe, elle, travaille sur stock.php.
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';
require_once 'includes/produits.php';
require_once 'includes/carnet.php';
require_once 'includes/commandes.php';

if (isset($_SESSION['login'])) {
    exigerConnexion($pdo);
    if (!estClient()) {
        rediriger('stock.php');
    }
}

$terme = choixAdresse('recherche');
$rayon = isset(RAYONS[choixAdresse('rayon')]) ? choixAdresse('rayon') : '';
$produits = chercherProduits($pdo, $terme, $rayon);
$nombre = count($produits);
$panier = lignesPanier($pdo);
$monCarnet = estClient() ? monCarnet($pdo) : null;
$jeDois = $monCarnet ? solde(lignesCarnet($pdo, $monCarnet['id'])) : 0;

$titre = $rayon !== '' ? RAYONS[$rayon] : 'Les rayons';
$pleinePage = true;
require 'includes/entete.php';
?>
<h1 class="lecteur"><?= e($titre) ?></h1>
<?php
$pageRayons = 'rayons.php';
require 'includes/barre_rayons.php';
?>

<?php if ($terme !== '') { ?>
    <p class="resultat">
        <strong><?= $nombre ?></strong> <?= $nombre > 1 ? 'produits' : 'produit' ?> pour « <?= e($terme) ?> ».
        <a href="rayons.php">Revoir tout le magasin</a>
    </p>
<?php } ?>

<div class="magasin">
    <div class="etal">
        <?php if (!$produits) { ?>
            <p class="vide"><?= $terme !== '' ? 'On n’a rien à ce nom. Essaie un autre mot.' : 'Ce rayon est vide pour le moment.' ?></p>
        <?php } ?>
        <?php foreach (rangerParRayon($produits) as $cle => $liste) { ?>
            <h2><?= RAYONS[$cle] ?> <small><?= count($liste) ?> <?= count($liste) > 1 ? 'produits' : 'produit' ?></small></h2>
            <div class="grille">
                <?php foreach ($liste as $produit) {
                    $epuise = etatStock($produit) === 'rupture'; ?>
                    <div class="produit <?= $epuise ? 'rupture' : '' ?>" id="p-<?= e($produit['code']) ?>">
                        <span class="photo"><?= photo($produit) ?></span>
                        <span class="prix"><?= nombre($produit['prix']) ?> <small>F <?= UNITES[$produit['unite']]['le'] ?></small></span>
                        <span class="nom">
                            <b><?= e($produit['designation']) ?></b>
                            <span class="<?= $epuise ? 'reste' : 'disponible' ?>"><?= $epuise ? 'bientôt de retour' : 'en rayon' ?></span>
                        </span>
                        <?php if (!$epuise) { ?>
                            <form class="ajouter" action="panier.php" method="post">
                                <?= champJeton() ?>
                                <input type="hidden" name="code" value="<?= e($produit['code']) ?>">
                                <input type="hidden" name="rayon" value="<?= $rayon ?>">
                                <input type="hidden" name="recherche" value="<?= e($terme) ?>">
                                <button class="bouton bouton-simple" name="action" value="ajouter" aria-label="Ajouter au panier : <?= e($produit['designation']) ?>">Ajouter</button>
                                <?php if (isset($panier[$produit['code']])) { ?>
                                    <a href="panier.php"><?= quantite($panier[$produit['code']]['voulu'], $produit['unite']) ?> au panier</a>
                                <?php } ?>
                            </form>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
    <aside>
        <section class="mon-panier">
            <h2>Ton panier</h2>
            <?php if (!$panier) { ?>
                <p>Choisis ici, on te met tout de côté. Tu viens chercher et tu paies au magasin.</p>
            <?php } else { ?>
                <?php foreach ($panier as $ligne) { ?>
                    <p class="ligne">
                        <b><?= e($ligne['designation']) ?></b>
                        <strong><?= montant($ligne['montant']) ?></strong>
                        <small><?= quantite($ligne['voulu'], $ligne['unite']) ?></small>
                    </p>
                <?php } ?>
                <p class="total"><span>Total</span> <b><?= montant(array_sum(array_column($panier, 'montant'))) ?></b></p>
                <a class="bouton bouton-rouge" href="panier.php">Choisir l’heure et commander</a>
            <?php } ?>
        </section>
        <section class="mon-carnet">
            <?php if (estClient()) { ?>
                <h2>Ton carnet</h2>
                <strong><?= montant($jeDois) ?></strong>
                <p><?= $jeDois > 0 ? 'C’est ce que tu dois au magasin.' : 'Rien à régler.' ?></p>
                <a class="bouton" href="mon_carnet.php">Ouvrir mon carnet</a>
            <?php } else { ?>
                <h2>Tu passes souvent ?</h2>
                <p>Avec un compte, tu commandes et tu suis ton carnet de crédit depuis ton téléphone.</p>
                <a class="bouton" href="inscription.php">Créer mon compte</a>
            <?php } ?>
        </section>
    </aside>
</div>
<?php require 'includes/pied.php'; ?>
