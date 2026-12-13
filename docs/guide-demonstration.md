# Guide de démonstration — BENITO SPORT

Durée conseillée : **10 à 15 minutes**.
Objectif : montrer le parcours complet d'un client, puis les fonctions d'administration et les garanties de sécurité.

---

## 1. Préparation (avant la démonstration)

```bash
# Démarrer les services
sudo /opt/lampp/lampp start

# (Re)importer une base propre
/opt/lampp/bin/mysql -uroot < /opt/lampp/htdocs/benito_sport/database/benito_sport_db.sql

# Vérifier les tests (facultatif mais rassurant)
cd /opt/lampp/htdocs/benito_sport
/opt/lampp/bin/php tests/test_unites.php
```

Ouvrir deux onglets :

1. Boutique : http://localhost/benito_sport/
2. Administration : http://localhost/benito_sport/admin/dashboard.php

---

## 2. Parcours client (5–6 min)

### 2.1 Accueil

- Montrer la bannière, les catégories, les produits vedettes et les promotions.
- Souligner l'identité visuelle (noir/vert) et le responsive (réduire la fenêtre).

### 2.2 Catalogue

- Ouvrir **Produits**.
- Filtrer par catégorie (ex. « Chaussures »).
- Effectuer une recherche (ex. « ballon »).
- Tester un tri (prix croissant) et la pagination.
- Montrer qu'un produit inactif n'apparaît pas.

### 2.3 Fiche produit

- Ouvrir un produit.
- Montrer le prix, la promotion éventuelle, le stock, la taille et la couleur.
- Ajouter au panier (quantité 1 ou 2).

### 2.4 Panier

- Ouvrir le panier.
- Modifier la quantité.
- Montrer que le total est recalculé côté serveur.
- Tenter une quantité supérieure au stock : un message de refus doit s'afficher.
- Supprimer une ligne, puis remettre l'article.

### 2.5 Commande

- Cliquer sur **Commander**.
- Remplir les informations de livraison.
- Valider : la commande est créée, le stock diminue, le panier se vide.
- Noter le numéro de commande affiché (format `BS-AAAAMMJJ-XXXXXX`).

### 2.6 Compte client

- Se connecter avec `client@benito-sport.cd` / `Client123!`.
- Ouvrir **Mon profil** : modifier une information.
- Ouvrir **Mes commandes** : retrouver la commande passée.
- Ouvrir le détail : vérifier les lignes et le total.
- Tenter d'ouvrir la commande d'un autre client via l'URL : accès refusé.

---

## 3. Espace administrateur (4–5 min)

### 3.1 Connexion admin

- Se déconnecter.
- Se connecter avec `admin@benito-sport.cd` / `Admin123!`.
- Accéder à http://localhost/benito_sport/admin/dashboard.php.

### 3.2 Tableau de bord

- Montrer les compteurs (produits, utilisateurs, commandes, chiffre d'affaires simulé).
- Montrer les dernières commandes.

### 3.3 Produits

- Ajouter un produit avec une image (JPEG/PNG/WebP < 3 Mo).
- Vérifier qu'il apparaît dans le catalogue.
- Le modifier (prix, stock, statut).
- Le supprimer.
- Montrer le refus d'un fichier invalide (ex. un `.jpg` qui n'est pas une image).

### 3.4 Catégories

- Ajouter une catégorie.
- La modifier.
- Tenter de supprimer une catégorie contenant des produits : le système doit protéger l'intégrité.

### 3.5 Commandes

- Ouvrir la commande créée plus tôt.
- Changer son statut (en attente → confirmée → expédiée → livrée).
- Vérifier la mise à jour côté client (historique).

### 3.6 Utilisateurs

- Montrer la liste, les rôles et statuts.
- Désactiver un compte de test, puis vérifier que la connexion est refusée.
- Réactiver le compte.
- Montrer qu'un admin ne peut pas retirer ses propres droits.

---

## 4. Sécurité (2–3 min)

Ces points peuvent être démontrés rapidement :

1. **CSRF** : soumettre un formulaire sans jeton (via les outils de développement) → HTTP 403.
2. **XSS** : saisir `<script>alert(1)</script>` dans un champ (ex. recherche) → le texte est affiché échappé, aucun script ne s'exécute.
3. **Injection SQL** : saisir `%' OR 1=1 --` dans la recherche → aucun résultat parasite, pas d'erreur SQL.
4. **Accès admin** : connecté en client, ouvrir `/admin/dashboard.php` → accès refusé.
5. **Upload** : tenter de téléverser un faux `.jpg` contenant du PHP → refus avec message.
6. **Mots de passe** : montrer dans phpMyAdmin que la colonne `mot_de_passe` contient des hachages bcrypt, jamais le mot de passe en clair.
7. **Dossiers protégés** : tenter d'ouvrir `/config/database.php` ou `/database/benito_sport_db.sql` → accès interdit.

---

## 5. Tests automatisés (1 min)

```bash
cd /opt/lampp/htdocs/benito_sport
/opt/lampp/bin/php tests/test_unites.php
```

Puis, si un serveur de test est lancé :

```bash
/opt/lampp/bin/php tests/test_http.php
```

Résultats attendus : **34/34** et **57/57**.

---

## 6. Réinitialisation après la démonstration

```bash
/opt/lampp/bin/mysql -uroot < /opt/lampp/htdocs/benito_sport/database/benito_sport_db.sql
```

> Cela réinitialise les tables du projet. Ne pas exécuter sur une base contenant des données réelles.

---

## 7. Points à mettre en avant

- Développement 100 % PHP natif, sans framework.
- Base relationnelle normalisée, contraintes et transactions.
- Sécurité testée (CSRF, XSS, injection, upload, rôles).
- Interface responsive et cohérente.
- Documentation, checklist et tests fournis.
- Paiement simulé, conformément au cadre académique.
