<?php
// Les précommandes à préparer et à remettre. Pour l'équipe.
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';
require_once 'includes/produits.php';
require_once 'includes/carnet.php';
require_once 'includes/commandes.php';
exigerEquipe($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) champ('commande');
    [$erreur, $texte] = match (jetonValide() ? champ('action') : '') {
        'prete' => [marquerPrete($pdo, $id), "La commande n° $id est prête. Le client le voit sur son compte."],
        'especes' => [remettreCommande($pdo, $id, 'especes'), "La commande n° $id est payée et remise."],
        'carnet' => [remettreCommande($pdo, $id, 'carnet'), "La commande n° $id est remise, et notée sur le carnet."],
        'annuler' => [annulerCommande($pdo, $id), "La commande n° $id est annulée. Les produits sont de retour en rayon."],
        default => ['La page a expiré. Réessaie.', ''],
    };
    definirMessage($erreur ?? $texte, $erreur ? 'erreur' : 'succes');
    rediriger('precommandes.php');
}

$enCours = commandesEnCours($pdo);
$colonnes = [
    'attente' => ['À préparer', 'Rien à préparer pour le moment.'],
    'prete' => ['Prêtes, à remettre', 'Aucune commande n’attend son client.'],
];
$terminees = commandesTerminees($pdo);

$titre = 'Précommandes';
$pleinePage = true;
require 'includes/entete.php';
?>
<h1 class="lecteur">Précommandes</h1>
<div class="preparation">
    <?php foreach ($colonnes as $etat => [$nomColonne, $vide]) {
        $liste = array_filter($enCours, fn($commande) => $commande['etat'] === $etat); ?>
        <section>
            <h2><?= $nomColonne ?> <small><?= count($liste) ?: '' ?></small></h2>
            <?php if (!$liste) { ?>
                <p class="aide"><?= $vide ?></p>
            <?php } ?>
            <?php foreach ($liste as $commande) {
                $enRetard = strtotime($commande['passage']) < strtotime('-1 hour'); ?>
                <article class="commande <?= $etat ?>">
                    <header>
                        <h3><?= e($commande['nom']) ?></h3>
                        <p>
                            <span class="<?= $enRetard ? 'retard' : '' ?>">Passe <?= passage($commande['passage']) ?></span>
                            <small>Commande n° <?= $commande['id'] ?></small>
                        </p>
                    </header>
                    <?php require 'includes/lignes_commande.php'; ?>
                    <div class="boutons">
                        <form method="post" class="boutons">
                            <?= champJeton() ?>
                            <input type="hidden" name="commande" value="<?= $commande['id'] ?>">
                            <?php if ($etat === 'attente') { ?>
                                <button class="bouton bouton-vert" name="action" value="prete">Elle est prête</button>
                            <?php } else { ?>
                                <button class="bouton bouton-vert" name="action" value="especes">Payée en espèces</button>
                                <?php if ($commande['limite'] > 0) { ?>
                                    <button class="bouton" name="action" value="carnet">Mettre au carnet</button>
                                <?php } ?>
                            <?php } ?>
                        </form>
                        <form method="post" class="supprimer" data-question="Annuler la commande n° <?= $commande['id'] ?> ?" data-bouton="Oui, annuler"
                              data-detail="Les produits de <?= e($commande['nom']) ?> retournent en rayon.">
                            <?= champJeton() ?>
                            <input type="hidden" name="commande" value="<?= $commande['id'] ?>">
                            <input type="hidden" name="action" value="annuler">
                            <button class="bouton-lien" type="submit" aria-label="Annuler la commande n° <?= $commande['id'] ?>">Annuler</button>
                        </form>
                    </div>
                </article>
            <?php } ?>
        </section>
    <?php } ?>
</div>
<?php if ($terminees) { ?>
    <section class="terminees">
        <h2>Terminées</h2>
        <table>
            <thead>
                <tr>
                    <th scope="col">Client</th>
                    <th scope="col">Commande</th>
                    <th scope="col">Fin</th>
                    <th scope="col" class="nombre">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($terminees as $commande) { ?>
                    <tr>
                        <td><b><?= e($commande['nom']) ?></b> <small>n° <?= $commande['id'] ?></small></td>
                        <td><?= e(implode(' ; ', array_column($commande['lignes'], 'libelle'))) ?></td>
                        <td><?= match (true) {
                            $commande['etat'] === 'annulee' => 'Annulée',
                            $commande['paiement'] === 'carnet' => 'Mise au carnet',
                            default => 'Payée en espèces',
                        } ?></td>
                        <td class="nombre"><?= montant($commande['total']) ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </section>
<?php } ?>
<?php
require 'includes/confirmation.php';
require 'includes/pied.php';
