# Schéma de la base de données — BENITO SPORT

Base : `benito_sport_db` — moteur **InnoDB** — encodage `utf8mb4` / `utf8mb4_unicode_ci`.

Le script importable est `database/benito_sport_db.sql`. Pour une base existante, la migration idempotente `database/migrations/2026_12_17_livraison_rdc.sql` ajoute les objets de livraison sans réinitialiser les données.

---

## 1. Vue d'ensemble

Neuf tables couvrent l'ensemble du fonctionnement :

1. `utilisateurs` — comptes clients et administrateurs ;
2. `categories` — rayons du catalogue ;
3. `produits` — articles vendus ;
4. `zones_livraison` — destinations et tarifs de livraison en RDC ;
5. `panier` — lignes de panier persistantes ;
6. `commandes` — en-têtes de commande (livraison nationale et suivi) ;
7. `details_commande` — lignes de commande (instantané des prix) ;
8. `commande_statuts_historique` — historique des changements de statut ;
9. `paiements` — trace des paiements simulés.

### Diagramme relationnel

```mermaid
erDiagram
    UTILISATEURS ||--o{ PANIER : possede
    UTILISATEURS ||--o{ COMMANDES : passe
    CATEGORIES ||--o{ PRODUITS : contient
    PRODUITS ||--o{ PANIER : est_ajoute
    PRODUITS ||--o{ DETAILS_COMMANDE : reference
    COMMANDES ||--o{ DETAILS_COMMANDE : compose
    COMMANDES }o--o| ZONES_LIVRAISON : vise
    COMMANDES ||--o{ COMMANDE_STATUTS_HISTORIQUE : tracée_par
    COMMANDES ||--o| PAIEMENTS : simulée_par
    UTILISATEURS ||--o{ COMMANDE_STATUTS_HISTORIQUE : auteur

    ZONES_LIVRAISON {
        int id PK
        varchar province UK
        varchar ville UK
        varchar commune UK
        decimal frais
        tinyint confirmation_requise
        enum statut
    }
    COMMANDE_STATUTS_HISTORIQUE {
        bigint id PK
        bigint commande_id FK
        varchar ancien_statut
        varchar nouveau_statut
        varchar commentaire
        int auteur_id FK
    }
    PAIEMENTS {
        bigint id PK
        bigint commande_id FK UK
        varchar methode
        enum statut
        varchar reference
        decimal montant
    }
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
        varchar numero_suivi UK
        int utilisateur_id FK
        int zone_livraison_id FK
        varchar destinataire_nom
        varchar destinataire_telephone
        varchar nom_complet
        varchar email
        varchar telephone
        varchar adresse
        varchar reference_adresse
        varchar ville
        varchar commune_quartier
        varchar province
        decimal sous_total
        decimal frais_livraison
        enum frais_livraison_statut
        decimal total
        enum statut
        varchar methode_paiement
        enum paiement_statut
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
| `numero_suivi` | VARCHAR(40) UNIQUE NULL | numéro public `BS-TRK-XXXXXX` (avec e-mail pour `suivi.php`) |
| `utilisateur_id` | INT UNSIGNED NULL FK | compte (NULL si invité) |
| `destinataire_nom`, `destinataire_telephone` | VARCHAR NULL | personne à contacter sur le lieu de livraison |
| `nom_complet`, `email`, `telephone` | VARCHAR | contact du commandeur |
| `adresse`, `reference_adresse`, `ville`, `commune_quartier`, `code_postal`, `pays` | VARCHAR | adresse complète en RDC (pays par défaut `RD Congo`) |
| `province` | VARCHAR(120) NULL | une des 26 provinces RDC |
| `zone_livraison_id` | INT UNSIGNED NULL FK | zone tarifaire (`zones_livraison`, `ON DELETE SET NULL`) |
| `sous_total`, `frais_livraison`, `total` | DECIMAL(12,2) | montants recalculés côté serveur |
| `frais_livraison_statut` | ENUM('fixe','a_confirmer','offert') | `a_confirmer` si aucune zone tarifée (aucun tarif inventé) |
| `statut` | ENUM 10 valeurs | `en_attente`, `confirmee`, `en_preparation`, `prete_expedition`, `expediee`, `en_transit`, `en_cours_livraison`, `livree`, `echec_livraison`, `annulee` |
| `methode_paiement` | VARCHAR(50) | `paiement_livraison_simule` |
| `paiement_statut` | ENUM('simule','en_attente','confirme','echoue') | état du paiement simulé |
| `notes` | TEXT | instructions |
| `created_at`, `updated_at` | TIMESTAMP | traçabilité |

`ON DELETE SET NULL` sur l'utilisateur et la zone : la commande est conservée même si le compte ou la zone est supprimé(e). Un changement de statut ou de frais passe par `changer_statut_commande()` / l'action admin `frais`, qui alimentent `commande_statuts_historique`.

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

### 2.7 `zones_livraison`

| Colonne | Type | Rôle |
|---|---|---|
| `id` | INT UNSIGNED PK | identifiant |
| `province`, `ville`, `commune` | VARCHAR(120) | destination RDC (unique combinée) |
| `frais` | DECIMAL(12,2) NULL | tarif ; `NULL` ⇒ frais à confirmer (jamais inventé) |
| `delai_min_jours`, `delai_max_jours` | TINYINT UNSIGNED NULL | délai indicatif si renseigné |
| `confirmation_requise` | TINYINT(1) | impose la confirmation manuelle des frais |
| `statut` | ENUM('actif','inactif') | activation de la zone |
| `notes` | VARCHAR(255) NULL | précision (ex. « Tarif à confirmer par BENITO SPORT ») |
| `created_at`, `updated_at` | TIMESTAMP | traçabilité |

26 provinces sont pré-enregistrées avec `frais = NULL` et `confirmation_requise = 1`. L'admin peut créer, modifier ou désactiver une zone, mais **pas la supprimer** (aucune perte silencieuse de référence).

### 2.8 `commande_statuts_historique`

| Colonne | Type | Rôle |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | événement |
| `commande_id` | BIGINT UNSIGNED FK | commande (CASCADE) |
| `ancien_statut` | VARCHAR(50) NULL | statut précédent |
| `nouveau_statut` | VARCHAR(50) NOT NULL | statut atteint (ou `frais_confirmes`) |
| `commentaire` | VARCHAR(255) NULL | motif saisi par l'admin |
| `auteur_id` | INT UNSIGNED NULL FK | administrateur à l'origine (SET NULL) |
| `created_at` | TIMESTAMP | horodatage |

### 2.9 `paiements`

| Colonne | Type | Rôle |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | trace |
| `commande_id` | BIGINT UNSIGNED FK UNIQUE | une trace par commande (CASCADE) |
| `methode` | VARCHAR(50) | `paiement_livraison_simule` |
| `statut` | ENUM('simule','en_attente','confirme','echoue') | état simulé |
| `reference` | VARCHAR(80) NULL | référence de démonstration |
| `montant` | DECIMAL(12,2) | total figé de la commande |
| `notes` | VARCHAR(255) NULL | mention « aucun débit réel » |
| `created_at`, `updated_at` | TIMESTAMP | traçabilité |

---

## 3. Intégrité et transactions

- Toutes les tables sont en **InnoDB** : support des transactions et des clés étrangères.
- La validation d'une commande exécute dans **une seule transaction** :
  1. verrouillage des lignes du panier (`SELECT ... FOR UPDATE`) ;
  2. relecture du stock réel ;
  3. insertion dans `commandes` ;
  4. insertion dans `details_commande` ;
   5. `UPDATE produits SET stock = stock - ? WHERE id = ? AND stock >= ?` ;
   6. insertion de la trace `paiements` (simulée) et du premier événement `commande_statuts_historique` ;
   7. suppression du panier ;
   8. `COMMIT` (ou `ROLLBACK` en cas d'erreur).
- Si `rowCount()` de la mise à jour du stock vaut 0, une exception est levée : aucune commande partielle n'est enregistrée.

---

## 4. Données de démonstration

- 6 catégories, conformes au cahier des charges.
- 26 produits dont 25 actifs et 1 inactif (pour démontrer le filtrage), chacun avec une photographie WebP locale.
- 26 zones provinciales RDC sans tarif inventé (frais à confirmer).
- 3 comptes : 1 administrateur, 2 clients.
- 1 commande de démonstration avec 4 lignes, `numero_suivi = BS-TRK-000001`, 4 événements d'historique et 1 paiement simulé.

Les mots de passe sont stockés **hachés** (bcrypt) ; aucun mot de passe en clair n'est présent dans le fichier SQL.
