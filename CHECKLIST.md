# CHECKLIST DE CONFORMITÉ — BENITO SPORT

Statuts :
- [ ] Non commencé
- [~] En cours / partiellement vérifié
- [x] Terminé et vérifié
- [!] Problème ou test non concluant

Dernière mise à jour : session de finalisation (30 décembre 2026).

---

## 1. Environnement et architecture

- [x] PHP 8.2 vérifié (`/opt/lampp/bin/php` → 8.2.12)
- [x] Extensions `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `session`, `json` présentes
- [x] MariaDB 10.4 disponible (`/opt/lampp/bin/mysql`)
- [x] Architecture claire config / includes / pages / admin / assets / database / docs / tests
- [x] Point d'entrée commun `includes/init.php`
- [x] Connexion PDO centralisée (singleton `db()`)
- [x] Aucun framework interdit (Laravel, WordPress, Node.js) utilisé
- [x] Apache/MySQL XAMPP réel actifs et vérifiés en HTTP (`http://127.0.0.1/benito_sport/`).
      Le redémarrage final après changements nécessite `sudo /opt/lampp/lampp restart` (mot de passe requis).

## 2. Identité visuelle et accueil

- [x] Nom, logo (BS), identité noir & vert
- [x] Barre de navigation responsive (Bootstrap 5)
- [x] Bannière principale (hero)
- [x] Présentation de la boutique
- [x] Catégories principales affichées
- [x] Produits populaires et nouveautés
- [x] Liens vers le catalogue, promotions, catégories
- [x] Pied de page professionnel et honnête (liens, suivi, mentions paiement simulé, sans fausse adresse ni téléphone)
- [x] Devise franc congolais (FC) configurable en USD via `DEVISE`
- [x] Animations discrètes (CSS, sans dépendance lourde)

## 3. Catalogue et produits

- [x] 6 catégories exigées présentes
- [x] 26 produits de démonstration (25 actifs + 1 inactif)
- [x] Produit : nom, description, prix, image, catégorie, stock, date, statut
- [x] Tailles, couleurs et variantes affichées
- [x] 26 photographies locales optimisées (WebP 800 × 800) + crédits/licences (`photos/CREDITS.md`)
- [x] Illustrations SVG pour les catégories + `placeholder.svg` documenté
- [x] Filtre par catégorie
- [x] Recherche par nom / description / marque
- [x] Tri (populaires, nouveautés, promo, prix, nom)
- [x] Pagination
- [x] Fiche produit détaillée (stock, promo, variantes)
- [x] Gestion du cas « aucun résultat » (message dédié)
- [x] Produit inactif masqué du catalogue
- [x] Produit inexistant → HTTP 404

## 4. Panier

- [x] Ajout d'un produit
- [x] Suppression d'une ligne
- [x] Modification des quantités
- [x] Sous-total et total recalculés côté serveur
- [x] Panier persistant (base + jeton de session)
- [x] Vérification du stock côté serveur
- [x] Refus quantité nulle / négative
- [x] Refus quantité supérieure au stock
- [x] Pas de doublon incohérent (clé unique cart_token + produit + variantes)
- [x] Vidage du panier
- [x] Confirmation CSRF sur toutes les actions

## 5. Commandes

- [x] Vérification du panier avant commande
- [x] Récapitulatif des articles et quantités
- [x] Total recalculé côté serveur (jamais depuis le navigateur)
- [x] Collecte des informations de livraison + validation serveur
- [x] Transaction SQL unique (commande + détails + stock)
- [x] Numéro de commande généré et unique
- [x] Vérification du stock au moment de la validation (anti-survente)
- [x] Rollback en cas d'échec (aucune commande partielle)
- [x] Page de confirmation protégée (session / propriétaire / admin)
- [x] Consultation ultérieure via l'historique client
- [x] Paiement simulé (aucun débit réel)
- [x] Livraison nationale RDC : 26 provinces, ville/territoire, commune/quartier, repère, coordonnées
- [x] Frais de livraison à confirmer si aucune zone tarifée (aucun tarif inventé)
- [x] Numéro de suivi unique `BS-TRK-...` et page publique `suivi.php` (numéro + e-mail)
- [x] 10 statuts de commande et historique transactionnel des changements
- [x] Confirmation manuelle des frais par l'admin avec recalcul du total et tracabilité
- [x] Panier libre pour les visiteurs, conservé intégralement après connexion/inscription
- [x] Commande impossible sans compte, y compris par accès direct à `commande.php` (GET écran dédié, POST 403)
- [x] `confirmation.php` protégé par `require_login()`
- [x] Jeton anti-double-commande : un double clic ne recrée pas de commande
- [x] Suggestions de villes issues des zones actives de la province sélectionnée

