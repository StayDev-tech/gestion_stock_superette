<?php
// client.php ajoute un client ; client.php?id=3 modifie le client 3. Réservé au gérant.
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';
require_once 'includes/produits.php';
require_once 'includes/comptes.php';
require_once 'includes/carnet.php';
exigerGerant($pdo);

$actuel = null;
if (isset($_GET['id'])) {
    $actuel = trouverClient($pdo, (int) choixAdresse('id'));
    if (!$actuel) {
        definirMessage('Ce client n’existe pas.', 'erreur');
        rediriger('carnet.php');
    }
}

// Un client du cahier papier peut créer son compte plus tard : on relie alors les deux.
// On propose seulement les comptes dont le carnet est encore vide.
$comptes = [];
if ($actuel && $actuel['login'] === null) {
    $comptes = $pdo->query(
        'SELECT login, nom FROM client WHERE login IS NOT NULL
         AND NOT EXISTS (SELECT 1 FROM ligne_carnet WHERE id_client = client.id) ORDER BY nom'
    )->fetchAll();
}

$nomClient = $actuel['nom'] ?? '';
$limite = (string) ($actuel['limite'] ?? '10000');
$dette = '0';
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nomClient = champ('nom');
    $limite = champ('limite');
    $dette = $actuel ? '0' : champ('dette');
    $compte = champ('compte');

    if (!jetonValide()) {
        $erreur = 'La page a expiré. Réessaie.';
    } elseif (lireNombre($limite, 0) === null || lireNombre($dette, 0) === null) {
        $erreur = 'Les sommes doivent être des nombres entiers de francs, par exemple 10000.';
    } elseif ($compte !== '' && !in_array($compte, array_column($comptes, 'login'), true)) {
        $erreur = 'Choisis un compte dans la liste.';
    } else {
        $erreur = verifierNom($nomClient);
    }

    if (!$erreur) {
        $limiteLue = (int) lireNombre($limite, 0);
        $id = $actuel['id'] ?? 0;
        toutOuRien($pdo, function () use ($pdo, $actuel, $nomClient, $limiteLue, $dette, $compte, &$id) {
            if (!$actuel) {
                $pdo->prepare('INSERT INTO client (nom, limite) VALUES (?, ?)')->execute([$nomClient, $limiteLue]);
                $id = (int) $pdo->lastInsertId();
                $detteLue = (int) lireNombre($dette, 0);
                if ($detteLue > 0) {
                    ecrireLigne($pdo, $id, $detteLue, 'Repris du cahier papier');
                }
                return null;
            }
            $pdo->prepare('UPDATE client SET nom = ?, limite = ? WHERE id = ?')->execute([$nomClient, $limiteLue, $id]);
            if ($compte !== '') {
                // Le carnet vide du compte disparaît, celui-ci prend sa place et garde les commandes
                $pdo->prepare('UPDATE commande SET id_client = ? WHERE id_client = (SELECT id FROM client WHERE login = ?)')->execute([$id, $compte]);
                $pdo->prepare('DELETE FROM client WHERE login = ?')->execute([$compte]);
                $pdo->prepare('UPDATE client SET login = ? WHERE id = ?')->execute([$compte, $id]);
            }
            return null;
        });
        definirMessage("Le carnet de $nomClient est à jour.");
        rediriger("carnet.php?client=$id");
    }
}

$titre = $actuel ? $actuel['nom'] : 'Nouveau client';
$sousTitre = match (true) {
    !$actuel => 'Pour quelqu’un qui n’a pas de compte sur le site.',
    $actuel['login'] !== null => "Compte sur le site : {$actuel['login']}",
    default => 'N’a pas de compte sur le site.',
};
require 'includes/entete.php';
?>
<form class="fiche" method="post">
    <?= champJeton() ?>
    <?php if ($erreur) { ?>
        <p class="message message-erreur" role="alert"><?= e($erreur) ?></p>
    <?php } ?>
    <div class="champ">
        <label for="nom">Nom</label>
        <input type="text" id="nom" name="nom" maxlength="40" autocomplete="off" required value="<?= e($nomClient) ?>">
    </div>
    <div class="deux-champs">
        <div class="champ">
            <label for="limite">Crédit maximum, en francs</label>
            <input type="text" id="limite" name="limite" inputmode="numeric" autocomplete="off" maxlength="9" required value="<?= e($limite) ?>">
            <p class="aide">Mets 0 pour ne plus faire crédit.</p>
        </div>
        <?php if (!$actuel) { ?>
            <div class="champ">
                <label for="dette">Doit déjà, en francs</label>
                <input type="text" id="dette" name="dette" inputmode="numeric" autocomplete="off" maxlength="9" required value="<?= e($dette) ?>">
                <p class="aide">Ce qui est écrit dans le cahier papier.</p>
            </div>
        <?php } ?>
    </div>
    <?php if ($comptes) { ?>
        <div class="champ">
            <label for="compte">Relier à un compte du site</label>
            <select id="compte" name="compte">
                <option value="">Ne pas relier</option>
                <?php foreach ($comptes as $compteLibre) { ?>
                    <option value="<?= e($compteLibre['login']) ?>"><?= e($compteLibre['nom']) ?> (<?= e($compteLibre['login']) ?>)</option>
                <?php } ?>
            </select>
            <p class="aide">Le client verra alors ce carnet sur son téléphone. Vérifie bien que c’est la même personne.</p>
        </div>
    <?php } ?>
    <div class="boutons">
        <button class="bouton" type="submit"><?= $actuel ? 'Enregistrer' : 'Ouvrir le carnet' ?></button>
        <a href="carnet.php<?= $actuel ? "?client={$actuel['id']}" : '' ?>">Revenir au carnet</a>
    </div>
</form>
<?php if ($actuel) { ?>
    <div class="autres-actions">
        <form class="supprimer" action="supprimer_client.php" method="post"
              data-nom="<?= e($actuel['nom']) ?>"
              data-detail="Son carnet<?= $actuel['login'] !== null ? ' et son compte sur le site seront effacés' : ' sera effacé' ?> définitivement.">
            <?= champJeton() ?>
            <input type="hidden" name="client" value="<?= $actuel['id'] ?>">
            <button class="bouton bouton-supprimer" type="submit">Supprimer ce client</button>
        </form>
    </div>
<?php } ?>
<?php
require 'includes/confirmation.php';
require 'includes/pied.php';
