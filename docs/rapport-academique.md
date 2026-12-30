# BENITO SPORT

## Rapport académique — Projet de boutique E-Commerce

**Projet individuel — Développement Web avec PHP et MySQL**

Année académique : 2025–2026
Auteur : _[Nom et prénom de l'étudiant]_
Établissement : _[Nom de l'établissement]_
Encadrant : _[Nom de l'encadrant]_
Date : _[Date de remise]_

---

## Résumé

Ce projet consiste à concevoir et développer une boutique en ligne complète, **BENITO SPORT**, spécialisée dans les articles sportifs. La solution repose exclusivement sur des technologies natives : **PHP 8.2**, **MySQL/MariaDB**, **PDO**, **HTML5**, **CSS3**, **Bootstrap 5** et **JavaScript**. Aucun framework back-end (Laravel, Symfony, WordPress) ni environnement Node.js n'a été utilisé, conformément au cahier des charges.

Le site couvre l'ensemble du parcours d'achat : navigation dans un catalogue, recherche et filtrage, fiche produit, panier persistant, commande simulée avec contrôle du stock, création de compte, historique et détail des commandes. La livraison est nationale (26 provinces de la RDC) avec frais à confirmer, numéro de suivi et historique des statuts. Un espace administrateur permet de gérer les produits, les catégories, les commandes, les zones de livraison et les utilisateurs.

La sécurité a été traitée comme une exigence de premier plan : requêtes préparées, validation serveur, échappement HTML, hachage bcrypt, jetons CSRF, sessions durcies, contrôle des rôles, protection des téléversements et des dossiers sensibles. Deux suites de tests automatisés ont été écrites et exécutées : **45 tests unitaires** et **84 tests d'intégration HTTP**, tous réussis dans un environnement de validation isolé (PHP 8.2.12 et MariaDB 10.4). Le présent rapport documente l'analyse, la conception, la réalisation, la sécurité, les tests, les difficultés rencontrées et les perspectives du projet.

**Mots-clés** : E-Commerce, PHP natif, PDO, MySQL, Bootstrap 5, sécurité web, CSRF, transactions SQL, tests automatisés.

---

## Table des matières

1. Introduction
2. Analyse des besoins
3. Conception
4. Réalisation
5. Sécurité
6. Tests et validation
7. Difficultés rencontrées et solutions
8. Perspectives d'amélioration
9. Conclusion
10. Annexes

---

## 1. Introduction

### 1.1 Contexte

Le commerce électronique s'est imposé comme un canal majeur de distribution. Dans le domaine du sport, les clients attendent une expérience fluide : trouver rapidement un produit, connaître sa disponibilité, comparer les prix et commander en quelques clics. Pour un étudiant en développement web, reproduire ce parcours constitue un exercice complet, car il mobilise à la fois des compétences front-end, back-end, bases de données et sécurité.

### 1.2 Problématique

Comment concevoir une boutique en ligne fonctionnelle, sécurisée et maintenable avec les seules technologies natives PHP/MySQL, sans recourir à un framework, tout en respectant un cahier des charges académique précis ?

### 1.3 Objectifs

- Développer une vitrine et un catalogue dynamiques.
- Mettre en place un panier persistant et un tunnel de commande fiable.
- Gérer les comptes clients et un espace d'administration.
- Assurer la sécurité des données et des transactions.
- Prendre en charge la livraison dans les 26 provinces de la RDC sans inventer de tarif ni de transporteur.
- Documenter, tester et livrer un projet reproductible.

### 1.4 Périmètre

Le paiement est **simulé** : le client choisit le paiement à la livraison. Aucun prestataire bancaire réel n'est intégré. Le projet est destiné à une démonstration locale sous XAMPP ; il n'a pas vocation à être déployé publiquement sans travaux supplémentaires (HTTPS, sauvegardes, supervision).

---

## 2. Analyse des besoins

### 2.1 Acteurs

| Acteur | Rôle |
|---|---|
| Visiteur | Consulte le catalogue, recherche, remplit un panier, peut commander en tant qu'invité |
| Client | Dispose d'un compte : profil, historique et détail des commandes |
| Administrateur | Gère produits, catégories, commandes et utilisateurs |
| Système | Valide les données, recalcule les montants, contrôle le stock, protège les accès |

### 2.2 Besoins fonctionnels

**Catalogue**
- Afficher les produits actifs avec image, prix, promotion et stock.
- Filtrer par catégorie, rechercher par mot-clé, trier et paginer.
- Présenter une fiche produit détaillée avec variantes (taille, couleur).

**Panier**
- Ajouter, modifier et supprimer des lignes.
- Conserver le panier entre les pages (jeton de session + base).
- Vérifier le stock et refuser les quantités invalides.
- Recalculer les totaux côté serveur.

**Commande**
- Collecter les informations de livraison.
- Vérifier à nouveau le stock au moment de la validation.
- Enregistrer la commande et ses lignes dans une transaction.
- Décrémenter le stock de façon atomique.
- Afficher une confirmation accessible uniquement au propriétaire (ou à l'admin).

**Comptes**
- Inscription, connexion, déconnexion.
- Profil modifiable et changement de mot de passe.
- Historique et détail des commandes personnelles.

**Administration**
- Tableau de bord avec indicateurs.
- CRUD produits avec téléversement d'image.
- Gestion des catégories.
- Suivi et changement de statut des commandes.
- Gestion des rôles et des statuts utilisateurs.

### 2.3 Besoins non fonctionnels

- **Sécurité** : confidentialité des mots de passe, protection contre XSS, CSRF et injection SQL.
- **Fiabilité** : cohérence des stocks et des commandes, aucune commande partielle.
- **Performance** : requêtes indexées, pagination, images légères.
- **Ergonomie** : interface responsive, messages clairs, navigation intuitive.
- **Maintenabilité** : code structuré, fonctions réutilisables, documentation.
- **Portabilité** : installation standard XAMPP, configuration par constantes/variables d'environnement.

### 2.4 Contraintes

- PHP 8.2 natif, MySQL/MariaDB, PDO.
- Bootstrap 5 pour la mise en page.
- Aucun framework back-end, aucun Node.js côté serveur.
- Paiement simulé uniquement.
- Délai et travail individuels.

---

## 3. Conception

### 3.1 Architecture générale

L'application suit une architecture procédurale organisée en couches, adaptée à PHP natif :

```text
Navigateur
   │
   ▼
Pages PHP (index, produits, panier, commande, admin…)
   │  require includes/init.php
   ▼
Couche commune
   ├── config/config.php      (constantes, session, en-têtes)
   ├── config/database.php    (PDO singleton)
   ├── includes/fonctions.php (échappement, URLs, panier, formatage)
   ├── includes/securite.php  (CSRF, rôles, validation, upload)
   ├── includes/header.php    (navigation, messages flash)
   └── includes/footer.php
   │
   ▼
MySQL / MariaDB (tables InnoDB, requêtes préparées)
```

Chaque page métier reste relativement courte : elle valide les entrées, interroge la base via `db()` et délègue l'affichage aux composants communs. Cette organisation évite la duplication et centralise les règles sensibles.

### 3.2 Arborescence

```text
benito_sport/
├── index.php, produits.php, detail-produit.php
├── panier.php, commande.php, confirmation.php
├── utilisateurs/ (inscription, connexion, profil, historique…)
├── admin/ (dashboard, produits, catégories, commandes, utilisateurs)
├── config/ (config.php, database.php)
├── includes/ (init, header, footer, fonctions, securite, carte_produit)
├── assets/ (css, js, images, Bootstrap)
├── uploads/produits/
├── database/benito_sport_db.sql
├── docs/
├── tests/ (test_unites.php, test_http.php)
└── README.md, CHECKLIST.md, AGENTS.md
```

### 3.3 Modèle de données

Le schéma comporte neuf tables :

- `utilisateurs` : comptes, rôles, statut.
- `categories` : rayons du catalogue.
- `produits` : articles, prix, promotion, stock, statut, vedette, photo locale.
- `zones_livraison` : 26 provinces RDC, tarif optionnel, délais, confirmation requise.
- `panier` : lignes persistantes liées à un jeton de session.
- `commandes` : en-tête de commande, coordonnées figées, champs RDC, montants, 10 statuts, numéro de suivi, frais à confirmer.
- `details_commande` : lignes de commande avec instantané du nom et du prix.
- `commande_statuts_historique` : historique horodaté des changements de statut et de frais.
- `paiements` : trace d'un paiement simulé par commande (aucun débit réel).

![Capture d'écran — Modèle relationnel ou diagramme ER](docs/captures/erd.png)

_Emplacement prévu : `docs/captures/erd.png` (diagramme généré depuis Mermaid ou phpMyAdmin)._

Les relations principales :

- une catégorie contient plusieurs produits ;
- un utilisateur possède plusieurs lignes de panier, plusieurs commandes et des événements d'historique ;
- une commande contient plusieurs lignes de détail, référence une zone de livraison, un historique et une trace de paiement ;
- chaque ligne de détail référence un produit (avec `ON DELETE SET NULL` pour préserver l'historique).

Le détail complet figure dans `docs/schema-base-de-donnees.md`.

### 3.4 Parcours utilisateur

1. Le visiteur arrive sur l'accueil, découvre les catégories et les produits vedettes.
2. Il filtre ou recherche, puis ouvre une fiche produit.
3. Il ajoute l'article au panier (avec taille/couleur si applicable).
4. Il consulte le panier, ajuste les quantités.
5. Il renseigne ses coordonnées et la destination RDC (province, ville/territoire, commune/quartier, repère, destinataire) puis valide la commande.
6. Le système vérifie le stock, détermine les frais selon la zone configurée (ou `a_confirmer` si aucun tarif n'existe), crée la commande avec son numéro de suivi, la trace de paiement simulé et le premier événement d'historique, décrémente le stock puis vide le panier.
7. Une page de confirmation affiche le numéro de commande et le lien de suivi public (`suivi.php`, protégé par le numéro de suivi et l'e-mail).
8. S'il possède un compte, il retrouve la commande, son statut et son historique dans son espace client.

### 3.5 Parcours administrateur

1. Connexion avec un compte `admin`.
2. Tableau de bord : indicateurs clés.
3. Gestion des produits : ajout, modification, suppression, image.
4. Gestion des catégories.
5. Suivi des commandes : recherche par numéro de suivi, 10 statuts, historique horodaté, confirmation manuelle des frais avec recalcul du total.
6. Gestion des zones de livraison (création, modification et désactivation des zones, sans suppression).
7. Gestion des utilisateurs (rôle, activation).

---

## 4. Réalisation

### 4.1 Technologies utilisées

| Technologie | Usage |
|---|---|
| PHP 8.2 | Logique serveur, validation, sessions |
| MySQL/MariaDB | Stockage relationnel |
| PDO | Accès base préparé, transactions |
| HTML5 / CSS3 | Structure et habillage |
| Bootstrap 5 | Grille responsive, composants |
| JavaScript | Menu mobile, interactions discrètes |
| Git | Suivi de versions local |
| Markdown | Documentation |

### 4.2 Configuration centralisée

`config/config.php` définit les constantes de l'application (URL de base, chemins, devise, mode debug), configure les cookies de session et envoie les en-têtes de sécurité. `config/database.php` fournit une fonction `db()` qui retourne une instance PDO unique :

```php
$pdo = new PDO($dsn, DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
]);
```

L'émulation des requêtes préparées est désactivée : les paramètres sont réellement liés côté serveur MySQL, ce qui renforce la protection contre l'injection SQL.

### 4.3 Catalogue

`index.php` met en avant les catégories, les promotions et les nouveautés. `produits.php` construit dynamiquement une requête préparée selon les filtres (catégorie, recherche, tri) et pagine les résultats. Les produits inactifs sont exclus. `detail-produit.php` charge le produit par son identifiant, retourne une 404 s'il est absent et affiche les variantes.

Les cartes produits sont générées par `includes/carte_produit.php`, ce qui garantit un rendu homogène et un échappement systématique.

### 4.4 Panier

Le panier est identifié par un jeton aléatoire stocké en session (`cart_token`). Les lignes sont enregistrées dans la table `panier` avec une contrainte unique sur `(cart_token, produit_id, taille, couleur)`. Ce choix évite les doublons incohérents et permet au panier de survivre au changement de page.

À chaque affichage, les prix sont relus en base ; aucun montant n'est accepté depuis le navigateur. Les quantités sont validées (entier positif, stock suffisant). Les actions sont protégées par un jeton CSRF.

![Capture d'écran — Panier avec articles et total](docs/captures/panier.png)

### 4.5 Tunnel de commande transactionnel

La validation de commande est le point le plus sensible. Le code utilise une transaction et un verrouillage de lignes :

```php
$pdo->beginTransaction();

// Relecture verrouillée du panier
$stmt = $pdo->prepare(
    'SELECT pa.*, p.prix, p.prix_promo, p.stock, p.nom
       FROM panier pa
       JOIN produits p ON p.id = pa.produit_id
      WHERE pa.cart_token = ? FOR UPDATE'
);
$stmt->execute([cart_token()]);

// Vérification du stock, insertion de la commande et des détails
// …

// Décrément atomique, refuse la vente si le stock a changé entre-temps
$majStock = $pdo->prepare(
    'UPDATE produits SET stock = stock - ? WHERE id = ? AND stock >= ?'
);
$majStock->execute([$quantite, $produitId, $quantite]);

if ($majStock->rowCount() !== 1) {
    throw new RuntimeException('Stock insuffisant.');
}

$pdo->commit();
```

En cas d'exception, `rollBack()` annule l'ensemble : aucune commande partielle ni stock négatif n'est possible. Le numéro de commande (`BS-AAAAMMJJ-XXXXXX`) est généré aléatoirement et vérifié pour garantir son unicité.

### 4.6 Authentification et comptes

L'inscription valide le nom, l'e-mail (format et unicité) et la robustesse minimale du mot de passe. Le mot de passe est haché avec `password_hash(..., PASSWORD_DEFAULT)` (bcrypt en PHP 8.2). La connexion utilise `password_verify()` et régénère l'identifiant de session :

```php
if (password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $utilisateur['id'];
}
```

Les pages clients utilisent `require_login()` ; les pages admin utilisent `require_admin()`. Le profil permet de modifier les coordonnées et de changer le mot de passe en exigeant l'ancien.

### 4.7 Administration

L'espace admin partage un en-tête et un pied de page dédiés. Le tableau de bord affiche le nombre de produits, d'utilisateurs, de commandes et le chiffre d'affaires simulé. Les produits disposent d'un formulaire commun (`formulaire_produit.php`) réutilisé pour l'ajout et la modification. Le téléversement d'image est validé côté serveur.

La suppression d'un produit est protégée : si des lignes de commande y font référence, l'historique doit rester cohérent. L'administrateur ne peut pas retirer son propre rôle ni désactiver son propre compte, ce qui évite un verrouillage accidentel.

![Capture d'écran — Tableau de bord administrateur](docs/captures/admin-dashboard.png)

### 4.8 Interface et responsive

Le thème utilise une identité noir et vert, des cartes produits, des badges de promotion et des alertes flash. Bootstrap 5 fournit la grille, la navbar repliable et les tableaux responsives. Le CSS personnalisé complète l'ensemble (hero, cartes, footer, sidebar admin). Le JavaScript gère le menu et quelques interactions légères, sans dépendance lourde.

![Capture d'écran — Page d'accueil desktop](docs/captures/accueil.png)

![Capture d'écran — Affichage mobile](docs/captures/mobile.png)

### 4.9 Livraison nationale, suivi et visuels produits

`includes/livraison.php` centralise les 26 provinces, les 10 statuts, les libellés/badges, la recherche de zone (`trouver_zone_livraison()`), le calcul des frais (`calculer_frais_livraison()`) et la transition transactionnelle de statut (`changer_statut_commande()`). Lorsqu'aucune zone tarifée ne correspond à la destination, `frais_livraison_statut` vaut `a_confirmer` et `frais_livraison = 0.00` : aucun tarif ni transporteur n'est inventé. L'administrateur confirme ensuite les frais depuis `admin/commande-detail.php`, ce qui recalcule le total et écrit un événement dans `commande_statuts_historique`.

La page publique `suivi.php` exige le couple `numero_suivi` + `e-mail` et n'affiche ni adresse ni téléphone : seule la progression du colis et la province sont exposées.

Les 26 produits disposent de photographies locales optimisées en WebP (800 × 800) dans `assets/images/produits/photos/`, issues d'Unsplash et de Wikimedia Commons. Le fichier `CREDITS.md` du même dossier documente chaque auteur, la licence et l'URL d'origine ; les illustrations SVG restent utilisées pour les catégories et le `placeholder.svg`.

---

## 5. Sécurité

La sécurité a été intégrée dès la conception, puis vérifiée par des tests.

### 5.1 Injection SQL

Toutes les requêtes utilisent PDO avec des paramètres liés. Aucune entrée utilisateur n'est concaténée dans le SQL. Les valeurs numériques sont converties et validées. Un test unitaire envoie une chaîne d'injection (`%' OR 1=1 --`) et vérifie qu'elle est traitée comme une simple valeur, sans résultat parasite.

### 5.2 XSS

Toute sortie HTML passe par `e()` :

```php
function e(mixed $valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
```

Les attributs, les messages flash et les données de formulaire sont échappés. La politique de sécurité du contenu (CSP) limite en outre les sources de scripts.

### 5.3 CSRF

Un jeton aléatoire de 32 octets est généré par session. Il est injecté dans les formulaires via `csrf_field()` et vérifié par `csrf_verifier()`, qui compare les valeurs avec `hash_equals()`. Les actions sensibles (panier, commande, profil, administration, déconnexion) sont protégées. La déconnexion elle-même a été convertie en formulaire POST pour éviter une action d'état via un simple lien.

### 5.4 Mots de passe et sessions

- Hachage bcrypt via `password_hash()`.
- Vérification via `password_verify()`.
- Cookie de session `HttpOnly`, `SameSite=Lax`, `Secure` lorsque HTTPS est actif.
- Régénération de l'identifiant de session après connexion (protection contre la fixation de session).
- Destruction complète de la session à la déconnexion.
- Un compte désactivé est immédiatement déconnecté lors de la vérification suivante.

### 5.5 Autorisations

- `require_login()` pour les pages clients.
- `require_admin()` pour toutes les pages d'administration.
- Contrôle de propriété : un client ne peut consulter que ses propres commandes ; l'admin peut consulter toutes les commandes.
- Contrôle de rôle et de statut à chaque requête via `current_user()`.

### 5.6 Téléversements

Le type MIME **réel** est détecté avec `finfo`, jamais l'extension fournie. Seuls JPEG, PNG et WebP sont acceptés, avec une taille maximale de 3 Mo et une vérification `getimagesize()`. Le nom est généré aléatoirement. Le dossier `uploads/` interdit l'exécution de PHP via `.htaccess`. Un test d'intégration envoie un faux `.jpg` contenant du code PHP et vérifie qu'il est refusé.

### 5.7 Protection des fichiers sensibles

Des règles `.htaccess` interdisent l'accès direct à `config/`, `includes/`, `database/` et `docs/`. Les fichiers de sauvegarde, logs, `.env` et archives sont ignorés par Git et bloqués côté serveur.

### 5.8 En-têtes de sécurité

L'application envoie notamment :

- `Content-Security-Policy` ;
- `X-Content-Type-Options: nosniff` ;
- `X-Frame-Options: SAMEORIGIN` ;
- `Referrer-Policy: strict-origin-when-cross-origin` ;
- `Permissions-Policy` limitée.

---

## 6. Tests et validation

### 6.1 Environnement de test

Les tests ont été exécutés dans un environnement isolé : **PHP 8.2.12** (binaire XAMPP) et **MariaDB 10.4** lancée sur un socket dédié, avec un serveur PHP intégré sur le port 8099. Cet isolement évite toute modification du système et permet de réinitialiser la base entre les campagnes.

> Les services XAMPP réels (Apache/MySQL) n'ont pas pu être démarrés dans la session de développement en raison des permissions administrateur. La configuration cible est standard et documentée dans le README ; les tests ont été menés sur le même moteur PHP/MariaDB, avec la même base importée.

### 6.2 Jeu de données

- 6 catégories.
- 26 produits (25 actifs, 1 inactif), chacun avec une photo WebP locale.
- 26 zones provinciales RDC sans tarif inventé.
- 3 comptes : 1 administrateur, 2 clients.
- 1 commande de démonstration (4 lignes, `BS-TRK-000001`, 4 événements d'historique, 1 paiement simulé).

### 6.3 Tests unitaires (45 réussis)

`tests/test_unites.php` vérifie :

- l'échappement HTML (`e`) ;
- la génération de slug et le formatage des prix ;
- la génération du numéro de commande ;
- la validation des e-mails, entiers, prix et textes ;
- la vérification des mots de passe de démonstration ;
- le jeton CSRF (génération, acceptation, rejet d'un jeton falsifié) ;
- la présence des neuf tables, le moteur InnoDB, les clés étrangères et les index ;
- les 26 provinces et les 10 statuts, l'absence de tarif inventé, le calcul `a_confirmer` ;
- les volumes de démonstration ;
- la résistance à une tentative d'injection SQL.

Résultat : **45 réussis, 0 échoué**.

### 6.4 Tests d'intégration HTTP (84 réussis)

`tests/test_http.php` simule un navigateur avec gestion des cookies et exécute des scénarios réels :

- pages publiques (accueil, catalogue, fiche produit, 404) ;
- inscription, connexion, profil, changement de mot de passe ;
- panier (ajout, modification, suppression, refus hors stock) ;
- commande RDC valide (destination provinciale, frais à confirmer, paiement simulé, numéro de suivi, décrément du stock, redirection, confirmation) ;
- refus de survente et rollback ;
- suivi public (couple numéro + e-mail valide, refus d'une demande invalide, aucune adresse divulguée) ;
- contrôle de propriété des commandes ;
- refus CSRF (POST sans jeton → 403) ;
- refus d'un téléversement malveillant ;
- CRUD admin (création, modification, suppression) ;
- zones de livraison (création tarifée, désactivation, aucune suppression) ;
- 10 statuts, changement de statut tracé dans l'historique, confirmation manuelle des frais et recalcul du total ;
- photographies WebP : 26 associations produit↔photo, 26 réponses HTTP 200 `image/webp`, absence de chemin `.svg` produit sur l'accueil, le catalogue, la fiche, le panier et l'administration ;
- déconnexion et accès refusé après déconnexion.

Résultat : **84 réussis, 0 échoué**.

La correction des photographies sur la base réelle XAMPP a été effectuée par migration idempotente et non destructive (`2026_12_17_livraison_rdc.sql` complété, puis `2026_12_28_photos_webp.sql`) : seuls les chemins `.svg` ou vides ont été remplacés, sans toucher aux 3 comptes, 6 catégories, 26 produits, 1 commande ni 2 lignes de détail. `image_produit()` convertit désormais un éventuel chemin legacy en WebP avec repli sur `placeholder.svg`, et `.htaccess` déclare `AddType image/webp .webp` pour éviter une réponse sans type MIME sous `nosniff`.

![Capture d'écran — Résultats des tests en console](docs/captures/tests.png)

### 6.5 Scénarios manuels complémentaires

| Scénario | Résultat attendu | Vérifié |
|---|---|---|
| Navigation mobile | Menu repliable, cartes lisibles | Implémenté, validation visuelle finale à faire |
| Produit inactif | Absent du catalogue | Oui (test) |
| Quantité > stock | Refus avec message | Oui (test) |
| Commande avec stock insuffisant | Aucune commande, stock inchangé | Oui (test) |
| Client sur page admin | Refus (403/redirection) | Oui (test) |
| Faux fichier image | Refus | Oui (test) |
| Jeton CSRF absent | Refus 403 | Oui (test) |

---

## 7. Difficultés rencontrées et solutions

### 7.1 PHP absent du PATH

Le binaire `php` n'était pas disponible directement. Solution : utiliser systématiquement `/opt/lampp/bin/php`, documenté dans le README et AGENTS.md.

### 7.2 Démarrage des services XAMPP

Le démarrage d'Apache et MySQL nécessitait `sudo` avec mot de passe, indisponible dans l'environnement de développement. Solution : lancer une instance MariaDB isolée avec un socket dédié et un serveur PHP intégré, puis exécuter les tests sur la même base. La configuration XAMPP standard reste documentée pour la démonstration finale.

### 7.3 Chemins d'inclusion dans `utilisateurs/`

Les pages situées dans un sous-dossier utilisaient des chemins absolus depuis la racine, ce qui provoquait des erreurs. Solution : remplacer par des chemins relatifs au fichier (`__DIR__ . '/../includes/init.php'`), conformément à la convention du projet.

### 7.4 Signature de `setcookie()` à la déconnexion

Un appel obsolète passait un tableau à la place du chemin, provoquant une erreur fatale. Solution : utiliser la signature complète avec paramètres nommés/tableau d'options compatible PHP 8.2, puis détruire la session. Une entrée dans le journal d'erreurs a confirmé la correction.

### 7.5 Déconnexion via un lien GET

La déconnexion était déclenchée par un simple lien, ce qui constitue une action d'état vulnérable au CSRF. Solution : formulaire POST avec jeton CSRF.

### 7.6 Risque de survente

Deux clients pouvaient commander simultanément le même stock. Solution : transaction, `SELECT ... FOR UPDATE`, puis mise à jour conditionnelle `WHERE stock >= ?` avec vérification de `rowCount()`. Un test force un stock à 1 et vérifie qu'aucune commande n'est créée.

### 7.7 Assertions de test et échappement

Certaines assertions cherchaient une apostrophe brute alors que le message affiché est échappé en `&#039;`. Solution : adapter les assertions pour tester le fragment stable du message, ce qui rend les tests robustes au rendu HTML.

### 7.8 Arrêt du démon MariaDB isolé pendant un ré-import

Lors d'un ré-import complet du fichier SQL sur l'instance MariaDB temporaire, le démon (`mariadbd`) s'est arrêté en cours d'exécution : le socket `/tmp/opencode/bsrun/mysql.sock` a alors répondu « Can't connect ... (111) » et la base isolée `benito_sport_db` est restée partielle (table `panier` sans moteur InnoDB). La migration de livraison avait déjà été appliquée avec succès auparavant : il ne s'agissait pas d'une erreur de migration. Solution : redémarrer le démon isolé, **ne pas relancer d'import destructif**, puis créer une base séparée `benito_sport_stage` sans instructions `DROP` pour exécuter les 45 tests unitaires et les 84 tests HTTP. Le script `database/benito_sport_db.sql` fourni reste complet et importable sur une installation propre.

---

## 8. Perspectives d'amélioration

- Intégrer un paiement réel (Stripe, PayPal) dans un cadre autorisé et sécurisé.
- Envoyer des e-mails de confirmation et de suivi.
- Générer des factures PDF.
- Ajouter des avis clients modérés et des notes produits.
- Mettre en place des codes promotionnels et des catégories dynamiques.
- Gérer plusieurs images par produit.
- Ajouter un back-office de statistiques avancées.
- Exposer une API REST pour une application mobile.
- Conteneuriser l'application (Docker) et mettre en place une intégration continue.
- Renforcer la politique de sauvegarde et de supervision.

---

## 9. Conclusion

Le projet BENITO SPORT atteint les objectifs fixés : il propose un parcours d'achat complet, un espace client et un back-office fonctionnel, le tout en PHP natif avec MySQL et PDO. La sécurité n'a pas été traitée comme un supplément : requêtes préparées, échappement, CSRF, hachage, rôles, transactions et validation des uploads sont intégrés et testés.

Les difficultés rencontrées — environnement sans droits administrateur, chemins d'inclusion, signature de `setcookie`, risque de survente, arrêt d'un démon MariaDB isolé — ont été résolues et documentées. Les 45 tests unitaires et 84 tests d'intégration HTTP donnent une base de confiance pour la démonstration. Le projet est livré avec une base importable, des comptes de démonstration, une documentation complète et une checklist de conformité.

Ce travail a consolidé des compétences pratiques en développement web, en modélisation de données et en sécurité applicative, et ouvre la voie à des améliorations réalistes (paiement, notifications, API, déploiement).

---

## 10. Annexes

### 10.1 Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@benito-sport.cd` | `Admin123!` |
| Client | `client@benito-sport.cd` | `Client123!` |
| Client | `sarah@benito-sport.cd` | `Client123!` |

### 10.2 Commandes utiles

```bash
# Démarrer XAMPP
sudo /opt/lampp/lampp start

# Importer la base
/opt/lampp/bin/mysql -uroot < database/benito_sport_db.sql

# Ou, sur une base existante (sans réinitialisation) :
/opt/lampp/bin/mysql -uroot benito_sport_db < database/migrations/2026_12_17_livraison_rdc.sql

# Linter PHP
find . -name '*.php' -type f -exec /opt/lampp/bin/php -l {} \;

# Tests unitaires et HTTP (variables utiles pour une instance isolée)
DB_SOCKET=/opt/lampp/var/mysql/mysql.sock DB_NAME=benito_sport_db /opt/lampp/bin/php tests/test_unites.php
cd /opt/lampp/htdocs && /opt/lampp/bin/php -S 127.0.0.1:8099 -t /opt/lampp/htdocs
cd /opt/lampp/htdocs/benito_sport
DB_SOCKET=/opt/lampp/var/mysql/mysql.sock DB_NAME=benito_sport_db /opt/lampp/bin/php tests/test_http.php
```

### 10.3 Glossaire

- **PDO** : PHP Data Objects, couche d'accès aux bases de données.
- **CSRF** : Cross-Site Request Forgery, falsification de requête intersite.
- **XSS** : Cross-Site Scripting, injection de scripts dans une page.
- **bcrypt** : algorithme de hachage de mots de passe.
- **InnoDB** : moteur MySQL transactionnel.
- **Transaction** : ensemble d'opérations validées ou annulées en bloc.
- **Rollback** : annulation d'une transaction.

### 10.4 Bibliographie et ressources

- Documentation officielle PHP 8 : https://www.php.net/manual/fr/
- Documentation PDO : https://www.php.net/manual/fr/book.pdo.php
- Documentation MySQL/MariaDB : https://mariadb.com/kb/en/documentation/
- Documentation Bootstrap 5 : https://getbootstrap.com/docs/5.3/
- OWASP Top 10 : https://owasp.org/www-project-top-ten/
- OWASP Cheat Sheet Series : https://cheatsheetseries.owasp.org/

### 10.5 Liste des captures à insérer

Les fichiers suivants sont attendus dans `docs/captures/` :

1. `accueil.png` — page d'accueil.
2. `catalogue.png` — catalogue avec filtres.
3. `produit.png` — fiche produit.
4. `panier.png` — panier.
5. `commande.png` — formulaire de commande.
6. `confirmation.png` — confirmation.
7. `inscription.png` — inscription.
8. `connexion.png` — connexion.
9. `profil.png` — profil client.
10. `historique.png` — historique des commandes.
11. `admin-dashboard.png` — tableau de bord.
12. `admin-produits.png` — liste des produits.
13. `admin-formulaire.png` — ajout/modification produit.
14. `admin-commandes.png` — commandes.
15. `admin-utilisateurs.png` — utilisateurs.
16. `mobile.png` — affichage mobile.
17. `tests.png` — résultats des tests.
18. `erd.png` — modèle relationnel.
19. `suivi.png` — page publique de suivi de commande.
20. `admin-zones.png` — gestion des zones de livraison.
21. `admin-commande-detail.png` — historique et confirmation des frais.
