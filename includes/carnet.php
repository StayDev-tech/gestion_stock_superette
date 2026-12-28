<?php
// Le carnet de crédit : ce que chaque client a pris, payé, et ce qu'il doit encore.

// --- Lecture ---

function trouverClient(PDO $pdo, int $id): ?array
{
    $requete = $pdo->prepare('SELECT * FROM client WHERE id = ?');
    $requete->execute([$id]);
    return $requete->fetch() ?: null;
}

// Le carnet de la personne connectée
function monCarnet(PDO $pdo): ?array
{
    $requete = $pdo->prepare('SELECT * FROM client WHERE login = ?');
    $requete->execute([$_SESSION['login']]);
    return $requete->fetch() ?: null;
}

// Les lignes d'un client, de la plus récente à la plus ancienne
function lignesCarnet(PDO $pdo, int $idClient): array
{
    $requete = $pdo->prepare(
        'SELECT ligne_carnet.*, produit.photo, produit.designation
         FROM ligne_carnet LEFT JOIN produit ON produit.code = ligne_carnet.code_produit
         WHERE id_client = ? ORDER BY date_ligne DESC, ligne_carnet.id DESC'
    );
    $requete->execute([$idClient]);
    return $requete->fetchAll();
}

// Tous les clients, avec leur solde et la date de leur plus vieille dette. Ceux qui doivent le plus d'abord.
function listeClients(PDO $pdo): array
{
    $lignes = $pdo->query('SELECT id_client, montant, date_ligne, annulee FROM ligne_carnet ORDER BY date_ligne DESC, id DESC')
        ->fetchAll(PDO::FETCH_GROUP);
    $clients = $pdo->query('SELECT * FROM client ORDER BY nom')->fetchAll();
    foreach ($clients as &$client) {
        $client['solde'] = solde($lignes[$client['id']] ?? []);
        $client['depuis'] = detteDepuis($lignes[$client['id']] ?? []);
    }
    unset($client);
    usort($clients, fn($a, $b) => $b['solde'] <=> $a['solde']);
    return $clients;
}

// --- Calculs ---

// Ce que le client doit : ses achats moins ses paiements
function solde(array $lignes): int
{
    $valides = array_filter($lignes, fn($ligne) => !$ligne['annulee']);
    return (int) array_sum(array_column($valides, 'montant'));
}

// Un paiement règle d'abord les achats les plus anciens.
// Renvoie la date du premier achat qui n'est pas entièrement payé, ou null si tout est réglé.
function detteDepuis(array $lignes): ?string
{
    $valides = array_filter($lignes, fn($ligne) => !$ligne['annulee']);
    $paye = -array_sum(array_filter(array_column($valides, 'montant'), fn($montant) => $montant < 0));
    foreach (array_reverse($valides) as $ligne) {
        if ($ligne['montant'] < 0) {
            continue;
        }
        if ($ligne['montant'] > $paye) {
            return $ligne['date_ligne'];
        }
        $paye -= $ligne['montant'];
    }
    return null;
}

// « depuis hier », « depuis 3 semaines »
function depuis(string $date): string
{
    $jours = (new DateTime(substr($date, 0, 10)))->diff(new DateTime('today'))->days;
    return 'depuis ' . match (true) {
        $jours === 0 => 'aujourd’hui',
        $jours === 1 => 'hier',
        $jours < 14 => "$jours jours",
        $jours < 60 => intdiv($jours, 7) . ' semaines',
        default => intdiv($jours, 30) . ' mois',
    };
}

function montant(int $valeur): string
{
    return ($valeur < 0 ? '−' : '') . prix(abs($valeur));
}

// --- Écriture. Ces fonctions renvoient une erreur, ou null si c'est noté. ---

// Bloque la ligne du client jusqu'à la fin de la transaction :
// deux achats en même temps ne peuvent pas dépasser la limite ensemble
function reserverClient(PDO $pdo, int $id): ?array
{
    $requete = $pdo->prepare('SELECT * FROM client WHERE id = ? FOR UPDATE');
    $requete->execute([$id]);
    return $requete->fetch() ?: null;
}

