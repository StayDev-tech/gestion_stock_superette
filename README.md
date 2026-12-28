# STAY, la supérette du quartier

Un site pour une petite supérette de Yaoundé : les clients regardent les rayons et suivent leur **carnet de crédit**, l'équipe tient le stock. Écrit en PHP et MySQL, sans framework.

![Page d'accueil](docs/accueil.png)

## Pourquoi un carnet de crédit ?

Dans les boutiques de quartier, beaucoup de clients prennent aujourd'hui et paient à la fin du mois. Le boutiquier note tout dans un cahier. Ici, le cahier est dans l'application : quand un achat est mis au carnet, le produit sort du rayon et la dette du client augmente, en une seule fois.

![Le carnet d'une cliente](docs/carnet.png)

## Qui fait quoi

| | Visiteur | Client | Vendeur | Gérant |
|---|---|---|---|---|
| Voir les rayons et les prix | oui | oui | oui | oui |
| Suivre son propre carnet | | oui | | |
| Voir les quantités, noter une vente ou une livraison | | | oui | oui |
| Mettre un achat au carnet, noter un paiement | | | oui | oui |
| Ouvrir un carnet, fixer le crédit maximum, annuler une ligne | | | | oui |
| Gérer les produits et l'équipe | | | | oui |

Un client crée son compte seul et entre tout de suite. Quelqu'un de l'équipe fait une demande, et le gérant l'accepte.

| Les rayons côté équipe | Un produit | Sur téléphone |
|---|---|---|
| ![Produits en rayon et à commander](docs/stock.png) | ![Un produit et son historique](docs/produit.png) | <img src="docs/telephone.png" alt="Le carnet vu par la cliente" width="200"> |

## Installation avec XAMPP

Il faut PHP 8.1 ou plus. Testé avec XAMPP 8.2.

1. Télécharger le projet et placer le dossier dans `C:\xampp\htdocs\`, sous le nom `gestion_stock_superette`.
2. Démarrer **Apache** et **MySQL** dans le panneau XAMPP.
3. Ouvrir http://localhost/phpmyadmin, onglet **Importer**, et choisir `database/superette_stay.sql`. Ce fichier crée la base `superette_stay` avec des exemples.
4. Ouvrir http://localhost/gestion_stock_superette/.

| Compte de démonstration | Mot de passe | Rôle |
|---|---|---|
| `rosine` | `rosine` | Gérante |
| `blaise` | `blaise` | Vendeur |
| `solange` | `solange` | Cliente |

Ces mots de passe servent seulement à essayer le site. Les personnes, les prix et les dettes sont inventés.

Les réglages de connexion à MySQL sont dans `includes/base_de_donnees.php`. Par défaut : utilisateur `root` sans mot de passe, comme dans XAMPP.

## Organisation du code

```
gestion_stock_superette/
├── index.php, rayons.php                   ce que voit un visiteur
├── connexion.php, inscription.php, deconnexion.php, mot_de_passe.php
├── mon_carnet.php                          le carnet vu par le client
├── stock.php, produit.php, journal.php     le stock, un produit, tous les mouvements
├── ajouter.php, modifier.php, supprimer.php
├── carnet.php, client.php                  les carnets et les clients
├── annuler_ligne.php, supprimer_client.php
├── comptes.php, accepter_compte.php, supprimer_compte.php
├── credits.php                             auteurs des photos
├── includes/
│   ├── base_de_donnees.php                 connexion à MySQL
│   ├── session.php                         session, droits d'accès, jeton des formulaires
│   ├── produits.php                        stock, mouvements, vérifications
│   ├── carnet.php                          soldes, achats à crédit, paiements
│   └── comptes.php                         règles des identifiants et mots de passe
├── assets/, photos/
└── database/superette_stay.sql             création de la base
```

## Choix techniques

- **Le stock ne peut pas devenir négatif**, même si deux personnes vendent le dernier article en même temps : la condition est dans la requête `UPDATE` elle-même.
- **Le crédit maximum tient aussi à plusieurs** : la fiche du client est bloquée (`SELECT ... FOR UPDATE`) pendant qu'on ajoute un achat.
- **Le stock, l'historique et le carnet changent ensemble**, dans une transaction : tout réussit, ou rien.
- **Une erreur du carnet se barre, elle ne s'efface pas.** Le produit revient en rayon et la ligne reste visible.
- Le solde n'est pas enregistré : il est recalculé à partir des lignes, il suit donc toujours le carnet.
- Mots de passe hachés avec `password_hash()`, requêtes préparées (PDO) contre les injections SQL, textes échappés contre les failles XSS, jeton contre les attaques CSRF.
- Droits relus dans la base à chaque page : un compte supprimé perd l'accès tout de suite.

## Limites connues

- Supprimer un produit efface aussi son historique. Les lignes du carnet, elles, restent.
- Pas de blocage après plusieurs mots de passe faux.
- Pas de réinitialisation d'un mot de passe oublié.

## Photos

Les photos sont libres de droits ou sous licence Creative Commons. Les auteurs et les licences sont sur la page « Crédits des photos » du site (`credits.php`).
