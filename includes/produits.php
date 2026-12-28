<?php
// Produits et mouvements de stock : lecture, vérifications et affichage des nombres.

const RAYONS = [
    'legumes' => 'Fruits et légumes',
    'epicerie' => 'Épicerie',
    'boissons' => 'Boissons',
    'hygiene' => 'Hygiène',
    'maison' => 'Maison',
];

// 'decimales' : on vend 2,5 kilos de riz, mais pas 2,5 bouteilles
const UNITES = [
    'piece' => ['le' => 'la pièce', 'un' => 'pièce', 'des' => 'pièces', 'decimales' => 0],
    'kilo' => ['le' => 'le kilo', 'un' => 'kilo', 'des' => 'kilos', 'decimales' => 3],
    'tas' => ['le' => 'le tas', 'un' => 'tas', 'des' => 'tas', 'decimales' => 0],
    'main' => ['le' => 'la main', 'un' => 'main', 'des' => 'mains', 'decimales' => 0],
    'bouteille' => ['le' => 'la bouteille', 'un' => 'bouteille', 'des' => 'bouteilles', 'decimales' => 0],
    'boite' => ['le' => 'la boîte', 'un' => 'boîte', 'des' => 'boîtes', 'decimales' => 0],
    'paquet' => ['le' => 'le paquet', 'un' => 'paquet', 'des' => 'paquets', 'decimales' => 0],
    'plateau' => ['le' => 'le plateau', 'un' => 'plateau', 'des' => 'plateaux', 'decimales' => 0],
];

// Ce qu'on peut noter sur un produit. 'sens' : ce qui entre ou ce qui sort
const ACTIONS = [
    'vente' => ['bouton' => 'Vendu', 'motif' => 'Vente', 'sens' => '-'],
    'livraison' => ['bouton' => 'Reçu', 'motif' => 'Livraison', 'sens' => ''],
    'abime' => ['bouton' => 'Abîmé', 'motif' => 'Produit abîmé', 'sens' => '-'],
    'perime' => ['bouton' => 'Périmé', 'motif' => 'Produit périmé', 'sens' => '-'],
    'retour' => ['bouton' => 'Rendu par un client', 'motif' => 'Retour client', 'sens' => ''],
    'plus' => ['bouton' => 'Corriger en plus', 'motif' => 'Correction', 'sens' => ''],
    'moins' => ['bouton' => 'Corriger en moins', 'motif' => 'Correction', 'sens' => '-'],
];

const QUANTITE_MAX = 999999;

// --- Lecture ---

// Rangés par nom. $rayon vide : tout le magasin
function chercherProduits(PDO $pdo, string $terme = '', string $rayon = ''): array
{
    // % et _ ont un sens spécial dans LIKE : on les neutralise
    $motif = '%' . addcslashes($terme, '\\%_') . '%';
    $requete = $pdo->prepare(
        "SELECT * FROM produit WHERE (designation LIKE ? OR code LIKE ?) AND (? = '' OR rayon = ?)
         ORDER BY designation COLLATE utf8mb4_unicode_ci" // « Œufs » se range à la lettre O
    );
    $requete->execute([$motif, $motif, $rayon, $rayon]);
    return $requete->fetchAll();
}

// Range les produits dans leur rayon, dans l'ordre du magasin
function rangerParRayon(array $produits): array
{
    $parRayon = array_fill_keys(array_keys(RAYONS), []);
    foreach ($produits as $produit) {
        $parRayon[$produit['rayon']][] = $produit;
    }
    return array_filter($parRayon);
}

function trouverProduit(PDO $pdo, string $code): ?array
{
    $requete = $pdo->prepare('SELECT * FROM produit WHERE code = ?');
    $requete->execute([$code]);
    return $requete->fetch() ?: null;
}

