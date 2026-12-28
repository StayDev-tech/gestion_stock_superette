<?php
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';
require_once 'includes/produits.php';
require_once 'includes/carnet.php';
exigerEquipe($pdo);

$idChoisi = (int) choixAdresse('client');
$somme = '';
$codeProduit = '';
$quantite = '1';
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = champ('action');
    $somme = champ('somme');
    $codeProduit = champ('code');
    $quantite = $action === 'achat' ? champ('quantite') : '1';

    if (!jetonValide()) {
        $erreur = 'La page a expiré. Réessaie.';
    } elseif ($action === 'paiement') {
        $erreur = noterPaiement($pdo, $idChoisi, $somme);
    } elseif ($action === 'achat') {
        $produit = trouverProduit($pdo, $codeProduit);
        $valeur = $produit ? lireNombre($quantite, UNITES[$produit['unite']]['decimales']) : null;
        $erreur = match (true) {
            !$produit => 'Choisis un produit dans la liste.',
            $valeur === null => 'La quantité ' . erreurQuantite($produit['unite']),
            default => acheterACredit($pdo, $idChoisi, $produit, $valeur),
        };
    } else {
        $erreur = 'Choisis un achat ou un paiement.';
    }

    if (!$erreur) {
        definirMessage($action === 'paiement' ? 'Le paiement est noté.' : 'L’achat est sur le carnet, et le produit est sorti du rayon.');
        rediriger("carnet.php?client=$idChoisi");
    }
}

$clients = listeClients($pdo);
$aRecevoir = array_sum(array_column($clients, 'solde'));
$nombre = count($clients);

// Sans choix, on ouvre le premier carnet : celui qui doit le plus
$choisi = null;
foreach ($clients as $client) {
    if ($client['id'] === $idChoisi) {
        $choisi = $client;
    }
}
$ouvertParDefaut = $choisi === null;
$choisi ??= $clients[0] ?? null;
$lignes = $choisi ? lignesCarnet($pdo, $choisi['id']) : [];

$titre = 'Carnet de crédit';
$pleinePage = true;
require 'includes/entete.php';
?>
<div class="carnet <?= $ouvertParDefaut ? '' : 'un-client' ?>">
    <section class="gens">
        <h1>Carnet de crédit</h1>
        <p class="sous-titre"><?= $nombre ?> <?= $nombre > 1 ? 'clients' : 'client' ?>, <?= montant($aRecevoir) ?> à recevoir</p>
        <?php if (estGerant()) { ?>
            <p><a class="bouton" href="client.php">Nouveau client</a></p>
        <?php } ?>
        <?php foreach ($clients as $client) {
            $vieux = $client['depuis'] && strtotime($client['depuis']) < strtotime('-30 days'); ?>
            <a class="personne <?= $vieux ? 'vieux' : '' ?>" href="carnet.php?client=<?= $client['id'] ?>" <?= $client['id'] === $choisi['id'] ? 'aria-current="true"' : '' ?>>
                <b><?= e($client['nom']) ?></b>
                <strong><?= montant($client['solde']) ?></strong>
                <small><?= match (true) {
                    $client['depuis'] !== null => 'doit ' . depuis($client['depuis']),
                    (int) $client['limite'] === 0 => 'carnet pas encore ouvert',
                    default => 'ne doit rien',
                } ?></small>
            </a>
        <?php } ?>
    </section>

    <?php if (!$choisi) { ?>
        <p class="vide">Aucun client pour l’instant.</p>
    <?php } else { ?>
        <section class="compte">
            <a class="tous" href="carnet.php">Tous les clients</a>
            <div class="tete">
                <div>
                    <h2><?= e($choisi['nom']) ?></h2>
                    <p class="sous-titre">
                        <?= $choisi['limite'] > 0 ? 'Crédit maximum : ' . montant($choisi['limite']) . '.' : 'Son carnet n’est pas encore ouvert.' ?>
                        <?php if (estGerant()) { ?>
                            <a href="client.php?id=<?= $choisi['id'] ?>"><?= $choisi['limite'] > 0 ? 'Modifier' : 'Ouvrir son carnet' ?></a>
                        <?php } ?>
                    </p>
                </div>
                <strong class="doit <?= $choisi['solde'] > 0 ? '' : 'regle' ?>"><?= montant($choisi['solde']) ?></strong>
            </div>
            <?php if ($erreur) { ?>
                <p class="message message-erreur" role="alert"><?= e($erreur) ?></p>
            <?php } ?>
            <div class="gestes">
                <?php if ($choisi['solde'] > 0) { ?>
                    <form method="post" action="carnet.php?client=<?= $choisi['id'] ?>">
                        <?= champJeton() ?>
                        <label for="somme">Somme payée, en francs</label>
                        <div class="cote-a-cote">
                            <input type="text" id="somme" name="somme" inputmode="numeric" autocomplete="off" maxlength="9" required value="<?= e($somme) ?>">
                            <button class="bouton bouton-vert" name="action" value="paiement">Noter le paiement</button>
                        </div>
                    </form>
                <?php } ?>
                <?php if ($choisi['limite'] > 0) { ?>
                    <form method="post" action="carnet.php?client=<?= $choisi['id'] ?>">
                        <?= champJeton() ?>
                        <label for="code">Nouvel achat à crédit</label>
                        <div class="cote-a-cote achat">
                            <select id="code" name="code" required>
                                <option value="">Choisis un produit</option>
                                <?php foreach (chercherProduits($pdo) as $produit) {
                                    if ($produit['quantite'] <= 0) {
                                        continue;
                                    } ?>
                                    <option value="<?= e($produit['code']) ?>" <?= $produit['code'] === $codeProduit ? 'selected' : '' ?>><?= e($produit['designation']) ?>, <?= prix($produit['prix']) ?> <?= UNITES[$produit['unite']]['le'] ?></option>
                                <?php } ?>
                            </select>
                            <input type="text" name="quantite" aria-label="Quantité" inputmode="decimal" autocomplete="off" maxlength="12" required value="<?= e($quantite) ?>">
                            <button class="bouton" name="action" value="achat">Ajouter</button>
                        </div>
                    </form>
                <?php } ?>
            </div>
            <?php if ($lignes) {
                require 'includes/lignes_carnet.php';
            } else { ?>
                <p class="aide">Rien sur ce carnet.</p>
            <?php } ?>
        </section>
    <?php } ?>
</div>
<?php
require 'includes/confirmation.php';
require 'includes/pied.php';
