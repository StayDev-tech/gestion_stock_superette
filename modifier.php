<?php
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';
require_once 'includes/produits.php';
exigerGerant($pdo);

$actuel = trouverProduit($pdo, is_string($_GET['code'] ?? null) ? $_GET['code'] : '');
if (!$actuel) {
    definirMessage('Ce produit n’existe pas.', 'erreur');
    rediriger('stock.php');
}

$produit = $actuel;
unset($produit['quantite']); // elle change seulement avec un mouvement
$produit['prix'] = nombre($actuel['prix']);
$produit['minimum'] = nombre($actuel['minimum']);
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['code', 'designation', 'prix', 'unite', 'minimum'] as $nom) {
        $produit[$nom] = champ($nom);
    }
    $erreur = jetonValide() ? verifierProduit($produit) : 'La page a expiré. Réessaie.';

    // 42,5 kg de sucre ne peuvent pas devenir 42,5 unités
    if (!$erreur && lireNombre(nombre($actuel['quantite']), UNITES[$produit['unite']]['decimales']) === null) {
        $erreur = 'Il reste ' . quantiteLongue($actuel['quantite'], $actuel['unite']) . ' en stock : cette quantité ne va pas avec la nouvelle unité.';
    }

    if (!$erreur) {
        try {
            $requete = $pdo->prepare('UPDATE produit SET code = ?, designation = ?, prix = ?, unite = ?, minimum = ? WHERE code = ?');
            $requete->execute([
                $produit['code'], $produit['designation'], lireNombre($produit['prix'], 2),
                $produit['unite'], lireNombre($produit['minimum'], 3), $actuel['code'],
            ]);
            definirMessage("{$produit['designation']} est à jour.");
            rediriger('stock.php');
        } catch (PDOException $e) {
            if (!estDejaUtilise($e)) {
                throw $e;
            }
            $erreur = 'Ce code est déjà pris par un autre produit.';
        }
    }
}

$nouveau = false;
$titre = $actuel['designation'];
$sousTitre = quantiteLongue($actuel['quantite'], $actuel['unite']) . ' en stock';
require 'includes/entete.php';
require 'includes/formulaire_produit.php';
?>
<div class="autres-actions">
    <a class="bouton bouton-simple" href="mouvement.php?code=<?= urlencode($actuel['code']) ?>">Entrée ou sortie</a>
    <form class="supprimer" action="supprimer.php" method="post"
          data-nom="<?= e($actuel['designation']) ?>"
          data-detail="Le produit et tout son historique seront effacés définitivement.">
        <?= champJeton() ?>
        <input type="hidden" name="code" value="<?= e($actuel['code']) ?>">
        <button class="bouton bouton-supprimer" type="submit">Supprimer le produit</button>
    </form>
</div>
<?php
require 'includes/confirmation.php';
require 'includes/pied.php';
