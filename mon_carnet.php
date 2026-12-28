<?php
// Le carnet vu par le client : seulement le sien, et rien à modifier.
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';
require_once 'includes/produits.php';
require_once 'includes/carnet.php';
exigerConnexion($pdo);
if (!estClient()) {
    rediriger('carnet.php');
}

$client = monCarnet($pdo);
$lignes = $client ? lignesCarnet($pdo, $client['id']) : [];
$solde = solde($lignes);
$depuis = detteDepuis($lignes);
$ouvert = $client && ($client['limite'] > 0 || $lignes);

$titre = 'Mon carnet';
$pleinePage = true;
require 'includes/entete.php';
?>
<section class="compte seul">
    <div class="tete">
        <div>
            <h1>Mon carnet</h1>
            <p class="sous-titre">
                <?php if (!$ouvert) { ?>
                    Il n’est pas encore ouvert. Demande-le au magasin la prochaine fois que tu passes.
                <?php } elseif ($solde > 0) { ?>
                    À régler, <?= depuis($depuis) ?>. Tu peux encore prendre <?= montant(max(0, $client['limite'] - $solde)) ?>.
                <?php } else { ?>
                    Tu ne dois rien. Tu peux prendre jusqu’à <?= montant($client['limite']) ?>.
                <?php } ?>
            </p>
        </div>
        <strong class="doit <?= $solde > 0 ? '' : 'regle' ?>"><?= montant($solde) ?></strong>
    </div>
    <?php if ($lignes) {
        require 'includes/lignes_carnet.php';
        ?>
        <p class="aide">Une ligne te semble fausse ? Dis-le au magasin, on la corrige avec toi.</p>
    <?php } ?>
</section>
<?php require 'includes/pied.php'; ?>