// 'rupture' (épuisé), 'bas' (sous le minimum) ou 'ok'
function etatStock(array $produit): string
{
    if ($produit['quantite'] <= 0) {
        return 'rupture';
    }
    return $produit['quantite'] < $produit['minimum'] ? 'bas' : 'ok';
}

function derniersMouvements(PDO $pdo, int $nombre, int $debut = 0): array
{
    $requete = $pdo->prepare(
        'SELECT mouvement.*, produit.designation, produit.unite
         FROM mouvement JOIN produit ON produit.code = mouvement.code_produit
         ORDER BY date_mouvement DESC, id DESC LIMIT ? OFFSET ?'
    );
    $requete->bindValue(1, $nombre, PDO::PARAM_INT);
    $requete->bindValue(2, $debut, PDO::PARAM_INT);
    $requete->execute();
    return $requete->fetchAll();
}

// L'historique d'un produit, avec ce qu'il restait après chaque mouvement :
// on part de la quantité d'aujourd'hui et on remonte le temps
function historiqueProduit(PDO $pdo, array $produit, int $nombre = 30): array
{
    $requete = $pdo->prepare('SELECT * FROM mouvement WHERE code_produit = ? ORDER BY date_mouvement DESC, id DESC LIMIT ?');
    $requete->bindValue(1, $produit['code']);
    $requete->bindValue(2, $nombre, PDO::PARAM_INT);
    $requete->execute();
    $historique = $requete->fetchAll();
    $reste = (float) $produit['quantite'];
    foreach ($historique as &$mouvement) {
        $mouvement['reste'] = $reste;
        $reste -= (float) $mouvement['quantite'];
    }
    return $historique;
}

function mouvementsDuJour(PDO $pdo, int $nombre): array
{
    return array_filter(
        derniersMouvements($pdo, $nombre),
        fn($mouvement) => date('Y-m-d', strtotime($mouvement['date_mouvement'])) === date('Y-m-d')
    );
}

// --- Écriture ---

// Ajoute une ligne à l'historique
function ecrireMouvement(PDO $pdo, string $code, string $quantite, string $motif): void
{
    $requete = $pdo->prepare('INSERT INTO mouvement (code_produit, quantite, motif, login) VALUES (?, ?, ?, ?)');
    $requete->execute([$code, $quantite, $motif, $_SESSION['login']]);
}

// Change la quantité et l'historique. À utiliser dans une transaction.
// $quantite est négative pour une sortie. Renvoie false si le stock ne le permet pas.
function changerStock(PDO $pdo, string $code, string $quantite, string $motif): bool
{
    // La condition est dans la requête : deux ventes en même temps ne peuvent pas passer sous zéro
    $requete = $pdo->prepare(
        'UPDATE produit SET quantite = quantite + CAST(? AS DECIMAL(9,3))
         WHERE code = ? AND quantite + CAST(? AS DECIMAL(9,3)) BETWEEN 0 AND ' . QUANTITE_MAX
    );
    $requete->execute([$quantite, $code, $quantite]);
    if ($requete->rowCount() !== 1) {
        return false;
    }
    ecrireMouvement($pdo, $code, $quantite, $motif);
    return true;
}

