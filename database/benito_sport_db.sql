-- ================================================================
-- BENITO SPORT - Base de données MySQL
-- Fichier importable dans phpMyAdmin
-- ----------------------------------------------------------------
-- ATTENTION : ce script réinitialise (DROP) les tables BENITO SPORT
-- de la base `benito_sport_db`. Importez-le uniquement sur une base
-- de démonstration, jamais sur des données de production.
--
-- Comptes de démonstration (mots de passe hachés avec password_hash) :
--   admin@benito-sport.cd  / Admin123!   (administrateur)
--   client@benito-sport.cd / Client123!  (client)
--   sarah@benito-sport.cd  / Client123!  (client)
-- ================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE DATABASE IF NOT EXISTS `benito_sport_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `benito_sport_db`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `details_commande`;
DROP TABLE IF EXISTS `commandes`;
DROP TABLE IF EXISTS `panier`;
DROP TABLE IF EXISTS `produits`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `utilisateurs`;
SET FOREIGN_KEY_CHECKS = 1;

-- ================================================================
-- TABLE utilisateurs
-- Comptes clients et administrateurs. Le mot de passe est stocké
-- haché (bcrypt) et jamais en clair. Le rôle et le statut pilotent
-- les autorisations.
-- ================================================================
CREATE TABLE `utilisateurs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(80) NOT NULL,
  `prenom` VARCHAR(80) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `mot_de_passe` VARCHAR(255) NOT NULL,
  `telephone` VARCHAR(30) DEFAULT NULL,
  `adresse` VARCHAR(255) DEFAULT NULL,
  `ville` VARCHAR(100) DEFAULT NULL,
  `code_postal` VARCHAR(20) DEFAULT NULL,
  `role` ENUM('client','admin') NOT NULL DEFAULT 'client',
  `statut` ENUM('actif','inactif') NOT NULL DEFAULT 'actif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_utilisateurs_email` (`email`),
  KEY `idx_utilisateurs_role` (`role`),
  KEY `idx_utilisateurs_statut` (`statut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABLE categories
-- Catalogue hiérarchisé sur un seul niveau. Slugs uniques pour des
-- URL propres et filtrables.
-- ================================================================
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `statut` ENUM('actif','inactif') NOT NULL DEFAULT 'actif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_nom` (`nom`),
  UNIQUE KEY `uq_categories_slug` (`slug`),
  KEY `idx_categories_statut` (`statut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABLE produits
-- Article vendu. Le prix est un DECIMAL (jamais un flottant) et le
-- stock un entier positif contrôlé. Les colonnes taille/couleur
-- décrivent la variante affichée (simplifiée, cf. rapport).
-- ================================================================
CREATE TABLE `produits` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `categorie_id` INT UNSIGNED NOT NULL,
  `nom` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(180) NOT NULL,
  `description` TEXT NOT NULL,
  `prix` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `prix_promo` DECIMAL(12,2) DEFAULT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `marque` VARCHAR(80) DEFAULT NULL,
  `taille` VARCHAR(50) DEFAULT NULL,
  `couleur` VARCHAR(50) DEFAULT NULL,
  `stock` INT NOT NULL DEFAULT 0,
  `statut` ENUM('actif','inactif') NOT NULL DEFAULT 'actif',
  `vedette` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_produits_slug` (`slug`),
  KEY `idx_produits_categorie` (`categorie_id`),
  KEY `idx_produits_statut` (`statut`),
  KEY `idx_produits_vedette` (`vedette`),
  KEY `idx_produits_nom` (`nom`),
  CONSTRAINT `fk_produits_categorie`
    FOREIGN KEY (`categorie_id`) REFERENCES `categories` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_produits_prix` CHECK (`prix` >= 0),
  CONSTRAINT `chk_produits_promo` CHECK (`prix_promo` IS NULL OR `prix_promo` >= 0),
  CONSTRAINT `chk_produits_stock` CHECK (`stock` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABLE panier
-- Panier persistant en base. Identifié par un jeton de panier
-- aléatoire stocké en session (cart_token) pour fonctionner aussi
-- bien pour un visiteur que pour un utilisateur connecté. La clé
-- unique évite les doublons (même produit + même variante).
-- ================================================================
CREATE TABLE `panier` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cart_token` CHAR(32) NOT NULL,
  `utilisateur_id` INT UNSIGNED DEFAULT NULL,
  `produit_id` INT UNSIGNED NOT NULL,
  `quantite` INT UNSIGNED NOT NULL DEFAULT 1,
  `taille` VARCHAR(50) NOT NULL DEFAULT '',
  `couleur` VARCHAR(50) NOT NULL DEFAULT '',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_panier_ligne` (`cart_token`,`produit_id`,`taille`,`couleur`),
  KEY `idx_panier_utilisateur` (`utilisateur_id`),
  KEY `idx_panier_produit` (`produit_id`),
  CONSTRAINT `fk_panier_utilisateur`
    FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_panier_produit`
    FOREIGN KEY (`produit_id`) REFERENCES `produits` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `chk_panier_quantite` CHECK (`quantite` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABLE commandes
-- En-tête de commande : coordonnées de livraison (copiées au moment
-- de la commande) et montants calculés côté serveur. Le numéro de
-- commande est unique et lisible.
-- ================================================================
CREATE TABLE `commandes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `numero_commande` VARCHAR(30) NOT NULL,
  `utilisateur_id` INT UNSIGNED DEFAULT NULL,
  `nom_complet` VARCHAR(160) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `telephone` VARCHAR(30) NOT NULL,
  `adresse` VARCHAR(255) NOT NULL,
  `ville` VARCHAR(100) NOT NULL,
  `code_postal` VARCHAR(20) DEFAULT NULL,
  `pays` VARCHAR(100) NOT NULL DEFAULT 'RD Congo',
  `sous_total` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `frais_livraison` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `statut` ENUM('en_attente','confirmee','expediee','livree','annulee') NOT NULL DEFAULT 'en_attente',
  `methode_paiement` VARCHAR(50) NOT NULL DEFAULT 'paiement_livraison',
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_commandes_numero` (`numero_commande`),
  KEY `idx_commandes_utilisateur` (`utilisateur_id`),
  KEY `idx_commandes_statut` (`statut`),
  KEY `idx_commandes_created` (`created_at`),
  CONSTRAINT `fk_commandes_utilisateur`
    FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `chk_commandes_total` CHECK (`total` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABLE details_commande
-- Lignes de commande. On conserve un instantané du nom et du prix
-- unitaire : ainsi l'historique reste exact même si le produit
-- change de prix ou est supprimé plus tard.
-- ================================================================
CREATE TABLE `details_commande` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `commande_id` BIGINT UNSIGNED NOT NULL,
  `produit_id` INT UNSIGNED DEFAULT NULL,
  `nom_produit` VARCHAR(150) NOT NULL,
  `prix_unitaire` DECIMAL(12,2) NOT NULL,
  `quantite` INT UNSIGNED NOT NULL,
  `taille` VARCHAR(50) DEFAULT NULL,
  `couleur` VARCHAR(50) DEFAULT NULL,
  `sous_total` DECIMAL(12,2) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_details_commande` (`commande_id`),
  KEY `idx_details_produit` (`produit_id`),
  CONSTRAINT `fk_details_commande`
    FOREIGN KEY (`commande_id`) REFERENCES `commandes` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_details_produit`
    FOREIGN KEY (`produit_id`) REFERENCES `produits` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- DONNÉES DE DÉMONSTRATION
-- ================================================================

INSERT INTO `utilisateurs` (`id`,`nom`,`prenom`,`email`,`mot_de_passe`,`telephone`,`adresse`,`ville`,`code_postal`,`role`,`statut`) VALUES
(1,'Benito','Admin','admin@benito-sport.cd','$2y$10$rf8hBjm7kuNpq/LEH3uJKO.3ZAeWPD8WV/7GCpyZAaPnlYMMQdSC2','+243 810 000 001','Avenue du Sport 1','Kinshasa','1000','admin','actif'),
(2,'Kabila','Jean','client@benito-sport.cd','$2y$10$WNS9M3WtxXDK7xF4JmzabuYA5A5jtn.Xaiux8a0Zf.cu6GRhfSmsS','+243 810 000 002','12 rue de la Paix','Kinshasa','1001','client','actif'),
(3,'Mbala','Sarah','sarah@benito-sport.cd','$2y$10$Oe1EXW3tcO95TbPkO/FMb.cXVXR8NVYeY9JOEvMGKjbvnZpoXh/bi','+243 810 000 003','45 avenue Lumumba','Lubumbashi','2000','client','actif');

INSERT INTO `categories` (`id`,`nom`,`slug`,`description`,`image`,`statut`) VALUES
(1,'Chaussures sportives','chaussures-sportives','Chaussures de running, football, basketball et training pour tous les niveaux.','assets/images/categories/chaussures-sportives.svg','actif'),
(2,'Maillots et vêtements sportifs','maillots-vetements-sportifs','Maillots, survêtements et vêtements techniques respirants.','assets/images/categories/maillots-vetements-sportifs.svg','actif'),
(3,'Ballons de football et basketball','ballons','Ballons d\'entraînement et de compétition, intérieur et extérieur.','assets/images/categories/ballons.svg','actif'),
(4,'Fitness et musculation','fitness-musculation','Haltères, bancs, tapis de course et équipements de musculation.','assets/images/categories/fitness-musculation.svg','actif'),
(5,'Accessoires sportifs','accessoires-sportifs','Gourdes, sacs, chaussettes, protections et petits accessoires.','assets/images/categories/accessoires-sportifs.svg','actif'),
(6,'Équipements de basketball','equipements-basketball','Paniers, filets, ballons indoor et protections pour le basketball.','assets/images/categories/equipements-basketball.svg','actif');

INSERT INTO `produits` (`id`,`categorie_id`,`nom`,`slug`,`description`,`prix`,`prix_promo`,`image`,`marque`,`taille`,`couleur`,`stock`,`statut`,`vedette`) VALUES
(1,1,'Chaussures de running AeroFlex','chaussures-running-aeroflex','Chaussures de course légères avec amorti réactif et tige respirante. Idéales pour l\'entraînement quotidien et les longues distances.',85000.00,72000.00,'assets/images/produits/chaussures-running-aeroflex.svg','Benito','39-44','Noir / Vert',24,'actif',1),
(2,1,'Chaussures de basketball Slam Dunk Pro','chaussures-basketball-slam-dunk-pro','Maintien de la cheville renforcé et adhérence maximale sur parquet. Conçues pour les changements de direction rapides.',120000.00,NULL,'assets/images/produits/chaussures-basketball-slam-dunk-pro.svg','Benito','40-46','Noir',15,'actif',1),
(3,1,'Chaussures de football Velocity FG','chaussures-football-velocity-fg','Chaussures à crampons pour terrain sec. Semelle légère et toucher de balle précis.',98000.00,NULL,'assets/images/produits/chaussures-football-velocity-fg.svg','Velocity','38-45','Vert',18,'actif',0),
(4,1,'Chaussures de training CrossFit Grip','chaussures-training-crossfit-grip','Base stable pour la musculation et les entraînements fonctionnels. Renforts latéraux résistants.',76000.00,69000.00,'assets/images/produits/chaussures-training-crossfit-grip.svg','Grip','39-45','Noir',20,'actif',0),
(5,2,'Maillot de football domicile Benito FC','maillot-football-domicile-benito-fc','Maillot officiel respirant avec technologie d\'évacuation de l\'humidité. Coupe ajustée.',35000.00,NULL,'assets/images/produits/maillot-football-domicile-benito-fc.svg','Benito FC','S-XXL','Vert',40,'actif',1),
(6,2,'Maillot de basketball Los Leopards','maillot-basketball-los-leopards','Maillot sans manches léger, idéal pour le jeu en salle. Impression durable.',42000.00,NULL,'assets/images/produits/maillot-basketball-los-leopards.svg','Leopards','S-XXL','Noir',30,'actif',0),
(7,2,'Survêtement training Pro','survetement-training-pro','Ensemble veste et pantalon confortable pour l\'échauffement et les déplacements.',68000.00,59000.00,'assets/images/produits/survetement-training-pro.svg','Benito','S-XXL','Noir / Vert',22,'actif',0),
(8,2,'T-shirt sport DryFit','tshirt-sport-dryfit','T-shirt technique ultra-léger à séchage rapide. Parfait pour toutes les activités.',18000.00,NULL,'assets/images/produits/tshirt-sport-dryfit.svg','DryFit','S-XXL','Vert',60,'actif',1),
(9,3,'Ballon de football Match Pro','ballon-football-match-pro','Ballon cousu thermiquement, taille 5, pour compétition sur gazon naturel et synthétique.',32000.00,NULL,'assets/images/produits/ballon-football-match-pro.svg','Benito','Taille 5','Blanc / Vert',35,'actif',1),
(10,3,'Ballon de basketball Street Elite','ballon-basketball-street-elite','Ballon taille 7 à revêtement granuleux pour une excellente adhérence en extérieur.',38000.00,NULL,'assets/images/produits/ballon-basketball-street-elite.svg','Elite','Taille 7','Orange',28,'actif',0),
(11,3,'Ballon de football entraînement','ballon-football-entrainement','Ballon robuste taille 5 pour l\'entraînement quotidien. Excellent rapport qualité-prix.',15000.00,12900.00,'assets/images/produits/ballon-football-entrainement.svg','Benito','Taille 5','Blanc',50,'actif',0),
(12,4,'Kit haltères ajustables 20 kg','kit-halteres-ajustables-20kg','Paire d\'haltères réglables avec disques en fonte et barres antidérapantes. Idéal à domicile.',150000.00,NULL,'assets/images/produits/kit-halteres-ajustables-20kg.svg','PowerFit',NULL,'Noir',10,'actif',1),
(13,4,'Tapis de course TreadLite X2','tapis-de-course-treadlite-x2','Tapis de course pliable avec moteur silencieux, programmes intégrés et écran LCD.',650000.00,599000.00,'assets/images/produits/tapis-de-course-treadlite-x2.svg','TreadLite',NULL,'Noir / Vert',4,'actif',0),
(14,4,'Banc de musculation FitnessFold','banc-de-musculation-fitnessfold','Banc pliable multi-positions pour développé, incliné et exercices abdominaux.',220000.00,NULL,'assets/images/produits/banc-de-musculation-fitnessfold.svg','FitnessFold',NULL,'Noir',7,'actif',0),
(15,4,'Corde à sauter ProSpeed','corde-a-sauter-prospeed','Corde à sauter à roulements fluides, longueur ajustable. Cardio et coordination.',12000.00,NULL,'assets/images/produits/corde-a-sauter-prospeed.svg','ProSpeed',NULL,'Noir',45,'actif',0),
(16,4,'Haltères néoprène 2 x 5 kg','halteres-neoprene-2x5kg','Paire d\'haltères néoprène antidérapants, parfaits pour le fitness et la tonification.',45000.00,NULL,'assets/images/produits/halteres-neoprene-2x5kg.svg','PowerFit',NULL,'Vert',25,'actif',0),
(17,5,'Gourde isotherme 750 ml','gourde-isotherme-750ml','Gourde inox double paroi, garde les boissons froides 24 h et chaudes 12 h.',9000.00,NULL,'assets/images/produits/gourde-isotherme-750ml.svg','Benito',NULL,'Noir',80,'actif',1),
(18,5,'Sac de sport Adventure 40 L','sac-de-sport-adventure-40l','Sac spacieux avec compartiment chaussures séparé et bandoulière rembourrée.',28000.00,24000.00,'assets/images/produits/sac-de-sport-adventure-40l.svg','Adventure',NULL,'Noir / Vert',33,'actif',0),
(19,5,'Chaussettes de sport lot de 3','chaussettes-de-sport-lot-de-3','Chaussettes techniques respirantes avec renfort aux talons et aux orteils.',7000.00,NULL,'assets/images/produits/chaussettes-de-sport-lot-de-3.svg','Benito','36-45','Blanc',100,'actif',0),
(20,5,'Protège-tibias football Pro','protege-tibias-football-pro','Protège-tibias légers et résistants avec coque rigide et doublure confortable.',14000.00,NULL,'assets/images/produits/protege-tibias-football-pro.svg','Pro',NULL,'Noir',26,'actif',0),
(21,5,'Gants de gardien de but GripMax','gants-gardien-de-but-gripmax','Gants avec latex adhérent et protection des doigts. Excellente prise par tous les temps.',25000.00,NULL,'assets/images/produits/gants-gardien-de-but-gripmax.svg','GripMax','8-11','Vert',19,'actif',0),
(22,6,'Panier de basketball réglable','panier-de-basketball-reglable','Panier réglable en hauteur avec cerceau renforcé et filet résistant. Pour extérieur.',320000.00,289000.00,'assets/images/produits/panier-de-basketball-reglable.svg','Benito',NULL,'Noir',6,'actif',1),
(23,6,'Ballon de basketball indoor TF-1000','ballon-basketball-indoor-tf-1000','Ballon taille 7 au cuir composite haute performance pour parquet.',45000.00,NULL,'assets/images/produits/ballon-basketball-indoor-tf-1000.svg','TF-1000','Taille 7','Orange / Noir',17,'actif',0),
(24,6,'Filet de panier renforcé','filet-de-panier-renforce','Filet de remplacement en nylon tressé résistant aux intempéries.',15000.00,NULL,'assets/images/produits/filet-de-panier-renforce.svg','Benito',NULL,'Blanc',40,'actif',0),
(25,6,'Protège-dents basketball','protege-dents-basketball','Protège-dents thermoformable avec boîtier de transport hygiénique.',8000.00,NULL,'assets/images/produits/protege-dents-basketball.svg','Shield',NULL,'Vert',55,'actif',0),
(26,1,'Brassard de compression (édition limitée)','brassard-de-compression-edition-limitee','Brassard de compression pour le maintien musculaire. Produit momentanément retiré du catalogue.',10000.00,NULL,'assets/images/produits/brassard-de-compression-edition-limitee.svg','Benito','S-M','Noir',0,'inactif',0);

-- Commande de démonstration pour le client Jean Kabila (id 2)
INSERT INTO `commandes` (`id`,`numero_commande`,`utilisateur_id`,`nom_complet`,`email`,`telephone`,`adresse`,`ville`,`code_postal`,`pays`,`sous_total`,`frais_livraison`,`total`,`statut`,`methode_paiement`,`notes`) VALUES
(1,'BS-20260101-DEMO01',2,'Jean Kabila','client@benito-sport.cd','+243 810 000 002','12 rue de la Paix','Kinshasa','1001','RD Congo',104000.00,5000.00,109000.00,'livree','paiement_livraison','Commande de démonstration.');

INSERT INTO `details_commande` (`commande_id`,`produit_id`,`nom_produit`,`prix_unitaire`,`quantite`,`taille`,`couleur`,`sous_total`) VALUES
(1,1,'Chaussures de running AeroFlex',72000.00,1,'42','Noir / Vert',72000.00),
(1,9,'Ballon de football Match Pro',32000.00,1,'Taille 5','Blanc / Vert',32000.00);

-- Fin du fichier.
