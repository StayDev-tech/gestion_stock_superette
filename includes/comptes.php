<?php
// Règles communes aux comptes. Les fonctions renvoient une erreur, ou null si tout est correct.

// Les rôles de l'équipe. Un client a le rôle « client », donné par inscription.php.
const ROLES = ['vendeur' => 'Vendeur', 'gerant' => 'Gérant'];

function verifierIdentifiant(string $login): ?string
{
    return preg_match('/^[A-Za-z0-9._-]{3,15}$/D', $login)
        ? null
        : 'L’identifiant doit faire 3 à 15 caractères : lettres sans accent, chiffres, point, tiret.';
}

function verifierNom(string $nom): ?string
{
    return mb_strlen($nom) >= 2 && mb_strlen($nom) <= 40 ? null : 'Le nom doit faire 2 à 40 caractères.';
}

function verifierMotDePasse(string $motDePasse): ?string
{
    if (mb_strlen($motDePasse) < 8) {
        return 'Le mot de passe doit faire au moins 8 caractères.';
    }
    if (strlen($motDePasse) > 72) { // limite de password_hash
        return 'Le mot de passe est trop long.';
    }
    return null;
}

// La base ne regarde pas les majuscules : « Stay » et « stay » sont le même identifiant
function identifiantPris(PDO $pdo, string $login): bool
{
    $requete = $pdo->prepare('SELECT COUNT(*) FROM utilisateur WHERE login = ?');
    $requete->execute([$login]);
    return $requete->fetchColumn() > 0;
}

// « stay » est pris ? On propose « stay2 », puis « stay3 »...
function identifiantLibre(PDO $pdo, string $login): string
{
    $numero = 2;
    do {
        $propose = substr($login, 0, 15 - strlen((string) $numero)) . $numero;
        $numero++;
    } while (identifiantPris($pdo, $propose));
    return $propose;
}

// Le mot de passe est haché : même en lisant la base, on ne peut pas le retrouver
function creerCompte(PDO $pdo, string $login, string $nom, string $motDePasse, string $role, bool $accepte): void
{
    $requete = $pdo->prepare('INSERT INTO utilisateur (login, nom, mot_de_passe, role, accepte) VALUES (?, ?, ?, ?, ?)');
    $requete->execute([$login, $nom, password_hash($motDePasse, PASSWORD_DEFAULT), $role, (int) $accepte]);
}

// Un client reçoit tout de suite son compte et son carnet, vide.
// La limite reste à 0 : c'est le gérant qui décide de lui faire crédit.
function creerCompteClient(PDO $pdo, string $login, string $nom, string $motDePasse): void
{
    $pdo->beginTransaction();
    try {
        creerCompte($pdo, $login, $nom, $motDePasse, 'client', true);
        $pdo->prepare('INSERT INTO client (nom, login) VALUES (?, ?)')->execute([$nom, $login]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// Un mot de passe se lit tel quel : on ne retire pas les espaces
function champMotDePasse(string $nom): string
{
    $valeur = $_POST[$nom] ?? '';
    return is_string($valeur) ? $valeur : '';
}
