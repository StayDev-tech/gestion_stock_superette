# Gestion de stock d'une supérette

Application web pour suivre le stock d'un petit magasin : ce qui arrive, ce qui part, et ce qu'il faut commander. Écrite en PHP et MySQL, sans framework.

![Page du stock, avec les produits à commander](docs/stock.png)

## Fonctionnalités

- **Alertes** : un produit sous son minimum passe dans « À commander », en jaune s'il en reste, en rouge s'il n'y en a plus.
- **Entrées et sorties** : livraison, vente, perte. La quantité se met à jour et chaque mouvement garde sa date, son motif et son auteur.
- **Vente à l'unité, au kilo ou au mètre** : 2,5 kg de sucre, mais pas 2,5 savons.
- **Valeur du stock** calculée en dinars.
- **Inscription** depuis la page de connexion, avec l'accord du gérant.

| | Gérant | Vendeur |
|---|---|---|
| Voir et rechercher dans le stock | oui | oui |
| Noter une entrée ou une sortie | oui | oui |
| Ajouter, modifier, supprimer un produit | oui | non |
| Accepter, créer et supprimer des comptes | oui | non |

| Entrée ou sortie | Connexion | Téléphone |
|---|---|---|
| ![Formulaire et derniers mouvements](docs/mouvement.png) | ![Page de connexion](docs/connexion.png) | <img src="docs/telephone.png" alt="Stock sur téléphone" width="200"> |

## Technologies

PHP 8.1 ou plus (PDO), MySQL / MariaDB, HTML, CSS et un peu de JavaScript. Testé avec XAMPP 8.2.

## Installation avec XAMPP

1. Télécharger le projet et placer le dossier dans `C:\xampp\htdocs\`, sous le nom `gestion_stock_superette`.
2. Démarrer **Apache** et **MySQL** dans le panneau XAMPP.
3. Ouvrir http://localhost/phpmyadmin, onglet **Importer**, et choisir `database/shop.sql`. Ce fichier crée la base `shop` et des données d'exemple.
4. Ouvrir http://localhost/gestion_stock_superette/.

| Compte de démonstration | Mot de passe | Rôle |
|---|---|---|
| `gerant` | `gerant` | Gérant |
| `vendeur` | `vendeur` | Vendeur |

Ces mots de passe sont à changer dès la première connexion (**Mon mot de passe**).

Les réglages de connexion à MySQL sont dans `includes/base_de_donnees.php`. Par défaut : utilisateur `root` sans mot de passe, comme dans XAMPP.

## Organisation du code

```
gestion_stock_superette/
├── connexion.php, inscription.php, deconnexion.php
├── stock.php                  liste, recherche et produits à commander
├── mouvement.php              entrées, sorties et historique
├── ajouter.php, modifier.php, supprimer.php
├── comptes.php, accepter_compte.php, supprimer_compte.php
├── mot_de_passe.php
├── includes/                  code partagé
│   ├── base_de_donnees.php    connexion à MySQL
│   ├── session.php            session, droits d'accès, jeton des formulaires
│   ├── produits.php           stock, mouvements, vérifications
│   └── comptes.php            règles des identifiants et mots de passe
├── assets/                    CSS, JavaScript et images
└── database/shop.sql          création de la base
```

## Choix techniques

- **Le stock ne peut pas devenir négatif**, même si deux personnes vendent le dernier article en même temps : la condition est dans la requête `UPDATE` elle-même.
- **La quantité et l'historique changent ensemble**, dans une transaction : les deux réussissent, ou aucun.
- Mots de passe hachés avec `password_hash()`.
- Requêtes préparées (PDO) contre les injections SQL, textes échappés contre les failles XSS, jeton contre les attaques CSRF.
- Droits relus dans la base à chaque page : un compte supprimé perd l'accès tout de suite.

## Limites connues

- Supprimer un produit efface aussi son historique.
- Pas de blocage après plusieurs mots de passe faux.
- L'historique affiche seulement les 10 derniers mouvements.