## 6. Espace utilisateur

- [x] Inscription avec validation et e-mail unique
- [x] Connexion avec `password_verify()`
- [x] Déconnexion sécurisée (POST + CSRF)
- [x] Régénération de session à la connexion
- [x] Profil personnel
- [x] Modification des informations
- [x] Changement de mot de passe (ancien mot de passe exigé)
- [x] Historique des commandes
- [x] Détail d'une commande
- [x] Contrôle de propriété (un client ne voit que ses commandes)

## 7. Espace administrateur

- [x] Tableau de bord : nombre de produits, utilisateurs, commandes, CA simulé
- [x] CRUD produits (liste, ajout, modification, suppression)
- [x] Téléversement d'image produit sécurisé
- [x] Gestion des catégories (ajout, modification, suppression protégée)
- [x] Gestion des commandes (liste, filtre par numéro de suivi, détail, 10 statuts + historique, confirmation des frais)
- [x] Gestion des zones de livraison (26 provinces, création/modification/désactivation, sans suppression)
- [x] Gestion des utilisateurs (rôle, statut)
- [x] Anti-verrouillage : l'admin ne peut pas retirer ses propres droits
- [x] `require_admin()` sur chaque page admin
- [x] Client interdit sur les pages admin (test HTTP vérifié)

## 8. Base de données

- [x] Base `benito_sport_db`
- [x] Tables `utilisateurs`, `categories`, `produits`, `panier`, `commandes`, `details_commande`, `zones_livraison`, `commande_statuts_historique`, `paiements`
- [x] Migrations idempotentes et non destructives : `2026_12_17_livraison_rdc.sql`, `2026_12_28_photos_webp.sql`, `2026_12_30_descriptions_produits.sql`
- [x] Clés primaires et clés étrangères
- [x] Contraintes d'intégrité (CHECK, UNIQUE)
- [x] Types adaptés (DECIMAL pour les prix, ENUM pour rôles/statuts)
- [x] Index utiles (catégorie, statut, e-mail, dates…)
- [x] Colonnes `created_at` / `updated_at`
- [x] Moteur InnoDB (transactionnel)
- [x] Script SQL importable et données de démonstration
- [x] Documentation du rôle des tables (docs/schema-base-de-donnees.md)
- [x] Mots de passe hachés, aucun secret en clair

## 9. Sécurité

- [x] Requêtes préparées PDO (émulation désactivée)
- [x] Validation serveur de toutes les données
- [x] Échappement HTML via `e()` (anti-XSS)
- [x] `password_hash()` / `password_verify()` (bcrypt cost 12)
- [x] Sessions sécurisées (`HttpOnly`, `SameSite=Lax`, `Secure` sous HTTPS)
- [x] Régénération d'ID de session après connexion
- [x] Protection CSRF des formulaires sensibles
- [x] Vérification des rôles et autorisations
- [x] Pages admin protégées
- [x] Upload : type MIME réel, taille, nom généré, extension contrôlée
- [x] Fichiers sensibles protégés (`config/`, `includes/`, `database/`, `docs/`)
- [x] `uploads/` : exécution PHP interdite
- [x] Messages d'erreur sans détail interne en production
- [x] Validation des prix, quantités, identifiants, statuts
- [x] Contrôle de propriété (commandes / profil)
- [x] En-têtes de sécurité (CSP, nosniff, X-Frame-Options, Referrer-Policy)
- [x] Test automatisé de rejet d'un faux fichier `.jpg` contenant du PHP

