# AGENTS.md — Règles et contexte du projet BENITO SPORT

Ce fichier aide toute personne (ou agent IA) qui reprend le projet. Il décrit les
règles, les conventions et les commandes utiles. Il doit rester à jour.

## 1. Nature du projet

- Projet académique individuel : boutique E-Commerce **BENITO SPORT**.
- Stack imposée : **PHP 8.2 natif**, **MySQL/MariaDB**, **PDO**, HTML5, CSS3,
  **Bootstrap 5**, JavaScript.
- Interdits : Laravel, WordPress, Node.js backend, tout framework masquant PHP natif.
- Paiement **simulé** uniquement (aucun paiement bancaire réel).

## 2. Emplacement et URL

- Dossier : `/opt/lampp/htdocs/benito_sport/`
- URL locale : `http://localhost/benito_sport/`
- Admin : `http://localhost/benito_sport/admin/dashboard.php`
- Base : `benito_sport_db`

## 3. Environnement vérifié

- PHP CLI : `/opt/lampp/bin/php` (8.2.12). `php` n'est pas dans le PATH.
- Modules présents : `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `session`, `json`.
- MySQL client : `/opt/lampp/bin/mysql` (MariaDB 10.4).
- Apache/MySQL XAMPP nécessitent `sudo` pour démarrer (pas de sudo sans mot de passe).
- Pour tester sans toucher au système, on peut lancer une instance MariaDB isolée dans
  `/tmp/opencode/bsdb` sur un socket dédié et un serveur PHP `-S` sur le port 8099.

## 4. Conventions de code

- `declare(strict_types=1);` en tête de chaque fichier PHP.
- Point d'entrée commun : `require_once __DIR__ . '/../includes/init.php';`
  (les pages dans `admin/` et `utilisateurs/` remontent d'un niveau).
- Accès base **toujours** via `db()` (PDO singleton) et **requêtes préparées**.
- Ne jamais faire confiance aux entrées : valider côté serveur.
- Sorties HTML **toujours** échappées via `e()`.
- Formulaires sensibles : `csrf_field()` à l'émission, `csrf_verifier()` à la réception.
- Pages protégées : `require_login()` pour les clients, `require_admin()` pour l'admin.
- Les prix et totaux sont recalculés côté serveur ; jamais depuis le navigateur.
- Aucun commentaire décoratif inutile ; commentaires utiles en français.
- Ne jamais committer de secrets, mots de passe en clair, `.env`, logs ou uploads.

## 5. Base de données

Tables : `utilisateurs`, `categories`, `produits`, `panier`, `commandes`,
`details_commande`. Moteur InnoDB, clés étrangères et index. Le fichier
`database/benito_sport_db.sql` est **importable** et **réinitialise** les tables du
projet (ne pas l'importer sur des données réelles).

## 6. Commandes utiles

```bash
# Linter tous les fichiers PHP
cd /opt/lampp/htdocs/benito_sport
find . -name '*.php' -type f -exec /opt/lampp/bin/php -l {} \;

# Démarrer XAMPP (nécessite sudo)
sudo /opt/lampp/lampp start

# Importer la base
/opt/lampp/bin/mysql -uroot < database/benito_sport_db.sql

# Tests unitaires
/opt/lampp/bin/php tests/test_unites.php

# Tests HTTP (serveur de test séparé)
cd /opt/lampp/htdocs && /opt/lampp/bin/php -S 127.0.0.1:8099 -t /opt/lampp/htdocs
cd /opt/lampp/htdocs/benito_sport && /opt/lampp/bin/php tests/test_http.php
```

## 7. Règles de sécurité à ne jamais casser

- Pas de concaténation d'entrées utilisateur dans le SQL.
- Pas de `echo` d'une valeur non échappée.
- Pas de suppression de la vérification CSRF sur les POST sensibles.
- Pas de suppression de `require_admin()` dans `admin/`.
- Pas de stockage d'un mot de passe autrement qu'avec `password_hash()`.
- Pas d'exécution de PHP dans `uploads/` (protégé par `.htaccess`).
- Ne pas exposer `config/`, `includes/`, `database/`, `docs/` (protégés par `.htaccess`).

## 8. Opérations nécessitant une autorisation humaine

- Toute suppression de données ou réinitialisation de base réelle.
- Toute modification risquée de XAMPP ou du système.
- Toute publication publique du projet ou de secrets.
- Toute création de compte externe ou opération payante.
- Tout `git push` vers un dépôt distant (dépôt distant non configuré à ce jour).

## 9. État du projet

Voir `CHECKLIST.md` pour le détail. Résumé :

- Toutes les fonctionnalités obligatoires sont implémentées, y compris la livraison
  nationale RDC (26 provinces, frais à confirmer, 10 statuts, suivi public, historique).
- 26 photographies produits WebP locales dans `assets/images/produits/photos/`
  avec crédits et licences dans `CREDITS.md`.
- Tests : `test_unites.php` (45) et `test_http.php` (84) réussis sur un environnement
  PHP 8.2 + MariaDB isolés (base `benito_sport_stage`).
- Base réelle XAMPP `benito_sport_db` migrée sans suppression vers 9 tables et
  26 chemins WebP via `database/migrations/2026_12_17_livraison_rdc.sql` puis
  `database/migrations/2026_12_28_photos_webp.sql` ; `AddType image/webp .webp`
  configuré dans `.htaccess`.
- Les services XAMPP réels n'ont pas pu être démarrés dans la session de build
  (permissions), mais la configuration cible est documentée et standard.
- Dépôt Git local initialisé ; dépôt distant non créé.
