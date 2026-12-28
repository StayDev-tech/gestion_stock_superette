<?php
// Les précommandes : le client choisit en ligne, puis vient chercher et payer au magasin.
// Utilise aussi produits.php (le stock) et carnet.php (le paiement à crédit).

const ETATS = [
    'attente' => 'On la prépare',
    'prete' => 'Elle est prête',
    'remise' => 'Récupérée',
    'annulee' => 'Annulée',
];

const COMMANDES_MAX = 2;   // par client en même temps, pour que personne ne bloque tout le stock
const PRODUITS_MAX = 30;   // dans un panier
const OUVERTURE = 8;
const FERMETURE = 20;

// --- Le panier : gardé dans la session, sous la forme [code du produit => quantité] ---

// Les produits du panier avec la quantité voulue et le montant. Un produit retiré du magasin disparaît.
function lignesPanier(PDO $pdo): array
{
    $lignes = [];
    foreach ($_SESSION['panier'] ?? [] as $code => $voulu) {
        $produit = trouverProduit($pdo, (string) $code);
        if (!$produit) {
            unset($_SESSION['panier'][$code]);
            continue;
        }
        $lignes[$produit['code']] = $produit + ['voulu' => $voulu, 'montant' => (int) round($produit['prix'] * $voulu)];
    }
    ksort($lignes); // toujours le même ordre : deux commandes en même temps ne se bloquent pas l'une l'autre
    return $lignes;
}

// Renvoie une erreur, ou null si c'est ajouté
function ajouterAuPanier(PDO $pdo, string $code): ?string
{
    $produit = trouverProduit($pdo, $code);
    if (!$produit) {
        return 'Ce produit n’existe plus.';
    }
    $voulu = ($_SESSION['panier'][$produit['code']] ?? 0) + 1;
    if ($voulu > $produit['quantite']) {
        return "Il n’y a pas assez de « {$produit['designation']} » en rayon pour en prendre plus.";
    }
    if (count($_SESSION['panier'] ?? []) >= PRODUITS_MAX && !isset($_SESSION['panier'][$produit['code']])) {
        return 'Ton panier est plein : ' . PRODUITS_MAX . ' produits au maximum.';
    }
    $_SESSION['panier'][$produit['code']] = (string) $voulu;
    return null;
}

// Lit les quantités du formulaire. 0 retire le produit.
function changerPanier(PDO $pdo, array $quantites): ?string
{
    foreach (lignesPanier($pdo) as $code => $ligne) {
        $saisie = $quantites[$code] ?? null;
        if (!is_string($saisie)) {
            continue;
        }
        $valeur = lireNombre(trim($saisie), UNITES[$ligne['unite']]['decimales']);
        if ($valeur === null) {
            return "{$ligne['designation']} : la quantité " . erreurQuantite($ligne['unite']);
        }
        if ((float) $valeur <= 0) {
            unset($_SESSION['panier'][$code]);
        } else {
            $_SESSION['panier'][$code] = $valeur;
        }
    }
    return null;
}

// --- Les heures de passage ---

// Les heures proposées, d'aujourd'hui à après-demain : ['aujourd’hui' => ['2026-12-28 17:00' => '17 h', ...], ...]
function heuresDePassage(): array
{
    $auPlusTot = new DateTime('+1 hour'); // le temps de préparer
    $jours = [];
    foreach (['aujourd’hui', 'demain', 'après-demain'] as $numero => $nom) {
        for ($heure = OUVERTURE; $heure < FERMETURE; $heure++) {
            $moment = (new DateTime('today'))->modify("+$numero day")->setTime($heure, 0);
            if ($moment >= $auPlusTot) {
                $jours[$nom][$moment->format('Y-m-d H:i')] = "$heure\u{A0}h";
            }
        }
    }
    return $jours;
}

