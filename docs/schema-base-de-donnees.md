# Schéma de la base de données — BENITO SPORT

Base : `benito_sport_db` — moteur **InnoDB** — encodage `utf8mb4` / `utf8mb4_unicode_ci`.

Le script importable est `database/benito_sport_db.sql`.

---

## 1. Vue d'ensemble

Six tables couvrent l'ensemble du fonctionnement :

1. `utilisateurs` — comptes clients et administrateurs ;
2. `categories` — rayons du catalogue ;
3. `produits` — articles vendus ;
4. `panier` — lignes de panier persistantes ;
5. `commandes` — en-têtes de commande ;
6. `details_commande` — lignes de commande (instantané des prix).

### Diagramme relationnel

```mermaid
erDiagram
    UTILISATEURS ||--o{ PANIER : possede
    UTILISATEURS ||--o{ COMMANDES : passe
    CATEGORIES ||--o{ PRODUITS : contient
    PRODUITS ||--o{ PANIER : est_ajoute
    PRODUITS ||--o{ DETAILS_COMMANDE : reference
    COMMANDES ||--o{ DETAILS_COMMANDE : compose

    UTILISATEURS {
        int id PK
        varchar nom
        varchar prenom
        varchar email UK
        varchar mot_de_passe
        enum role
        enum statut
        timestamp created_at
        timestamp updated_at
    }
    CATEGORIES {
        int id PK
        varchar nom UK
        varchar slug UK
        text description
        varchar image
        enum statut
    }
    PRODUITS {
        int id PK
        int categorie_id FK
        varchar nom
        varchar slug UK
        text description
        decimal prix
        decimal prix_promo
        varchar image
        varchar marque
        varchar taille
        varchar couleur
        int stock
        enum statut
        tinyint vedette
    }
    PANIER {
        bigint id PK
        char cart_token
        int utilisateur_id FK
        int produit_id FK
        int quantite
        varchar taille
        varchar couleur
    }
    COMMANDES {
        bigint id PK
        varchar numero_commande UK
        int utilisateur_id FK
        varchar nom_complet
        varchar email
        varchar telephone
        varchar adresse
        varchar ville
        decimal sous_total
        decimal frais_livraison
        decimal total
        enum statut
        varchar methode_paiement
    }
    DETAILS_COMMANDE {
        bigint id PK
        bigint commande_id FK
        int produit_id FK
        varchar nom_produit
        decimal prix_unitaire
        int quantite
        decimal sous_total
    }
```

---

## 2. Détail des tables

### 2.1 `utilisateurs`

| Colonne | Type | Rôle |
|---|---|---|
| `id` | INT UNSIGNED PK | identifiant |
| `nom`, `prenom` | VARCHAR(80) | identité |
| `email` | VARCHAR(190) UNIQUE | identifiant de connexion |
| `mot_de_passe` | VARCHAR(255) | hash bcrypt (`password_hash`) |
| `telephone`, `adresse`, `ville`, `code_postal` | VARCHAR | coordonnées |
| `role` | ENUM('client','admin') | autorisations |
| `statut` | ENUM('actif','inactif') | activation du compte |
| `created_at`, `updated_at` | TIMESTAMP | traçabilité |

Index : `uq_utilisateurs_email`, `idx_utilisateurs_role`, `idx_utilisateurs_statut`.

### 2.2 `categories`

| Colonne | Type | Rôle |
|---|---|---|
| `id` | INT UNSIGNED PK | identifiant |
| `nom` | VARCHAR(100) UNIQUE | libellé |
| `slug` | VARCHAR(120) UNIQUE | URL lisible |
| `description` | TEXT | présentation |
| `image` | VARCHAR(255) | illustration |
| `statut` | ENUM('actif','inactif') | visibilité |

### 2.3 `produits`

