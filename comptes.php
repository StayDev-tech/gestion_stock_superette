<?php
require_once 'includes/session.php';
require_once 'includes/base_de_donnees.php';
require_once 'includes/comptes.php';
exigerGerant($pdo);

$login = '';
$nom = '';
$role = 'vendeur';
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = champ('login');
    $nom = champ('nom');
    $role = champ('role');
    $motDePasse = champMotDePasse('mot_de_passe');

    if (!jetonValide()) {
        $erreur = 'La page a expiré. Réessaie.';
    } elseif (!isset(ROLES[$role])) {
        $erreur = 'Choisis un rôle dans la liste.';
    } else {
        $erreur = verifierNom($nom) ?? verifierIdentifiant($login) ?? verifierMotDePasse($motDePasse);
    }

    if (!$erreur) {
        try {
            creerCompte($pdo, $login, $nom, $motDePasse, $role, true);
            definirMessage("Le compte $login est créé. Donne-lui son mot de passe : il ne sera plus affiché.");
            rediriger('comptes.php');
        } catch (PDOException $e) {
            if (!estDejaUtilise($e)) {
                throw $e;
            }
            $erreur = 'Cet identifiant est déjà pris.';
        }
    }
}

// On ne lit jamais la colonne mot_de_passe ici : la page n'en a pas besoin
$comptes = $pdo->query("SELECT login, nom, role, accepte FROM utilisateur WHERE role <> 'client' ORDER BY accepte, role, login")->fetchAll();
$nombre = count($comptes) - nombreDemandes($pdo);

$titre = 'Équipe';
$sousTitre = $nombre . ($nombre > 1 ? ' personnes' : ' personne') . ' dans l’équipe';
require 'includes/entete.php';
?>
<div class="colonnes">
    <form class="creer-compte" method="post">
        <h2>Créer un compte</h2>
        <?= champJeton() ?>
        <?php if ($erreur) { ?>
            <p class="message message-erreur" role="alert"><?= e($erreur) ?></p>
        <?php } ?>
        <div class="champ">
            <label for="nom">Nom</label>
            <input type="text" id="nom" name="nom" maxlength="40" autocomplete="off" required value="<?= e($nom) ?>">
        </div>
        <div class="champ">
            <label for="login">Identifiant</label>
            <input type="text" id="login" name="login" minlength="3" maxlength="15" autocomplete="off" required value="<?= e($login) ?>">
        </div>
        <div class="champ">
            <label for="mot_de_passe">Mot de passe provisoire</label>
            <input type="text" id="mot_de_passe" name="mot_de_passe" minlength="8" maxlength="72" autocomplete="off" required>
            <p class="aide">Au moins 8 caractères. La personne pourra le changer ensuite.</p>
        </div>
        <div class="champ">
            <label for="role">Rôle</label>
            <select id="role" name="role">
                <?php foreach (ROLES as $valeur => $nomRole) { ?>
                    <option value="<?= e($valeur) ?>" <?= $valeur === $role ? 'selected' : '' ?>><?= e($nomRole) ?></option>
                <?php } ?>
            </select>
            <p class="aide">Le gérant peut tout faire. Un vendeur voit le stock et note les entrées et sorties.</p>
        </div>
        <button class="bouton" type="submit">Créer le compte</button>
    </form>

    <div class="liste">
        <table>
            <thead>
                <tr>
                    <th scope="col">Personne</th>
                    <th scope="col">Rôle</th>
                    <th scope="col" class="titre-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($comptes as $compte) { ?>
                    <tr>
                        <th scope="row"><strong><?= e($compte['nom'] ?: $compte['login']) ?></strong> <small><?= e($compte['login']) ?></small></th>
                        <td class="etat">
                            <?php if ($compte['accepte']) { ?>
                                <?= e(ROLES[$compte['role']] ?? $compte['role']) ?>
                            <?php } else { ?>
                                <span class="bas">En attente</span>
                            <?php } ?>
                        </td>
                        <td>
                            <div class="actions">
                                <?php if ($compte['login'] === $_SESSION['login']) { ?>
                                    <span class="aide">Ton compte</span>
                                <?php } else { ?>
                                    <?php if (!$compte['accepte']) { ?>
                                        <form action="accepter_compte.php" method="post">
                                            <?= champJeton() ?>
                                            <input type="hidden" name="login" value="<?= e($compte['login']) ?>">
                                            <button class="bouton accepter" type="submit" aria-label="Accepter <?= e($compte['login']) ?>">Accepter</button>
                                        </form>
                                    <?php } ?>
                                    <form class="supprimer" action="supprimer_compte.php" method="post"
                                          data-nom="<?= $compte['accepte'] ? 'le compte' : 'la demande de' ?> <?= e($compte['login']) ?>"
                                          data-detail="Cette personne ne pourra plus se connecter.">
                                        <?= champJeton() ?>
                                        <input type="hidden" name="login" value="<?= e($compte['login']) ?>">
                                        <button class="bouton" type="submit" aria-label="<?= $compte['accepte'] ? 'Supprimer' : 'Refuser' ?> <?= e($compte['login']) ?>"><?= $compte['accepte'] ? 'Supprimer' : 'Refuser' ?></button>
                                    </form>
                                <?php } ?>
                            </div>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php
require 'includes/confirmation.php';
require 'includes/pied.php';
