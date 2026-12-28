<?php
// Démarre la session et regroupe les fonctions utilisées par toutes les pages.

const NOM_SITE = 'STAY';

date_default_timezone_set('Africa/Douala'); // l'heure du magasin

session_name('superette');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// Affiche un texte sans risque : les balises HTML sont neutralisées
function e(?string $texte): string
{
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}

function rediriger(string $page): never
{
    header("Location: $page");
    exit; // sans exit, le reste de la page s'exécuterait quand même
}

// --- Droits d'accès ---

function estGerant(): bool
{
    return ($_SESSION['role'] ?? '') === 'gerant';
}

function estClient(): bool
{
    return ($_SESSION['role'] ?? '') === 'client';
}

// La première page après la connexion
function pageEntree(): string
{
    return estClient() ? 'rayons.php' : 'stock.php';
}

// Juste après la connexion : un client qui a déjà rempli son panier le retrouve
function pageApresConnexion(): string
{
    return estClient() && !empty($_SESSION['panier']) ? 'panier.php' : pageEntree();
}

function exigerConnexion(PDO $pdo): void
{
    if (!isset($_SESSION['login'])) {
        rediriger('connexion.php');
    }

    // On relit le compte à chaque page : s'il est supprimé, l'accès s'arrête tout de suite
    $requete = $pdo->prepare('SELECT role, nom FROM utilisateur WHERE login = ? AND accepte = 1');
    $requete->execute([$_SESSION['login']]);
    $compte = $requete->fetch();
    if (!$compte) {
        $_SESSION = [];
        rediriger('connexion.php');
    }
    $_SESSION['role'] = $compte['role'];
    $_SESSION['nom'] = $compte['nom'];
}

// Pour les pages de travail : un client n'y entre pas
function exigerEquipe(PDO $pdo): void
{
    exigerConnexion($pdo);
    if (estClient()) {
        rediriger('rayons.php');
    }
}

function exigerGerant(PDO $pdo): void
{
    exigerEquipe($pdo);
    if (!estGerant()) {
        definirMessage('Seul le gérant peut faire cette action.', 'erreur');
        rediriger('stock.php');
    }
}

// --- Message affiché une seule fois, sur la page suivante ---

function definirMessage(string $texte, string $type = 'succes'): void
{
    $_SESSION['message'] = ['texte' => $texte, 'type' => $type];
}

function prendreMessage(): ?array
{
    $message = $_SESSION['message'] ?? null;
    unset($_SESSION['message']);
    return $message;
}

// --- Jeton : prouve que le formulaire vient bien de notre site ---

function champJeton(): string
{
    $_SESSION['jeton'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="jeton" value="' . $_SESSION['jeton'] . '">';
}

function jetonValide(): bool
{
    $recu = $_POST['jeton'] ?? '';
    return is_string($recu) && isset($_SESSION['jeton']) && hash_equals($_SESSION['jeton'], $recu);
}

// Lit un choix dans l'adresse de la page, par exemple ?rayon=boissons
function choixAdresse(string $nom): string
{
    $valeur = $_GET[$nom] ?? '';
    return is_string($valeur) ? trim($valeur) : '';
}

// Lit un champ texte d'un formulaire, sans les espaces autour
function champ(string $nom): string
{
    $valeur = $_POST[$nom] ?? '';
    return is_string($valeur) ? trim($valeur) : '';
}
