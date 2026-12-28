<?php
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';
require_once 'includes/produits.php';
require_once 'includes/carnet.php';
exigerEquipe($pdo);

$produit = trouverProduit($pdo, choixAdresse('code'));
if (!$produit) {
    definirMessage('Ce produit n’existe pas.', 'erreur');
    rediriger('stock.php');
}

$quantite = '1';
$idClient = 0;
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quantite = champ('quantite');
    $action = champ('action'); // le bouton sur lequel la personne a appuyé
    $idClient = $action === 'carnet' ? (int) champ('client') : 0;
    $valeur = lireNombre($quantite, UNITES[$produit['unite']]['decimales']);

    if (!jetonValide()) {
        $erreur = 'La page a expiré. Réessaie.';
    } elseif ($action !== 'carnet' && !isset(ACTIONS[$action])) {
        $erreur = 'Choisis ce que tu veux noter.';
    } elseif ($valeur === null) {
        $erreur = 'La quantité ' . erreurQuantite($produit['unite']);
    } elseif ((float) $valeur <= 0) {
        $erreur = 'La quantité doit être plus grande que 0.';
    } elseif ($action === 'carnet') {
        $erreur = acheterACredit($pdo, $idClient, $produit, $valeur);
    } elseif (!enregistrerMouvement($pdo, $produit['code'], ACTIONS[$action]['sens'] . $valeur, ACTIONS[$action]['motif'])) {
        $erreur = ACTIONS[$action]['sens'] === '-'
            ? 'Il reste seulement ' . quantite($produit['quantite'], $produit['unite']) . ' en rayon.'
            : 'Cette quantité est trop grande.';
    }

    if (!$erreur) {
        $texte = quantite($valeur, $produit['unite']);
        $texte .= $action === 'carnet'
            ? ' sur le carnet de ' . trouverClient($pdo, $idClient)['nom'] . '.'
            : ', ' . mb_strtolower(ACTIONS[$action]['motif']) . '.';
        definirMessage("C’est noté : $texte");
        rediriger('produit.php?code=' . urlencode($produit['code']));
    }
}

// Seuls les clients dont le carnet est ouvert peuvent prendre à crédit
$clients = array_filter(listeClients($pdo), fn($client) => $client['limite'] > 0);
usort($clients, fn($a, $b) => strcoll($a['nom'], $b['nom']));
$historique = historiqueProduit($pdo, $produit);
$unite = UNITES[$produit['unite']];
$etat = etatStock($produit);

$titre = $produit['designation'];
$pleinePage = true;
require 'includes/entete.php';
?>
<div class="page-produit">
    <section>
        <div class="haut-produit">
            <?= photo($produit) ?>
            <span class="prix"><?= nombre($produit['prix']) ?> <small>F <?= $unite['le'] ?></small></span>
        </div>
        <form class="noter" method="post" data-quantite="<?= (float) $produit['quantite'] ?>">
            <?= champJeton() ?>
            <h1><?= e($produit['designation']) ?></h1>
            <p class="sous-titre <?= $etat ?>">
                <span class="reste"><?= $etat === 'rupture' ? 'Épuisé' : quantite($produit['quantite'], $produit['unite']) . ' en rayon' ?></span>
                Minimum <?= quantite($produit['minimum'], $produit['unite']) ?>
            </p>
            <?php if ($erreur) { ?>
                <p class="message message-erreur" role="alert"><?= e($erreur) ?></p>
            <?php } ?>

            <label for="quantite">Combien de <?= $unite['des'] ?> ?</label>
            <div class="combien">
                <button type="button" data-pas="-1" aria-label="Un de moins" hidden>−</button>
                <input type="text" id="quantite" name="quantite" inputmode="decimal" autocomplete="off" maxlength="12" required value="<?= e($quantite) ?>">
                <button type="button" data-pas="1" aria-label="Un de plus" hidden>+</button>
            </div>
            <?php // Rempli par app.js pendant la saisie ?>
            <p class="apercu" aria-live="polite" hidden><span></span> <strong></strong></p>

            <div class="deux">
                <button class="bouton bouton-rouge" name="action" value="vente"><?= ACTIONS['vente']['bouton'] ?></button>
                <button class="bouton bouton-vert" name="action" value="livraison"><?= ACTIONS['livraison']['bouton'] ?></button>
            </div>

            <details <?= $idClient ? 'open' : '' ?>>
                <summary>Mettre sur le carnet d’un client</summary>
                <?php if ($clients) { ?>
                    <label for="client">Client</label>
                    <div class="cote-a-cote">
                        <select id="client" name="client">
                            <?php foreach ($clients as $client) { ?>
                                <option value="<?= $client['id'] ?>" <?= $client['id'] === $idClient ? 'selected' : '' ?>><?= e($client['nom']) ?> (peut prendre <?= montant(max(0, $client['limite'] - $client['solde'])) ?>)</option>
                            <?php } ?>
                        </select>
                        <button class="bouton" name="action" value="carnet">Mettre au carnet</button>
                    </div>
                <?php } else { ?>
                    <p class="aide">Aucun carnet n’est ouvert. Le gérant peut en ouvrir un dans « Carnet de crédit ».</p>
                <?php } ?>
            </details>
            <details>
                <summary>Abîmé, périmé, rendu ou corrigé</summary>
                <div class="boutons">
                    <?php foreach (array_slice(ACTIONS, 2) as $cle => $action) { ?>
                        <button class="bouton bouton-simple" name="action" value="<?= $cle ?>"><?= $action['bouton'] ?></button>
                    <?php } ?>
                </div>
            </details>
            <?php if (estGerant()) { ?>
                <p><a href="modifier.php?code=<?= urlencode($produit['code']) ?>">Modifier la fiche du produit</a></p>
            <?php } ?>
        </form>
    </section>

    <section class="historique">
        <h2>Son historique</h2>
        <?php if (!$historique) { ?>
            <p class="aide">Rien n’a encore été noté pour ce produit.</p>
        <?php } else { ?>
            <table>
                <thead>
                    <tr>
                        <th scope="col">Quand</th>
                        <th scope="col">Quoi</th>
                        <th scope="col" class="nombre">Nombre</th>
                        <th scope="col" class="nombre">Reste</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($historique as $mouvement) { ?>
                        <tr>
                            <td><?= quand($mouvement['date_mouvement']) ?></td>
                            <td><b><?= e($mouvement['motif']) ?></b> <small><?= e($mouvement['login']) ?></small></td>
                            <td class="nombre"><b class="<?= $mouvement['quantite'] > 0 ? 'plus' : '' ?>"><?= ($mouvement['quantite'] > 0 ? '+' : '−') . nombre(abs($mouvement['quantite'])) ?></b></td>
                            <td class="nombre"><?= nombre($mouvement['reste']) ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php } ?>
    </section>
</div>
<?php require 'includes/pied.php'; ?>
