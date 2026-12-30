# BENITO SPORT — Boutique en ligne d'articles sportifs

Projet académique individuel : site E-Commerce complet développé en **PHP 8.2 natif**, **MySQL** et **PDO**, avec une interface responsive basée sur **Bootstrap 5**. La vente est simulée : aucun paiement bancaire réel n'est intégré.

- **Boutique** : http://localhost/benito_sport/
- **Administration** : http://localhost/benito_sport/admin/dashboard.php
- **Dossier** : `/opt/lampp/htdocs/benito_sport/`

---

## 1. Présentation

BENITO SPORT est une boutique en ligne spécialisée dans les articles sportifs :

- chaussures sportives ;
- maillots et vêtements sportifs ;
- ballons de football et de basketball ;
- fitness et musculation ;
- accessoires sportifs ;
- équipements de basketball.

Fonctionnalités principales :

- page d'accueil, catalogue filtrable, recherche, fiche produit ;
- panier persistant en base, contrôle du stock côté serveur ;
- commande simulée avec transaction SQL et mise à jour du stock ;
- comptes clients, profil, historique et détail des commandes ;
- espace administrateur (tableau de bord, produits, catégories, commandes, utilisateurs, zones de livraison) ;
- livraison nationale en RDC (26 provinces, frais à confirmer, 10 statuts de suivi, historique, numéro de suivi et page publique `suivi.php`) ;
- sécurité : PDO préparé, hachage bcrypt, CSRF, sessions sécurisées, rôles, validation des uploads.

---

## 2. Prérequis

| Élément | Version conseillée |
|---|---|
| Système | Zorin OS / Linux |
| Serveur | XAMPP (Apache + MySQL/MariaDB) |
| PHP | 8.2 |
| Base de données | MySQL / MariaDB |
| Navigateur | Firefox, Chrome ou Chromium |
| Extensions PHP | `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `session`, `json` |

Toutes ces extensions sont fournies par XAMPP par défaut.

---

## 3. Installation sous Zorin OS avec XAMPP

### 3.1 Démarrer les services

```bash
sudo /opt/lampp/lampp start
sudo /opt/lampp/lampp status
```

Vérifier que **Apache** et **MySQL** sont bien indiqués comme « running ».

> En cas de conflit avec un autre serveur web déjà présent, arrêter ce dernier ou changer le port d'Apache (par défaut 80).

### 3.2 Placer le projet

Le projet doit se trouver dans :

```text
/opt/lampp/htdocs/benito_sport/
```

Si vous partez de l'archive ZIP, décompressez-la dans `/opt/lampp/htdocs/` puis vérifiez les permissions :

```bash
sudo chown -R "$USER":www-data /opt/lampp/htdocs/benito_sport
sudo find /opt/lampp/htdocs/benito_sport -type d -exec chmod 775 {} \;
sudo find /opt/lampp/htdocs/benito_sport -type f -exec chmod 664 {} \;
chmod 775 /opt/lampp/htdocs/benito_sport/uploads/produits
```

### 3.3 Créer et importer la base de données

Deux méthodes possibles.

**A. Avec phpMyAdmin (recommandé pour le rapport)**

1. Ouvrir http://localhost/phpmyadmin
2. Onglet **Importer**
3. Sélectionner `database/benito_sport_db.sql`
4. Cliquer sur **Exécuter**

Le script crée automatiquement la base `benito_sport_db`, les 9 tables, les contraintes, les index, les 26 zones provinciales et les données de démonstration.

**B. En ligne de commande**

```bash
/opt/lampp/bin/mysql -uroot < /opt/lampp/htdocs/benito_sport/database/benito_sport_db.sql
```

> ⚠️ Le script SQL commence par `DROP TABLE IF EXISTS`. Il réinitialise donc les tables du projet. Ne l'importez jamais sur une base contenant des données réelles.
>
> Pour faire évoluer une base existante sans la réinitialiser, appliquer `database/migrations/2026_12_17_livraison_rdc.sql` (script idempotent).

### 3.4 Configuration PDO

La configuration est centralisée dans `config/database.php`. Les valeurs par défaut correspondent à une installation XAMPP locale :

```text
DB_HOST = 127.0.0.1
DB_PORT = 3306
DB_NAME = benito_sport_db
DB_USER = root
DB_PASS = (vide)
```

Chaque valeur peut être surchargée par variable d'environnement (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_SOCKET`) sans modifier le code. Pour un autre poste, adaptez ces valeurs, ou définissez-les dans l'environnement Apache/PHP.

### 3.5 Accéder au site

- Boutique : **http://localhost/benito_sport/**
- Administration : **http://localhost/benito_sport/admin/dashboard.php**

---

## 4. Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@benito-sport.cd` | `Admin123!` |
| Client | `client@benito-sport.cd` | `Client123!` |
| Client | `sarah@benito-sport.cd` | `Client123!` |

> Les mots de passe sont stockés hachés avec `password_hash()` (bcrypt). Les valeurs ci-dessus ne servent qu'à la démonstration locale.

Il est possible de créer un nouveau compte depuis http://localhost/benito_sport/utilisateurs/inscription.php.

---

## 5. Structure du projet

