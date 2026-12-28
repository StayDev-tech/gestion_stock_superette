<?php // Les produits d'une commande, pour mes_commandes.php et precommandes.php. Utilise $commande. ?>
<ul class="produits-commande">
    <?php foreach ($commande['lignes'] as $ligne) { ?>
        <li>
            <span class="photo"><?= photo($ligne + ['designation' => $ligne['libelle']]) ?></span>
            <b><?= e($ligne['libelle']) ?></b>
            <span><?= montant($ligne['montant']) ?></span>
        </li>
    <?php } ?>
    <li class="total"><b>Total</b> <strong><?= montant($commande['total']) ?></strong></li>
</ul>
