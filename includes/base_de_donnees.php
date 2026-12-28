<?php
// Connexion à la base de données : crée la variable $pdo.

$serveur = 'localhost';
$base = 'superette_stay';
$utilisateurBase = 'root';
$motDePasseBase = '';

try {
    $pdo = new PDO("mysql:host=$serveur;dbname=$base;charset=utf8mb4", $utilisateurBase, $motDePasseBase, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    // Le détail va dans le journal d'Apache, pas à l'écran
    error_log($e->getMessage());
    http_response_code(500);
    exit('Connexion à la base de données impossible. Vérifie que MySQL est démarré et que la base superette_stay existe.');
}

// L'erreur 1062 de MySQL signifie « valeur déjà utilisée » (un code ou un identifiant)
function estDejaUtilise(PDOException $erreur): bool
{
    return ($erreur->errorInfo[1] ?? null) === 1062;
}

// Précommandes que l'équipe doit encore préparer
function nombreAPreparer(PDO $pdo): int
{
    return (int) $pdo->query("SELECT COUNT(*) FROM commande WHERE etat = 'attente'")->fetchColumn();
}

// Comptes créés depuis la page de connexion, que le gérant n'a pas encore acceptés
function nombreDemandes(PDO $pdo): int
{
    return (int) $pdo->query('SELECT COUNT(*) FROM utilisateur WHERE accepte = 0')->fetchColumn();
}
