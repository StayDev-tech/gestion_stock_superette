<?php // Les lignes d'un carnet, pour carnet.php et mon_carnet.php. Utilise $lignes. ?>
<ul class="lignes-carnet">
    <?php foreach ($lignes as $ligne) { ?>
        <li class="<?= $ligne['montant'] < 0 ? 'paiement' : '' ?> <?= $ligne['annulee'] ? 'annulee' : '' ?>">
            <span class="photo"><?= $ligne['code_produit'] !== null ? photo($ligne) : '' ?></span>
            <span class="texte">
                <b><?= e($ligne['libelle']) ?></b>
                <small>
                    <?= quand($ligne['date_ligne']) ?><?= estClient() ? '' : ', noté par ' . e($ligne['login']) ?><?= $ligne['annulee'] ? ', annulé' : '' ?>
                </small>
            </span>
            <strong><?= montant($ligne['montant']) ?></strong>
            <?php if (estGerant() && !$ligne['annulee']) { ?>
                <form class="supprimer" action="annuler_ligne.php" method="post"
                      data-question="Annuler cette ligne ?" data-bouton="Oui, annuler"
                      data-detail="<?= e($ligne['libelle']) ?>, <?= montant($ligne['montant']) ?>.<?= $ligne['code_produit'] !== null ? ' Le produit reviendra en rayon.' : '' ?>">
                    <?= champJeton() ?>
                    <input type="hidden" name="ligne" value="<?= $ligne['id'] ?>">
                    <button class="bouton-lien" type="submit" aria-label="Annuler <?= e($ligne['libelle']) ?>">Annuler</button>
                </form>
            <?php } ?>
        </li>
    <?php } ?>
</ul>
