<?php
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';
require_once 'includes/produits.php';
exigerConnexion($pdo);

$code = is_string($_GET['code'] ?? null) ? $_GET['code'] : '';
$sens = 'entree';
$quantite = '';
$motif = '';
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = champ('code');
    $sens = champ('sens');
    $quantite = champ('quantite');
    $motif = champ('motif');
    $produit = trouverProduit($pdo, $code);

    if (!jetonValide()) {
        $erreur = 'La page a expiré. Réessaie.';
    } elseif (!$produit) {
        $erreur = 'Choisis un produit dans la liste.';
    } elseif (!isset(MOTIFS[$sens])) {
        $erreur = 'Choisis une entrée ou une sortie.';
    } elseif (!in_array($motif, MOTIFS[$sens], true)) {
        $erreur = 'Ce motif ne va pas avec ' . ($sens === 'entree' ? 'une entrée.' : 'une sortie.');
    } else {
        $valeur = lireNombre($quantite, UNITES[$produit['unite']]['decimales']);
        if ($valeur === null) {
            $erreur = 'La quantité ' . erreurQuantite($produit['unite']);
        } elseif ((float) $valeur <= 0) {
            $erreur = 'La quantité doit être plus grande que 0.';
        } elseif (enregistrerMouvement($pdo, $produit['code'], ($sens === 'sortie' ? '-' : '') . $valeur, $motif)) {
            $reste = trouverProduit($pdo, $produit['code'])['quantite'];
            definirMessage(($sens === 'entree' ? 'Entrée' : 'Sortie') . " enregistrée. {$produit['designation']} : "
                . quantiteLongue($reste, $produit['unite']) . ' en stock.');
            rediriger('mouvement.php');
        } else {
            $erreur = $sens === 'sortie'
                ? 'Il reste seulement ' . quantiteLongue($produit['quantite'], $produit['unite']) . ' en stock.'
                : 'Cette quantité est trop grande.';
        }
    }
}

$produits = chercherProduits($pdo);
$mouvements = derniersMouvements($pdo);

$titre = 'Entrée ou sortie';
$sousTitre = 'Note ce qui arrive et ce qui part : la quantité se met à jour toute seule.';
require 'includes/entete.php';
?>
<div class="colonnes">
    <?php if (!$produits) { ?>
        <div class="carte vide">
            <p>Aucun produit</p>
            <p>Il faut d’abord un produit dans le stock.</p>
        </div>
    <?php } else { ?>
        <form class="carte fiche" id="mouvement" method="post" action="mouvement.php">
            <?= champJeton() ?>
            <?php if ($erreur) { ?>
                <p class="message message-erreur" role="alert"><?= e($erreur) ?></p>
            <?php } ?>
            <div class="champ">
                <label for="code">Produit</label>
                <select id="code" name="code" required>
                    <option value="">Choisis un produit</option>
                    <?php foreach ($produits as $produit) {
                        $unite = UNITES[$produit['unite']]; ?>
                        <option value="<?= e($produit['code']) ?>"
                                data-quantite="<?= (float) $produit['quantite'] ?>"
                                data-symbole="<?= $unite['symbole'] ?>"
                                data-decimales="<?= $unite['decimales'] ?>"
                                <?= $produit['code'] === $code ? 'selected' : '' ?>><?= e($produit['designation']) ?> (<?= quantiteLongue($produit['quantite'], $produit['unite']) ?>)</option>
                    <?php } ?>
                </select>
            </div>
            <fieldset class="champ">
                <legend>Mouvement</legend>
                <div class="choix">
                    <label>
                        <input type="radio" name="sens" value="entree" <?= $sens !== 'sortie' ? 'checked' : '' ?>>
                        <span>Entrée <small>Livraison, retour</small></span>
                    </label>
                    <label>
                        <input type="radio" name="sens" value="sortie" <?= $sens === 'sortie' ? 'checked' : '' ?>>
                        <span>Sortie <small>Vente, perte</small></span>
                    </label>
                </div>
            </fieldset>
            <div class="deux-champs">
                <div class="champ">
                    <label for="quantite">Quantité <span id="symbole"></span></label>
                    <input type="text" id="quantite" name="quantite" inputmode="decimal" autocomplete="off" maxlength="12" required value="<?= e($quantite) ?>">
                </div>
                <div class="champ">
                    <label for="motif">Motif</label>
                    <select id="motif" name="motif" required>
                        <?php foreach (MOTIFS as $sensMotif => $motifs) { ?>
                            <optgroup label="<?= $sensMotif === 'entree' ? 'Entrée' : 'Sortie' ?>" data-sens="<?= $sensMotif ?>">
                                <?php foreach ($motifs as $nom) { ?>
                                    <option <?= $sensMotif === $sens && $nom === $motif ? 'selected' : '' ?>><?= $nom ?></option>
                                <?php } ?>
                            </optgroup>
                        <?php } ?>
                    </select>
                </div>
            </div>
            <?php // Rempli par app.js pendant la saisie ?>
            <p class="apercu" id="apercu" aria-live="polite" hidden><span>Stock après validation</span> <strong></strong></p>
            <button class="bouton" type="submit">Enregistrer</button>
        </form>
    <?php } ?>

    <section class="carte liste">
        <h2>Derniers mouvements</h2>
        <?php if (!$mouvements) { ?>
            <div class="vide"><p>Aucun mouvement</p><p>Les entrées et sorties s’afficheront ici.</p></div>
        <?php } else { ?>
            <table class="mouvements">
                <thead>
                    <tr>
                        <th scope="col">Produit</th>
                        <th scope="col">Motif</th>
                        <th scope="col" class="nombre">Quantité</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mouvements as $mouvement) {
                        $entree = $mouvement['quantite'] > 0; ?>
                        <tr>
                            <th scope="row" class="nom">
                                <strong><?= e($mouvement['designation']) ?></strong>
                                <small><?= date('d/m/Y à H:i', strtotime($mouvement['date_mouvement'])) ?>, <?= e($mouvement['login']) ?></small>
                            </th>
                            <td><?= e($mouvement['motif']) ?></td>
                            <td class="nombre"><strong class="variation <?= $entree ? 'plus' : '' ?>"><?= ($entree ? '+' : '−') . quantite(abs($mouvement['quantite']), $mouvement['unite']) ?></strong></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php } ?>
    </section>
</div>
<?php require 'includes/pied.php'; ?>
