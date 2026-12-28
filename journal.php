<?php
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';
require_once 'includes/produits.php';
exigerEquipe($pdo);

const PAR_PAGE = 30;

$total = (int) $pdo->query('SELECT COUNT(*) FROM mouvement')->fetchColumn();
$pages = max(1, (int) ceil($total / PAR_PAGE));
$page = min($pages, max(1, (int) choixAdresse('page')));
$mouvements = derniersMouvements($pdo, PAR_PAGE, ($page - 1) * PAR_PAGE);

$titre = 'Journal';
$sousTitre = 'Tout ce qui est entré et sorti du magasin, du plus récent au plus ancien.';
require 'includes/entete.php';
?>
<div class="liste">
    <?php if (!$mouvements) { ?>
        <p class="vide">Rien n’a encore été noté.</p>
    <?php } else { ?>
        <table class="journal">
            <thead>
                <tr>
                    <th scope="col">Quand</th>
                    <th scope="col">Produit</th>
                    <th scope="col">Quoi</th>
                    <th scope="col" class="nombre">Nombre</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($mouvements as $mouvement) { ?>
                    <tr>
                        <td><?= quand($mouvement['date_mouvement']) ?></td>
                        <td><a href="produit.php?code=<?= urlencode($mouvement['code_produit']) ?>"><b><?= e($mouvement['designation']) ?></b></a></td>
                        <td><?= e($mouvement['motif']) ?> <small><?= e($mouvement['login']) ?></small></td>
                        <td class="nombre"><b class="<?= $mouvement['quantite'] > 0 ? 'plus' : '' ?>"><?= variation($mouvement) ?></b></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
        <?php if ($pages > 1) { ?>
            <nav class="pages" aria-label="Pages du journal">
                <?php if ($page > 1) { ?><a href="journal.php?page=<?= $page - 1 ?>">Plus récent</a><?php } ?>
                <span>Page <?= $page ?> sur <?= $pages ?></span>
                <?php if ($page < $pages) { ?><a href="journal.php?page=<?= $page + 1 ?>">Plus ancien</a><?php } ?>
            </nav>
        <?php } ?>
    <?php } ?>
</div>
<?php require 'includes/pied.php'; ?>