| Colonne | Type | Rôle |
|---|---|---|
| `id` | INT UNSIGNED PK | identifiant |
| `categorie_id` | INT UNSIGNED FK | catégorie (RESTRICT) |
| `nom`, `slug` | VARCHAR | nom et URL unique |
| `description` | TEXT | description détaillée |
| `prix` | DECIMAL(12,2) | prix de base |
| `prix_promo` | DECIMAL(12,2) NULL | prix promotionnel |
| `image` | VARCHAR(255) | chemin image |
| `marque`, `taille`, `couleur` | VARCHAR | attributs / variantes |
| `stock` | INT | quantité disponible (>= 0) |
| `statut` | ENUM('actif','inactif') | publication |
| `vedette` | TINYINT(1) | mise en avant |
| `created_at`, `updated_at` | TIMESTAMP | traçabilité |

Contraintes : `chk_produits_prix`, `chk_produits_promo`, `chk_produits_stock`.
Index : catégorie, statut, vedette, nom.

### 2.4 `panier`

| Colonne | Type | Rôle |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | ligne |
| `cart_token` | CHAR(32) | identifie le panier (session) |
| `utilisateur_id` | INT UNSIGNED NULL FK | compte éventuel |
| `produit_id` | INT UNSIGNED FK | produit |
| `quantite` | INT UNSIGNED | quantité (> 0) |
| `taille`, `couleur` | VARCHAR(50) | variante choisie |

Contrainte unique : `(cart_token, produit_id, taille, couleur)` → évite les doublons incohérents.
`ON DELETE CASCADE` sur utilisateur et produit.

### 2.5 `commandes`

En-tête de commande. Les coordonnées de livraison sont **copiées** au moment de l'achat.

| Colonne | Type | Rôle |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | identifiant |
| `numero_commande` | VARCHAR(30) UNIQUE | numéro lisible `BS-AAAAMMJJ-XXXXXX` |
| `utilisateur_id` | INT UNSIGNED NULL FK | compte (NULL si invité) |
| `nom_complet`, `email`, `telephone` | VARCHAR | contact |
| `adresse`, `ville`, `code_postal`, `pays` | VARCHAR | livraison |
| `sous_total`, `frais_livraison`, `total` | DECIMAL(12,2) | montants serveur |
| `statut` | ENUM(en_attente, confirmee, expediee, livree, annulee) | suivi |
| `methode_paiement` | VARCHAR(50) | `paiement_livraison` |
| `notes` | TEXT | instructions |
| `created_at`, `updated_at` | TIMESTAMP | traçabilité |

`ON DELETE SET NULL` sur l'utilisateur : la commande est conservée même si le compte est supprimé.

### 2.6 `details_commande`

Lignes de commande avec **instantané** du nom et du prix.

| Colonne | Type | Rôle |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | ligne |
| `commande_id` | BIGINT UNSIGNED FK | commande (CASCADE) |
| `produit_id` | INT UNSIGNED NULL FK | produit (SET NULL) |
| `nom_produit` | VARCHAR(150) | nom figé |
| `prix_unitaire` | DECIMAL(12,2) | prix figé |
| `quantite` | INT UNSIGNED | quantité |
| `taille`, `couleur` | VARCHAR(50) | variante |
| `sous_total` | DECIMAL(12,2) | montant ligne |

Même si un produit change de prix ou est supprimé, l'historique reste exact.

---

## 3. Intégrité et transactions

- Toutes les tables sont en **InnoDB** : support des transactions et des clés étrangères.
- La validation d'une commande exécute dans **une seule transaction** :
  1. verrouillage des lignes du panier (`SELECT ... FOR UPDATE`) ;
  2. relecture du stock réel ;
  3. insertion dans `commandes` ;
  4. insertion dans `details_commande` ;
  5. `UPDATE produits SET stock = stock - ? WHERE id = ? AND stock >= ?` ;
  6. suppression du panier ;
  7. `COMMIT` (ou `ROLLBACK` en cas d'erreur).
- Si `rowCount()` de la mise à jour du stock vaut 0, une exception est levée : aucune commande partielle n'est enregistrée.

---

## 4. Données de démonstration

- 6 catégories, conformes au cahier des charges.
- 26 produits dont 25 actifs et 1 inactif (pour démontrer le filtrage).
- 3 comptes : 1 administrateur, 2 clients.
- 1 commande de démonstration avec 2 lignes, pour illustrer l'historique client.

Les mots de passe sont stockés **hachés** (bcrypt) ; aucun mot de passe en clair n'est présent dans le fichier SQL.