```text
benito_sport/
├── index.php                  # Accueil
├── produits.php               # Catalogue + recherche + filtres
├── detail-produit.php         # Fiche produit
├── panier.php                 # Panier (ajout/modif/suppression)
├── commande.php               # Tunnel de commande (transaction)
├── confirmation.php           # Confirmation de commande
├── suivi.php                  # Suivi public par numéro + e-mail
├── utilisateurs/
│   ├── inscription.php
│   ├── connexion.php
│   ├── deconnexion.php
│   ├── profil.php
│   ├── historique.php
│   └── commande-detail.php
├── admin/
│   ├── dashboard.php
│   ├── produits.php
│   ├── ajouter-produit.php
│   ├── modifier-produit.php
│   ├── supprimer-produit.php
│   ├── categories.php
│   ├── commandes.php
│   ├── commande-detail.php
│   ├── livraison-zones.php
│   ├── utilisateurs.php
│   └── includes/
├── config/
│   ├── config.php             # Constantes, sessions, en-têtes
│   └── database.php           # Connexion PDO (singleton)
├── includes/
│   ├── init.php
│   ├── header.php
│   ├── footer.php
│   ├── fonctions.php
│   ├── securite.php
│   ├── livraison.php
│   └── carte_produit.php
├── assets/                    # CSS, JS, Bootstrap, images
│   └── images/produits/photos/ # 26 photos WebP locales + CREDITS.md
├── uploads/produits/          # Images téléversées (non versionnées)
├── database/
│   ├── benito_sport_db.sql    # Script importable
│   └── migrations/
│       └── 2026_12_17_livraison_rdc.sql
├── docs/
│   ├── rapport-academique.md
│   ├── schema-base-de-donnees.md
│   └── guide-demonstration.md
├── tests/
│   ├── test_unites.php
│   ├── test_http.php
│   └── generer_placeholders.php
├── CHECKLIST.md
├── AGENTS.md
└── README.md
```

---

## 6. Tests

Deux suites sont fournies.

### 6.1 Tests unitaires et schéma

```bash
cd /opt/lampp/htdocs/benito_sport
/opt/lampp/bin/php tests/test_unites.php
```

Ils vérifient les fonctions utilitaires, la validation, le CSRF, le hachage des mots de passe, la présence des tables, le moteur InnoDB, les clés étrangères, les index et la résistance aux injections SQL.

### 6.2 Tests d'intégration HTTP

```bash
# 1) Lancer un serveur de test (base de démonstration importée)
cd /opt/lampp/htdocs
/opt/lampp/bin/php -S 127.0.0.1:8099 -t /opt/lampp/htdocs

# 2) Dans un autre terminal
cd /opt/lampp/htdocs/benito_sport
/opt/lampp/bin/php tests/test_http.php
```

Ou, si la base est accessible via un socket ou porte un autre nom :

```bash
DB_SOCKET=/opt/lampp/var/mysql/mysql.sock DB_NAME=benito_sport_db /opt/lampp/bin/php tests/test_http.php
```

Les tests couvrent : pages publiques, inscription/connexion, panier, refus de survente, commande RDC avec décrément de stock et frais à confirmer, suivi public, contrôle de propriété, CSRF, upload invalide, CRUD admin, gestion des zones, 10 statuts et historique, confirmation manuelle des frais, déconnexion.

> Les tests d'intégration créent un compte et une commande de test dans la base. Importez à nouveau le fichier SQL pour revenir à un état de démonstration propre.

Les résultats sont enregistrés dans `tests/resultats/` (JSON).

---

## 7. Sécurité mise en œuvre

1. Requêtes PDO préparées (`ATTR_EMULATE_PREPARES = false`).
2. Validation serveur de toutes les entrées (identifiants, prix, stock, statuts).
3. Échappement HTML systématique via `e()` (anti-XSS).
4. `password_hash()` / `password_verify()` avec bcrypt.
5. Sessions durcies : cookie `HttpOnly`, `SameSite=Lax`, `Secure` sous HTTPS.
6. `session_regenerate_id(true)` après la connexion.
7. Jeton CSRF sur tous les formulaires sensibles.
8. Contrôle des rôles à chaque page admin (`require_admin()`).
9. Contrôle de propriété des commandes et du profil.
10. Téléversements validés par type MIME réel, taille et nom aléatoire.
11. Dossiers `config/`, `includes/`, `database/`, `docs/` interdits par `.htaccess`.
12. `uploads/` interdit l'exécution de code.
13. En-têtes de sécurité (CSP, nosniff, frame-options, referrer-policy).
14. Transactions SQL pour la commande et le stock.

---

## 8. Dépannage

| Problème | Cause fréquente | Solution |
|---|---|---|
| « Service momentanément indisponible » | MySQL non démarré | `sudo /opt/lampp/lampp start` |
| Erreur de connexion PDO | mauvais identifiants / socket | vérifier `config/database.php` ou variables d'environnement |
| Page blanche | erreur PHP masquée | passer `APP_DEBUG=1` dans l'environnement, consulter `storage_errors.log` |
| Images absentes | dossier `uploads/produits` ou `assets/images/produits/photos` non accessible | vérifier les permissions (775) |
| Erreur 403 sur une page admin | compte sans rôle admin | se connecter avec `admin@benito-sport.cd` |
| Jeton CSRF invalide | session expirée | recharger la page et recommencer |
| CSS/JS non chargés | BASE_URL incorrect | vérifier le chemin dans `config/config.php` |
| `php: commande introuvable` | PHP hors PATH | utiliser `/opt/lampp/bin/php` |

---

## 9. Notes pour l'évaluation

- Le paiement est **simulé** (paiement à la livraison), conformément au cahier des charges académique.
- Les 26 produits utilisent des **photographies locales optimisées en WebP** (`assets/images/produits/photos/`) ; les SVG servent d'illustrations de catégories et de repli (`placeholder.svg`). Crédits et licences : `assets/images/produits/photos/CREDITS.md`.
- Aucun secret réel n'est présent dans le code ou le fichier SQL.
- Le rapport académique détaillé se trouve dans `docs/rapport-academique.md`.
- La checklist de conformité se trouve dans `CHECKLIST.md`.
# BENITO_SPORT
