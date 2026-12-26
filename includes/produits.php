<?php
// Produits et mouvements de stock : lecture, vérifications et affichage des nombres.

// 'decimales' : on vend 2,5 kg de sucre, mais pas 2,5 brumes
const UNITES = [
    'u' => ['nom' => 'À l’unité', 'symbole' => '', 'decimales' => 0],
    'k' => ['nom' => 'Au kilo', 'symbole' => 'kg', 'decimales' => 3],
    'm' => ['nom' => 'Au mètre', 'symbole' => 'm', 'decimales' => 2],
];

const MOTIFS = [
    'entree' => ['Livraison', 'Retour client', 'Correction'],
    'sortie' => ['Vente', 'Produit abîmé', 'Produit périmé', 'Correction'],
];

const QUANTITE_MAX = 999999;

// --- Lecture ---

function chercherProduits(PDO $pdo, string $terme = ''): array
{
    // % et _ ont un sens spécial dans LIKE : on les neutralise
    $motif = '%' . addcslashes($terme, '\\%_') . '%';
    $requete = $pdo->prepare('SELECT * FROM produit WHERE designation LIKE ? OR code LIKE ? ORDER BY designation');
    $requete->execute([$motif, $motif]);
    return $requete->fetchAll();
}

function trouverProduit(PDO $pdo, string $code): ?array
{
    $requete = $pdo->prepare('SELECT * FROM produit WHERE code = ?');
    $requete->execute([$code]);
    return $requete->fetch() ?: null;
}

// 'rupture' (il n'y en a plus), 'bas' (sous le minimum) ou 'ok'
function etatStock(array $produit): string
{
    if ($produit['quantite'] <= 0) {
        return 'rupture';
    }
    return $produit['quantite'] < $produit['minimum'] ? 'bas' : 'ok';
}

function derniersMouvements(PDO $pdo, int $nombre = 10): array
{
    $requete = $pdo->prepare(
        'SELECT mouvement.*, produit.designation, produit.unite
         FROM mouvement JOIN produit ON produit.code = mouvement.code_produit
         ORDER BY date_mouvement DESC, id DESC LIMIT ?'
    );
    $requete->bindValue(1, $nombre, PDO::PARAM_INT);
    $requete->execute();
    return $requete->fetchAll();
}

// --- Écriture ---

// Ajoute une ligne à l'historique
function ecrireMouvement(PDO $pdo, string $code, string $quantite, string $motif): void
{
    $requete = $pdo->prepare('INSERT INTO mouvement (code_produit, quantite, motif, login) VALUES (?, ?, ?, ?)');
    $requete->execute([$code, $quantite, $motif, $_SESSION['login']]);
}

// Change la quantité ET écrit l'historique : les deux réussissent, ou aucun (transaction).
// $quantite est négative pour une sortie. Renvoie false si le stock ne le permet pas.
function enregistrerMouvement(PDO $pdo, string $code, string $quantite, string $motif): bool
{
    $pdo->beginTransaction();
    // La condition est dans la requête : deux ventes en même temps ne peuvent pas passer sous zéro
    $requete = $pdo->prepare(
        'UPDATE produit SET quantite = quantite + CAST(? AS DECIMAL(9,3))
         WHERE code = ? AND quantite + CAST(? AS DECIMAL(9,3)) BETWEEN 0 AND ' . QUANTITE_MAX
    );
    $requete->execute([$quantite, $code, $quantite]);
    if ($requete->rowCount() !== 1) {
        $pdo->rollBack();
        return false;
    }
    ecrireMouvement($pdo, $code, $quantite, $motif);
    $pdo->commit();
    return true;
}

// --- Vérification des formulaires ---

// Accepte « 1 200 », « 90,50 » ou « 90.5 ». Renvoie le nombre pour MySQL, ou null s'il est invalide.
function lireNombre(string $texte, int $decimales): ?string
{
    $texte = str_replace([' ', "\u{A0}", "\u{202F}", ','], ['', '', '', '.'], $texte);
    $fin = $decimales > 0 ? "(\\.\\d{1,$decimales})?" : '';
    return preg_match("/^\\d{1,6}$fin$/D", $texte) ? $texte : null;
}

function erreurQuantite(string $unite): string
{
    return UNITES[$unite]['decimales'] === 0
        ? 'doit être un nombre entier, par exemple 12.'
        : 'doit être un nombre, par exemple 12 ou 2,5.';
}

// Renvoie une erreur, ou null si la fiche est correcte
function verifierProduit(array $produit): ?string
{
    if (!preg_match('/^[\p{L}\d._-]{1,10}$/Du', $produit['code'])) {
        return 'Le code doit faire 1 à 10 caractères, sans espace : lettres, chiffres, point ou tiret.';
    }
    if ($produit['designation'] === '' || mb_strlen($produit['designation']) > 50) {
        return 'Le nom doit faire 1 à 50 caractères.';
    }
    if (!isset(UNITES[$produit['unite']])) {
        return 'Choisis une unité dans la liste.';
    }
    if ((float) lireNombre($produit['prix'], 2) <= 0) {
        return 'Le prix doit être un nombre plus grand que 0, par exemple 90 ou 90,50.';
    }
    $decimales = UNITES[$produit['unite']]['decimales'];
    if (lireNombre($produit['minimum'], $decimales) === null) {
        return 'Le minimum ' . erreurQuantite($produit['unite']);
    }
    if (isset($produit['quantite']) && lireNombre($produit['quantite'], $decimales) === null) {
        return 'La quantité ' . erreurQuantite($produit['unite']);
    }
    return null;
}

// --- Affichage ---

// 1200.50 devient « 1 200,50 » et 42.500 devient « 42,5 »
function nombre(string|float $valeur): string
{
    $texte = number_format((float) $valeur, 3, ',', "\u{A0}");
    return rtrim(rtrim($texte, '0'), ',');
}

function prix(string|float $valeur): string
{
    $decimales = fmod((float) $valeur, 1) == 0 ? 0 : 2;
    return number_format((float) $valeur, $decimales, ',', "\u{A0}") . "\u{A0}DA";
}

function prixProduit(array $produit): string
{
    $symbole = UNITES[$produit['unite']]['symbole'];
    return prix($produit['prix']) . ($symbole ? "/$symbole" : '');
}

// « 42,5 kg », ou « 12 » pour un produit vendu à l'unité
function quantite(string|float $valeur, string $unite): string
{
    $symbole = UNITES[$unite]['symbole'];
    return nombre($valeur) . ($symbole ? "\u{A0}$symbole" : '');
}

// Pareil, mais écrit « 12 unités »
function quantiteLongue(string|float $valeur, string $unite): string
{
    if (UNITES[$unite]['symbole'] !== '') {
        return quantite($valeur, $unite);
    }
    return nombre($valeur) . "\u{A0}" . ($valeur >= 2 ? 'unités' : 'unité');
}