function ecrireLigne(PDO $pdo, int $idClient, int $montant, string $libelle, ?string $code = null, ?string $quantite = null): void
{
    $requete = $pdo->prepare(
        'INSERT INTO ligne_carnet (id_client, montant, libelle, code_produit, quantite, login) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $requete->execute([$idClient, $montant, $libelle, $code, $quantite, $_SESSION['login']]);
}

// Lance une écriture dans une transaction : si elle renvoie une erreur, rien n'est gardé
function toutOuRien(PDO $pdo, callable $ecriture): ?string
{
    $pdo->beginTransaction();
    try {
        $erreur = $ecriture();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    $erreur === null ? $pdo->commit() : $pdo->rollBack();
    return $erreur;
}

// Le produit sort du rayon et le montant va sur le carnet, au prix du jour
function acheterACredit(PDO $pdo, int $idClient, array $produit, string $quantite): ?string
{
    return toutOuRien($pdo, function () use ($pdo, $idClient, $produit, $quantite) {
        $client = reserverClient($pdo, $idClient);
        if (!$client) {
            return 'Choisis un client dans la liste.';
        }
        $montant = (int) round($produit['prix'] * $quantite);
        if ($montant < 1) {
            return 'Cette quantité est trop petite.';
        }
        $possible = $client['limite'] - solde(lignesCarnet($pdo, $idClient));
        if ($montant > $possible) {
            return "Cet achat fait " . montant($montant) . ", mais {$client['nom']} peut encore prendre " . montant(max(0, $possible)) . ' à crédit.';
        }
        if (!changerStock($pdo, $produit['code'], "-$quantite", "Carnet : {$client['nom']}")) {
            return 'Il reste seulement ' . quantite($produit['quantite'], $produit['unite']) . ' en rayon.';
        }
        $libelle = $produit['designation'] . ', ' . quantite($quantite, $produit['unite']);
        ecrireLigne($pdo, $idClient, $montant, $libelle, $produit['code'], $quantite);
        return null;
    });
}

function noterPaiement(PDO $pdo, int $idClient, string $saisie): ?string
{
    $somme = (int) lireNombre($saisie, 0);
    if ($somme <= 0) {
        return 'Le paiement doit être un nombre entier de francs, par exemple 5000.';
    }
    return toutOuRien($pdo, function () use ($pdo, $idClient, $somme) {
        if (!reserverClient($pdo, $idClient)) {
            return 'Ce client n’existe pas.';
        }
        $solde = solde(lignesCarnet($pdo, $idClient));
        if ($somme > $solde) {
            return 'C’est plus que la dette : il reste ' . montant($solde) . ' à payer.';
        }
        ecrireLigne($pdo, $idClient, -$somme, 'Paiement en espèces');
        return null;
    });
}

// Barre une ligne notée par erreur. Pour un achat, le produit revient en rayon.
function annulerLigne(PDO $pdo, array $ligne): ?string
{
    return toutOuRien($pdo, function () use ($pdo, $ligne) {
        $client = reserverClient($pdo, $ligne['id_client']);
        if ($ligne['montant'] > solde(lignesCarnet($pdo, $ligne['id_client']))) {
            return 'Cet achat est déjà payé, au moins en partie. Annule d’abord le paiement.';
        }
        $requete = $pdo->prepare('UPDATE ligne_carnet SET annulee = 1 WHERE id = ? AND annulee = 0');
        $requete->execute([$ligne['id']]);
        if ($requete->rowCount() !== 1) {
            return 'Cette ligne est déjà annulée.';
        }
        if ($ligne['code_produit'] !== null && !changerStock($pdo, $ligne['code_produit'], $ligne['quantite'], "Annulé : {$client['nom']}")) {
            return 'Le produit ne peut pas revenir en rayon.';
        }
        return null;
    });
}