// « aujourd’hui à 17 h », « demain à 9 h », « le 02/01 à 10 h »
function passage(string $date): string
{
    $moment = new DateTime($date);
    $jours = (int) (new DateTime('today'))->diff(new DateTime($moment->format('Y-m-d')))->format('%r%a');
    $nom = match ($jours) {
        -1 => 'hier',
        0 => 'aujourd’hui',
        1 => 'demain',
        2 => 'après-demain',
        default => 'le ' . $moment->format('d/m'),
    };
    return "$nom à " . $moment->format('G') . "\u{A0}h";
}

// --- Lecture ---

// Ajoute à chaque commande ses produits et son total
function avecProduits(PDO $pdo, array $commandes): array
{
    if (!$commandes) {
        return [];
    }
    $numeros = array_column($commandes, 'id');
    $requete = $pdo->prepare(
        'SELECT ligne_commande.*, produit.photo
         FROM ligne_commande LEFT JOIN produit ON produit.code = ligne_commande.code_produit
         WHERE id_commande IN (' . implode(', ', array_fill(0, count($numeros), '?')) . ') ORDER BY ligne_commande.id'
    );
    $requete->execute($numeros);
    $lignes = [];
    foreach ($requete as $ligne) {
        $lignes[$ligne['id_commande']][] = $ligne;
    }
    foreach ($commandes as &$commande) {
        $commande['lignes'] = $lignes[$commande['id']] ?? [];
        $commande['total'] = array_sum(array_column($commande['lignes'], 'montant'));
    }
    return $commandes;
}

function commandesDuClient(PDO $pdo, int $idClient): array
{
    $requete = $pdo->prepare(
        "SELECT * FROM commande WHERE id_client = ? ORDER BY etat IN ('attente', 'prete') DESC, id DESC LIMIT 20"
    );
    $requete->execute([$idClient]);
    return avecProduits($pdo, $requete->fetchAll());
}

// Pour l'équipe : ce qui attend, la commande à remettre le plus tôt d'abord
function commandesEnCours(PDO $pdo): array
{
    return avecProduits($pdo, $pdo->query(
        "SELECT commande.*, client.nom, client.limite FROM commande JOIN client ON client.id = commande.id_client
         WHERE etat IN ('attente', 'prete') ORDER BY passage, commande.id"
    )->fetchAll());
}

function commandesTerminees(PDO $pdo): array
{
    return avecProduits($pdo, $pdo->query(
        "SELECT commande.*, client.nom FROM commande JOIN client ON client.id = commande.id_client
         WHERE etat IN ('remise', 'annulee') ORDER BY commande.id DESC LIMIT 15"
    )->fetchAll());
}

function aUneCommandeEnCours(PDO $pdo, int $idClient): bool
{
    $requete = $pdo->prepare("SELECT COUNT(*) FROM commande WHERE id_client = ? AND etat IN ('attente', 'prete')");
    $requete->execute([$idClient]);
    return $requete->fetchColumn() > 0;
}

// --- Écriture. Ces fonctions renvoient une erreur, ou null si c'est fait. ---

// Bloque la commande jusqu'à la fin de la transaction : deux vendeurs ne peuvent pas la traiter ensemble
function reserverCommande(PDO $pdo, int $id): ?array
{
    $requete = $pdo->prepare('SELECT * FROM commande WHERE id = ? FOR UPDATE');
    $requete->execute([$id]);
    $commande = $requete->fetch();
    return $commande ? avecProduits($pdo, [$commande])[0] : null;
}

function changerEtat(PDO $pdo, int $id, string $etat, ?string $paiement = null): void
{
    $pdo->prepare('UPDATE commande SET etat = ?, paiement = ? WHERE id = ?')->execute([$etat, $paiement, $id]);
}