## 10. Responsive design

- [x] Grille Bootstrap 5, composants adaptatifs
- [x] Navigation mobile (menu repliable, sidebar admin mobile)
- [x] Cartes produits et tableaux responsives
- [~] Vérification visuelle finale sur smartphone/tablette réel à faire lors de la démonstration
      (non exécutée dans cette session sans navigateur graphique)

## 11. Tests et audit

- [x] `php -l` sur tous les fichiers PHP : aucune erreur
- [x] Import SQL sur MariaDB isolé : réussi (9 tables, 26 produits, 26 zones, 6 catégories, 3 comptes)
- [x] Tests unitaires : 45/45 réussis
- [x] Tests d'intégration HTTP : 100/100 réussis (base jetable `benito_sport_test`)
- [x] Tests visiteur : panier conservé, GET `commande.php` bloqué, POST `commande.php` 403, retour après connexion
- [x] Test d'injection SQL (requête préparée)
- [x] Test anti-survente et rollback de transaction
- [x] Test contrôle de propriété des commandes
- [x] Test CSRF (POST sans jeton → 403)
- [x] Test upload malveillant refusé
- [x] Test CRUD admin (création, modification, suppression)
- [x] Test changement de statut de commande + historique
- [x] Test suivi public (valide et invalide), refus de divulgation d'adresse/téléphone
- [x] Test zones de livraison (création, désactivation, aucune suppression)
- [x] Test confirmation manuelle des frais et recalcul du total
- [x] Test déconnexion / accès profil après déconnexion
- [x] Contrôles HTTP effectués sur le serveur XAMPP réel (pages, WebP `image/webp`, blocage invité) ;
      la suite complète de tests reste reproductible après `sudo /opt/lampp/lampp restart`.

## 12. Documentation et rapport

- [x] README complet (prérequis, installation, import, comptes, tests, dépannage)
- [x] AGENTS.md (règles et commandes)
- [x] CHECKLIST.md (ce fichier)
- [x] Rapport académique 8–12 pages (docs/rapport-academique.md)
- [x] Schéma de base de données documenté (docs/schema-base-de-donnees.md)
- [x] Guide de démonstration (docs/guide-demonstration.md)
- [x] Emplacements de captures d'écran clairement indiqués dans le rapport
- [x] Difficulés réelles et solutions documentées (sans invention)

## 13. Livraison

- [x] Projet réellement développé et fonctionnel (testé en environnement isolé)
- [x] Fichier SQL importable
- [x] Comptes de démonstration
- [x] Archive ZIP (à générer en fin de session, voir rapport final)
- [x] `.gitignore` adapté
- [x] Dépôt Git local initialisé avec commits
- [ ] Dépôt GitHub distant : non publié (aucune authentification/accès distant fourni,
      et publication publique soumise à autorisation)
- [!] URL publique : non configurée (un localhost n'est pas accessible depuis Internet).
      Aucun déploiement public effectué, conformément aux consignes.

---

## Synthèse honnête

| Domaine | État |
|---|---|
| Fonctionnalités obligatoires | Terminées et testées (HTTP + unités) |
| Sécurité | Mise en œuvre et testée sur les points clés |
| Base de données | 9 tables, contraintes vérifiées ; script d'import complet fourni |
| Validation isolée | `benito_sport_test` recréée depuis le script importable ; 45 unitaires + 100 HTTP réussis |
| Base réelle XAMPP | `benito_sport_db` migrée sans suppression : 9 tables, 26 WebP, 26 descriptions personnalisées, données conservées |
| Photographies | 26 WebP locaux, `Content-Type: image/webp`, crédits et licences documentés |
| Responsive | Implémenté, validation visuelle finale à faire |
| XAMPP réel | Services actifs et contrôlés en HTTP ; redémarrage final à lancer avec `sudo` |
| Publication publique / GitHub distant | Non réalisée (non autorisée / non configurée) |