// Les deux changements réussissent, ou aucun (transaction)
function enregistrerMouvement(PDO $pdo, string $code, string $quantite, string $motif): bool
{
    $pdo->beginTransaction();
    if (!changerStock($pdo, $code, $quantite, $motif)) {
        $pdo->rollBack();
        return false;
    }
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
    if (!isset(RAYONS[$produit['rayon']])) {
        return 'Choisis un rayon dans la liste.';
    }
    if (!isset(UNITES[$produit['unite']])) {
        return 'Choisis une unité dans la liste.';
    }
    if ((int) lireNombre($produit['prix'], 0) <= 0) {
        return 'Le prix doit être un nombre entier de francs, par exemple 750.';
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

// --- Photos ---

const DOSSIER_PHOTOS = __DIR__ . '/../photos/';
const TAILLE_MAX_PHOTO = 2 * 1024 * 1024; // 2 Mo
const TYPES_PHOTO = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

// Vérifie la photo envoyée et la range dans photos.
// Renvoie [nom du fichier ou null, erreur ou null].
function enregistrerPhoto(?array $fichier): array
{
    if ($fichier === null || !is_int($fichier['error']) || $fichier['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null]; // la photo est facultative
    }
    if (in_array($fichier['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $fichier['size'] > TAILLE_MAX_PHOTO) {
        return [null, 'La photo est trop lourde : 2 Mo maximum.'];
    }
    if ($fichier['error'] !== UPLOAD_ERR_OK) {
        return [null, 'La photo n’a pas pu être envoyée. Réessaie.'];
    }

    // On regarde le contenu du fichier : son nom peut mentir
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
    if (!isset(TYPES_PHOTO[$type]) || getimagesize($fichier['tmp_name']) === false) {
        return [null, 'La photo doit être une image JPG, PNG ou WebP.'];
    }

    // Un nom au hasard évite d'écraser la photo d'un autre produit
    $nom = 'ajout-' . bin2hex(random_bytes(12)) . '.' . TYPES_PHOTO[$type];
    if (!move_uploaded_file($fichier['tmp_name'], DOSSIER_PHOTOS . $nom)) {
        return [null, 'La photo n’a pas pu être enregistrée. Réessaie.'];
    }
    return [$nom, null];
}

// Efface une photo ajoutée depuis le site. Les photos livrées avec le projet restent.
function supprimerPhoto(?string $photo): void
{
    if ($photo !== null && str_starts_with($photo, 'ajout-') && is_file(DOSSIER_PHOTOS . basename($photo))) {
        unlink(DOSSIER_PHOTOS . basename($photo));
    }
}

// La photo du produit, ou sa première lettre s'il n'en a pas
function photo(array $produit): string
{
    if (!empty($produit['photo'])) {
        return '<img src="' . e('photos/' . rawurlencode($produit['photo'])) . '" alt="" loading="lazy">';
    }
    return '<span class="sans-photo" aria-hidden="true">' . e(mb_strtoupper(mb_substr($produit['designation'], 0, 1))) . '</span>';
}

// --- Affichage ---

// 1200 devient « 1 200 » et 42.500 devient « 42,5 »
function nombre(string|float $valeur): string
{
    $texte = number_format((float) $valeur, 3, ',', "\u{A0}");
    return rtrim(rtrim($texte, '0'), ',');
}

function prix(string|float $valeur): string
{
    return nombre($valeur) . "\u{A0}F";
}

// « 62 kilos », « 1 bouteille »
function quantite(string|float $valeur, string $unite): string
{
    return nombre($valeur) . "\u{A0}" . UNITES[$unite][abs((float) $valeur) >= 2 ? 'des' : 'un'];
}

// « +20 bouteilles » ou « −1,5 kilo »
function variation(array $mouvement): string
{
    return ($mouvement['quantite'] > 0 ? '+' : '−') . quantite(abs($mouvement['quantite']), $mouvement['unite']);
}

// « 14 h 20 »
function heure(string $date): string
{
    return date('G', strtotime($date)) . "\u{A0}h\u{A0}" . date('i', strtotime($date));
}

// « Aujourd’hui, 14 h 20 », « Hier, 9 h 05 », « Samedi, 11 h 15 », puis la date
function quand(string $date): string
{
    $moment = new DateTime($date);
    $jours = (int) (new DateTime($moment->format('Y-m-d')))->diff(new DateTime('today'))->format('%r%a');
    $nom = match (true) {
        $jours === 0 => 'Aujourd’hui',
        $jours === 1 => 'Hier',
        $jours > 1 && $jours < 7 => ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'][$moment->format('w')],
        default => $moment->format('d/m/Y'),
    };
    return $nom . ', ' . heure($date);
}
