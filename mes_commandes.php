<?php
// Les commandes du client connecté, et seulement les siennes.
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';
require_once 'includes/produits.php';
require_once 'includes/carnet.php';
require_once 'includes/commandes.php';
exigerConnexion($pdo);
if (!estClient()) {
    rediriger('precommandes.php');
}

$client = monCarnet($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $erreur = jetonValide() && $client
        ? annulerCommande($pdo, (int) champ('commande'), $client['id'])
        : 'La page a expiré. Réessaie.';
    definirMessage($erreur ?? 'Ta commande est annulée.', $erreur ? 'erreur' : 'succes');
    rediriger('mes_commandes.php');
}

$commandes = $client ? commandesDuClient($pdo, $client['id']) : [];

$titre = 'Mes commandes';
$pleinePage = true;
require 'includes/entete.php';
?>
<section class="compte seul">
    <h1>Mes commandes</h1>
    <?php if (!$commandes) { ?>
        <p class="sous-titre">Tu n’as encore rien commandé.</p>
        <p><a class="bouton bouton-rouge" href="rayons.php">Voir les rayons</a></p>
    <?php } ?>
    <?php foreach ($commandes as $commande) { ?>
        <article class="commande <?= $commande['etat'] ?>">
            <header>
                <h2><?= ETATS[$commande['etat']] ?></h2>
                <p>
                    Commande n° <?= $commande['id'] ?><?= match ($commande['etat']) {
                        'attente' => ', tu passes ' . passage($commande['passage']) . '.',
                        'prete' => ', on t’attend ' . passage($commande['passage']) . '.',
                        'remise' => $commande['paiement'] === 'carnet' ? ', mise sur ton carnet.' : ', payée en espèces.',
                        default => '. Tu n’as rien à payer.',
                    } ?>
                </p>
            </header>
            <?php require 'includes/lignes_commande.php'; ?>
            <?php if ($commande['etat'] === 'attente') { ?>
                <form class="supprimer" method="post" data-question="Annuler ta commande ?" data-bouton="Oui, annuler"
                      data-detail="Les produits retournent en rayon, et quelqu’un d’autre pourra les prendre.">
                    <?= champJeton() ?>
                    <input type="hidden" name="commande" value="<?= $commande['id'] ?>">
                    <button class="bouton-lien" type="submit">Annuler ma commande</button>
                </form>
            <?php } ?>
        </article>
    <?php } ?>
</section>
<?php
require 'includes/confirmation.php';
require 'includes/pied.php';
