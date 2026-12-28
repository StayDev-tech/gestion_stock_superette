<?php
// Le panier d'un visiteur ou d'un client. Il faut un compte pour commander, pas pour choisir.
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

$heures = heuresDePassage();
$passage = '';
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = champ('action');

    if ($action === 'ajouter') { // depuis rayons.php : on y retourne, au même endroit
        $erreur = jetonValide() ? ajouterAuPanier($pdo, champ('code')) : 'La page a expiré. Réessaie.';
        if ($erreur) {
            definirMessage($erreur, 'erreur');
        }
        $garder = array_filter(['rayon' => champ('rayon'), 'recherche' => champ('recherche')]);
        rediriger('rayons.php?' . http_build_query($garder) . ($erreur ? '' : '#p-' . rawurlencode(champ('code'))));
    }

    $passage = champ('passage');
    if (!jetonValide()) {
        $erreur = 'La page a expiré. Réessaie.';
    } else {
        $quantites = $_POST['quantite'] ?? [];
        $erreur = changerPanier($pdo, is_array($quantites) ? $quantites : []);
        unset($_SESSION['panier'][champ('retirer')]);
    }

    if (!$erreur && $action === 'commander') {
        $lignes = lignesPanier($pdo);
        $client = estClient() ? monCarnet($pdo) : null;
        $erreur = match (true) {
            !$client => 'Il te faut un compte pour commander.',
            !$lignes => 'Ton panier est vide.',
            !in_array($passage, array_merge(...array_map('array_keys', array_values($heures))), true) => 'Choisis quand tu passes.',
            default => passerCommande($pdo, $client['id'], $lignes, $passage),
        };
        if (!$erreur) {
            unset($_SESSION['panier']);
            definirMessage('C’est commandé ! On te met tout de côté pour ' . passage($passage) . '.');
            rediriger('mes_commandes.php');
        }
    }
    if (!$erreur) {
        rediriger('panier.php');
    }
}

$lignes = lignesPanier($pdo);
$total = array_sum(array_column($lignes, 'montant'));

$titre = 'Mon panier';
$pleinePage = true;
require 'includes/entete.php';
?>
<?php if (!$lignes) { ?>
    <section class="compte seul">
        <h1>Ton panier est vide</h1>
        <p class="sous-titre">Choisis dans les rayons, on te met tout de côté.</p>
        <?php if ($erreur) { ?><p class="message message-erreur" role="alert"><?= e($erreur) ?></p><?php } ?>
        <p><a class="bouton bouton-rouge" href="rayons.php">Voir les rayons</a></p>
    </section>
<?php } else { ?>
    <form class="panier" method="post">
        <?= champJeton() ?>
        <?php // La touche Entrée appuie sur le premier bouton : celui-ci garde les quantités, sans rien retirer ?>
        <button class="lecteur" name="action" value="changer" tabindex="-1" aria-hidden="true">Garder ces quantités</button>
        <section>
            <h1>Mon panier</h1>
            <?php if ($erreur) { ?><p class="message message-erreur" role="alert"><?= e($erreur) ?></p><?php } ?>
            <ul class="lignes-carnet">
                <?php foreach ($lignes as $code => $ligne) {
                    $code = e((string) $code); ?>
                    <li data-prix="<?= $ligne['prix'] ?>">
                        <span class="photo"><?= photo($ligne) ?></span>
                        <span class="texte">
                            <b><?= e($ligne['designation']) ?></b>
                            <small><?= prix($ligne['prix']) ?> <?= UNITES[$ligne['unite']]['le'] ?></small>
                        </span>
                        <span class="combien petit">
                            <button type="button" data-pas="-1" aria-label="Un de moins" hidden>−</button>
                            <input type="text" name="quantite[<?= $code ?>]" aria-label="Combien de <?= UNITES[$ligne['unite']]['des'] ?> : <?= e($ligne['designation']) ?>" inputmode="decimal" autocomplete="off" maxlength="12" value="<?= nombre($ligne['voulu']) ?>">
                            <button type="button" data-pas="1" aria-label="Un de plus" hidden>+</button>
                        </span>
                        <strong><?= montant($ligne['montant']) ?></strong>
                        <button class="bouton-lien" name="retirer" value="<?= $code ?>" aria-label="Retirer <?= e($ligne['designation']) ?>">Retirer</button>
                    </li>
                <?php } ?>
            </ul>
            <a href="rayons.php">Continuer mes courses</a>
        </section>
        <aside>
            <p class="total"><span>Total</span> <b><?= montant($total) ?></b></p>
            <?php if (estClient()) { ?>
                <label for="passage">Je passe</label>
                <select id="passage" name="passage">
                    <?php foreach ($heures as $jour => $liste) { ?>
                        <optgroup label="<?= ucfirst($jour) ?>">
                            <?php foreach ($liste as $valeur => $heure) { ?>
                                <option value="<?= $valeur ?>" <?= $valeur === $passage ? 'selected' : '' ?>><?= "$jour à $heure" ?></option>
                            <?php } ?>
                        </optgroup>
                    <?php } ?>
                </select>
                <button class="bouton bouton-rouge" name="action" value="commander">Commander</button>
                <p class="aide">Tu paies au magasin, quand tu viens chercher ta commande.</p>
            <?php } else { ?>
                <p>Il te faut un compte pour commander. Ton panier t’attend, tu le retrouves juste après.</p>
                <a class="bouton bouton-rouge" href="inscription.php">Créer mon compte</a>
                <a class="bouton bouton-simple" href="connexion.php">J’ai déjà un compte</a>
            <?php } ?>
        </aside>
    </form>
<?php } ?>
<?php require 'includes/pied.php'; ?>