// Met tout de côté : les produits sortent du stock dès maintenant
function passerCommande(PDO $pdo, int $idClient, array $lignes, string $passage): ?string
{
    return toutOuRien($pdo, function () use ($pdo, $idClient, $lignes, $passage) {
        reserverClient($pdo, $idClient);
        $requete = $pdo->prepare("SELECT COUNT(*) FROM commande WHERE id_client = ? AND etat IN ('attente', 'prete')");
        $requete->execute([$idClient]);
        if ($requete->fetchColumn() >= COMMANDES_MAX) {
            return 'Tu as déjà ' . COMMANDES_MAX . ' commandes en cours. Viens les chercher avant d’en passer une autre.';
        }

        $pdo->prepare('INSERT INTO commande (id_client, passage) VALUES (?, ?)')->execute([$idClient, $passage]);
        $id = (int) $pdo->lastInsertId();
        $ajout = $pdo->prepare(
            'INSERT INTO ligne_commande (id_commande, code_produit, libelle, quantite, montant) VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($lignes as $ligne) {
            if ($ligne['montant'] < 1) {
                return "{$ligne['designation']} : cette quantité est trop petite.";
            }
            if (!changerStock($pdo, $ligne['code'], "-{$ligne['voulu']}", "Précommande n° $id")) {
                return "Il n’y a plus assez de « {$ligne['designation']} » en rayon. Prends-en moins, ou retire-le.";
            }
            $libelle = $ligne['designation'] . ', ' . quantite($ligne['voulu'], $ligne['unite']);
            $ajout->execute([$id, $ligne['code'], $libelle, $ligne['voulu'], $ligne['montant']]);
        }
        return null;
    });
}

function marquerPrete(PDO $pdo, int $id): ?string
{
    $requete = $pdo->prepare("UPDATE commande SET etat = 'prete' WHERE id = ? AND etat = 'attente'");
    $requete->execute([$id]);
    return $requete->rowCount() === 1 ? null : 'Cette commande a déjà été traitée.';
}

// Le client repart avec ses produits. $paiement : 'especes' ou 'carnet'
function remettreCommande(PDO $pdo, int $id, string $paiement): ?string
{
    return toutOuRien($pdo, function () use ($pdo, $id, $paiement) {
        $commande = reserverCommande($pdo, $id);
        if (!$commande || $commande['etat'] !== 'prete') {
            return 'Cette commande a déjà été traitée.';
        }
        if ($paiement === 'carnet') {
            $client = reserverClient($pdo, $commande['id_client']);
            $possible = max(0, $client['limite'] - solde(lignesCarnet($pdo, $client['id'])));
            if ($commande['total'] > $possible) {
                return "La commande fait " . montant($commande['total']) . ", mais {$client['nom']} peut encore prendre " . montant($possible) . ' à crédit.';
            }
            foreach ($commande['lignes'] as $ligne) {
                ecrireLigne($pdo, $client['id'], $ligne['montant'], $ligne['libelle'], $ligne['code_produit'], $ligne['quantite']);
            }
        }
        changerEtat($pdo, $id, 'remise', $paiement);
        return null;
    });
}

// Les produits retournent en rayon. $idClient : rempli quand c'est le client qui annule
function annulerCommande(PDO $pdo, int $id, ?int $idClient = null): ?string
{
    return toutOuRien($pdo, function () use ($pdo, $id, $idClient) {
        $commande = reserverCommande($pdo, $id);
        if (!$commande || ($idClient !== null && $commande['id_client'] !== $idClient)) {
            return 'Cette commande n’existe pas.';
        }
        if ($idClient !== null && $commande['etat'] === 'prete') {
            return 'Ta commande est déjà prête. Si tu ne peux pas venir, préviens le magasin.';
        }
        if (!in_array($commande['etat'], ['attente', 'prete'], true)) {
            return 'Cette commande a déjà été traitée.';
        }
        foreach ($commande['lignes'] as $ligne) {
            // Un produit supprimé du magasin entre-temps n'a plus de rayon où retourner
            if ($ligne['code_produit'] !== null && !changerStock($pdo, $ligne['code_produit'], $ligne['quantite'], "Précommande n° $id annulée")) {
                return "« {$ligne['libelle']} » ne peut pas revenir en rayon.";
            }
        }
        changerEtat($pdo, $id, 'annulee');
        return null;
    });
}
