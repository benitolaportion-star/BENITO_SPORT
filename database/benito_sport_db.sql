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
DROP TABLE IF EXISTS `commande_statuts_historique`;
DROP TABLE IF EXISTS `paiements`;
DROP TABLE IF EXISTS `details_commande`;
DROP TABLE IF EXISTS `commandes`;
DROP TABLE IF EXISTS `panier`;
DROP TABLE IF EXISTS `produits`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `zones_livraison`;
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
-- TABLE zones_livraison
-- Destinations de livraison en RDC. Sans tarif configuré (frais NULL),
-- les frais sont à confirmer manuellement par BENITO SPORT : aucun
-- montant ni transporteur n'est inventé.
-- ================================================================
CREATE TABLE `zones_livraison` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `province` VARCHAR(120) NOT NULL,
  `ville` VARCHAR(120) NOT NULL DEFAULT '',
  `commune` VARCHAR(120) NOT NULL DEFAULT '',
  `frais` DECIMAL(12,2) DEFAULT NULL,
  `delai_min_jours` TINYINT UNSIGNED DEFAULT NULL,
  `delai_max_jours` TINYINT UNSIGNED DEFAULT NULL,
  `confirmation_requise` TINYINT(1) NOT NULL DEFAULT 0,
  `statut` ENUM('actif','inactif') NOT NULL DEFAULT 'actif',
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_zone_destination` (`province`,`ville`,`commune`),
  KEY `idx_zone_statut` (`statut`),
  KEY `idx_zone_province` (`province`)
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
  `numero_suivi` VARCHAR(40) DEFAULT NULL,
  `utilisateur_id` INT UNSIGNED DEFAULT NULL,
  `destinataire_nom` VARCHAR(160) DEFAULT NULL,
  `destinataire_telephone` VARCHAR(30) DEFAULT NULL,
  `nom_complet` VARCHAR(160) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `telephone` VARCHAR(30) NOT NULL,
  `adresse` VARCHAR(255) NOT NULL,
  `reference_adresse` VARCHAR(255) DEFAULT NULL,
  `ville` VARCHAR(100) NOT NULL,
  `commune_quartier` VARCHAR(120) DEFAULT NULL,
  `code_postal` VARCHAR(20) DEFAULT NULL,
  `pays` VARCHAR(100) NOT NULL DEFAULT 'RD Congo',
  `province` VARCHAR(120) DEFAULT NULL,
  `zone_livraison_id` INT UNSIGNED DEFAULT NULL,
  `sous_total` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `frais_livraison` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `frais_livraison_statut` ENUM('fixe','a_confirmer','offert') NOT NULL DEFAULT 'fixe',
  `total` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `statut` ENUM('en_attente','confirmee','en_preparation','prete_expedition','expediee','en_transit','en_cours_livraison','livree','echec_livraison','annulee') NOT NULL DEFAULT 'en_attente',
  `methode_paiement` VARCHAR(50) NOT NULL DEFAULT 'paiement_livraison_simule',
  `paiement_statut` ENUM('simule','en_attente','confirme','echoue') NOT NULL DEFAULT 'simule',
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_commandes_numero` (`numero_commande`),
  UNIQUE KEY `uq_commandes_suivi` (`numero_suivi`),
  KEY `idx_commandes_utilisateur` (`utilisateur_id`),
  KEY `idx_commandes_statut` (`statut`),
  KEY `idx_commandes_created` (`created_at`),
  CONSTRAINT `fk_commandes_utilisateur`
    FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_commandes_zone`
    FOREIGN KEY (`zone_livraison_id`) REFERENCES `zones_livraison` (`id`)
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
-- TABLE commande_statuts_historique
-- Historique horodaté des étapes de livraison (suivi client/admin).
-- ================================================================
CREATE TABLE `commande_statuts_historique` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `commande_id` BIGINT UNSIGNED NOT NULL,
  `ancien_statut` VARCHAR(50) DEFAULT NULL,
  `nouveau_statut` VARCHAR(50) NOT NULL,
  `commentaire` VARCHAR(255) DEFAULT NULL,
  `auteur_id` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hist_commande` (`commande_id`),
  KEY `idx_hist_date` (`created_at`),
  CONSTRAINT `fk_hist_commande`
    FOREIGN KEY (`commande_id`) REFERENCES `commandes` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_hist_auteur`
    FOREIGN KEY (`auteur_id`) REFERENCES `utilisateurs` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABLE paiements
-- Trace des paiements simulés (aucune transaction bancaire réelle).
-- ================================================================
CREATE TABLE `paiements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `commande_id` BIGINT UNSIGNED NOT NULL,
  `methode` VARCHAR(50) NOT NULL,
  `statut` ENUM('simule','en_attente','confirme','echoue') NOT NULL DEFAULT 'simule',
  `reference` VARCHAR(80) DEFAULT NULL,
  `montant` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_paiement_commande` (`commande_id`),
  CONSTRAINT `fk_paiement_commande`
    FOREIGN KEY (`commande_id`) REFERENCES `commandes` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- DONNÉES DE DÉMONSTRATION
-- ================================================================

INSERT INTO `zones_livraison` (`province`,`ville`,`commune`,`frais`,`confirmation_requise`,`notes`) VALUES
('Bas-Uele','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Équateur','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Haut-Katanga','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Haut-Lomami','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Haut-Uele','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Ituri','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Kasaï','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Kasaï-Central','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Kasaï-Oriental','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Kinshasa','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Kongo-Central','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Kwango','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Kwilu','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Lomami','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Lualaba','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Mai-Ndombe','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Maniema','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Mongala','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Nord-Kivu','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Nord-Ubangi','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Sankuru','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Sud-Kivu','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Sud-Ubangi','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Tanganyika','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Tshopo','','',NULL,1,'Tarif à confirmer par BENITO SPORT'),
('Tshuapa','','',NULL,1,'Tarif à confirmer par BENITO SPORT');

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
(1,1,'Chaussures de running AeroFlex','chaussures-running-aeroflex','Amorti souple et tige aérée pour les sorties régulières sur route. La semelle accompagne la foulée sans alourdir le pied.',85000.00,72000.00,'assets/images/produits/photos/chaussures-running-aeroflex.webp','Benito','39-44','Noir / Vert',24,'actif',1),
(2,1,'Chaussures de basketball Slam Dunk Pro','chaussures-basketball-slam-dunk-pro','Col remonté et semelle à forte accroche pour les appuis et changements de direction sur parquet. Conçues pour les séances intensives de jeu.',120000.00,NULL,'assets/images/produits/photos/chaussures-basketball-slam-dunk-pro.webp','Benito','40-46','Noir',15,'actif',1),
(3,1,'Chaussures de football Velocity FG','chaussures-football-velocity-fg','Crampons adaptés aux terrains secs, avec une tige fine pour un contact précis avec le ballon. Un choix simple pour l’entraînement comme pour le match.',98000.00,NULL,'assets/images/produits/photos/chaussures-football-velocity-fg.webp','Velocity','38-45','Vert',18,'actif',0),
(4,1,'Chaussures de training CrossFit Grip','chaussures-training-crossfit-grip','Assise plate et renforts latéraux pour rester stable pendant les squats, les charges et les circuits fonctionnels.',76000.00,69000.00,'assets/images/produits/photos/chaussures-training-crossfit-grip.webp','Grip','39-45','Noir',20,'actif',0),
(5,2,'Maillot de football domicile Benito FC','maillot-football-domicile-benito-fc','Coupe de jeu aux couleurs BENITO SPORT, avec un tissu léger qui évacue la transpiration pendant les matchs.',35000.00,NULL,'assets/images/produits/photos/maillot-football-domicile-benito-fc.webp','Benito FC','S-XXL','Vert',40,'actif',1),
(6,2,'Maillot de basketball Los Leopards','maillot-basketball-los-leopards','Maillot sans manches à coupe ample pour la liberté des épaules au tir. Impression résistante aux lavages répétés.',42000.00,NULL,'assets/images/produits/photos/maillot-basketball-los-leopards.webp','Leopards','S-XXL','Noir',30,'actif',0),
(7,2,'Survêtement training Pro','survetement-training-pro','Veste zippée et pantalon assorti pour l’échauffement, les trajets et les séances en salle. Tissu souple qui suit les mouvements.',68000.00,59000.00,'assets/images/produits/photos/survetement-training-pro.webp','Benito','S-XXL','Noir / Vert',22,'actif',0),
(8,2,'T-shirt sport DryFit','tshirt-sport-dryfit','Maille fine à séchage rapide pour les entraînements quotidiens. Se porte seul ou sous un maillot.',18000.00,NULL,'assets/images/produits/photos/tshirt-sport-dryfit.webp','DryFit','S-XXL','Vert',60,'actif',1),
(9,3,'Ballon de football Match Pro','ballon-football-match-pro','Taille 5, enveloppe thermosoudée pour garder sa forme sur gazon naturel comme synthétique. Adapté aux rencontres et aux séances exigeantes.',32000.00,NULL,'assets/images/produits/photos/ballon-football-match-pro.webp','Benito','Taille 5','Blanc / Vert',35,'actif',1),
(10,3,'Ballon de basketball Street Elite','ballon-basketball-street-elite','Taille 7 avec revêtement granuleux qui garde la prise en main sur les terrains extérieurs poussiéreux.',38000.00,NULL,'assets/images/produits/photos/ballon-basketball-street-elite.webp','Elite','Taille 7','Orange',28,'actif',0),
(11,3,'Ballon de football entraînement','ballon-football-entrainement','Taille 5 à enveloppe robuste pour répéter les passes et les tirs sans ménager le ballon. Un basique du quotidien d’entraînement.',15000.00,12900.00,'assets/images/produits/photos/ballon-football-entrainement.webp','Benito','Taille 5','Blanc',50,'actif',0),
(12,4,'Kit haltères ajustables 20 kg','kit-halteres-ajustables-20kg','Deux haltères réglables pour faire évoluer la charge sans multiplier le matériel. Poignées striées et disques vissés pour un maintien sûr.',150000.00,NULL,'assets/images/produits/photos/kit-halteres-ajustables-20kg.webp','PowerFit',NULL,'Noir',10,'actif',1),
(13,4,'Tapis de course TreadLite X2','tapis-de-course-treadlite-x2','Bande de course pliable avec affichage LCD et plusieurs programmes d’allure. Pensé pour les séances de cardio à domicile.',650000.00,599000.00,'assets/images/produits/photos/tapis-de-course-treadlite-x2.webp','TreadLite',NULL,'Noir / Vert',4,'actif',0),
(14,4,'Banc de musculation FitnessFold','banc-de-musculation-fitnessfold','Dossier inclinable et assise repliable pour le développé, les abdominaux et les exercices avec haltères. Se range facilement après la séance.',220000.00,NULL,'assets/images/produits/photos/banc-de-musculation-fitnessfold.webp','FitnessFold',NULL,'Noir',7,'actif',0),
(15,4,'Corde à sauter ProSpeed','corde-a-sauter-prospeed','Roulements fluides et longueur réglable pour enchaîner les sauts sans accroc. Utile pour échauffer ou travailler la coordination.',12000.00,NULL,'assets/images/produits/photos/corde-a-sauter-prospeed.webp','ProSpeed',NULL,'Noir',45,'actif',0),
(16,4,'Haltères néoprène 2 x 5 kg','halteres-neoprene-2x5kg','Paire de 5 kg enrobée de néoprène pour une prise confortable et une pose sans bruit. Pratique pour le fitness et la tonification.',45000.00,NULL,'assets/images/produits/photos/halteres-neoprene-2x5kg.webp','PowerFit',NULL,'Vert',25,'actif',0),
(17,5,'Gourde isotherme 750 ml','gourde-isotherme-750ml','Double paroi en inox de 750 ml qui conserve les boissons fraîches pendant la journée. Bouchon étanche pour le sac de sport.',9000.00,NULL,'assets/images/produits/photos/gourde-isotherme-750ml.webp','Benito',NULL,'Noir',80,'actif',1),
(18,5,'Sac de sport Adventure 40 L','sac-de-sport-adventure-40l','Volume de 40 L avec compartiment séparé pour les chaussures et bandoulière rembourrée. De quoi rassembler tenue, ballon et accessoires.',28000.00,24000.00,'assets/images/produits/photos/sac-de-sport-adventure-40l.webp','Adventure',NULL,'Noir / Vert',33,'actif',0),
(19,5,'Chaussettes de sport lot de 3','chaussettes-de-sport-lot-de-3','Lot de trois paires à maille respirante, avec renforts au talon et aux orteils pour les longues séances.',7000.00,NULL,'assets/images/produits/photos/chaussettes-de-sport-lot-de-3.webp','Benito','36-45','Blanc',100,'actif',0),
(20,5,'Protège-tibias football Pro','protege-tibias-football-pro','Coque rigide légère et doublure intérieure pour protéger le tibia sans gêner le mouvement. Se glisse sous les chaussettes de jeu.',14000.00,NULL,'assets/images/produits/photos/protege-tibias-football-pro.webp','Pro',NULL,'Noir',26,'actif',0),
(21,5,'Gants de gardien de but GripMax','gants-gardien-de-but-gripmax','Paume en latex adhérent et doigts protégés pour amortir les tirs. La prise reste stable par temps sec comme par temps humide.',25000.00,NULL,'assets/images/produits/photos/gants-gardien-de-but-gripmax.webp','GripMax','8-11','Vert',19,'actif',0),
(22,6,'Panier de basketball réglable','panier-de-basketball-reglable','Hauteur ajustable et cerceau renforcé pour installer un terrain de jeu à la maison. Filet résistant aux usages répétés.',320000.00,289000.00,'assets/images/produits/photos/panier-de-basketball-reglable.webp','Benito',NULL,'Noir',6,'actif',1),
(23,6,'Ballon de basketball indoor TF-1000','ballon-basketball-indoor-tf-1000','Taille 7 en cuir composite à grain fin, pensé pour le rebond et le toucher sur parquet.',45000.00,NULL,'assets/images/produits/photos/ballon-basketball-indoor-tf-1000.webp','TF-1000','Taille 7','Orange / Noir',17,'actif',0),
(24,6,'Filet de panier renforcé','filet-de-panier-renforce','Filet de remplacement en nylon tressé, simple à fixer sur un cerceau standard. Supporte les séances extérieures répétées.',15000.00,NULL,'assets/images/produits/photos/filet-de-panier-renforce.webp','Benito',NULL,'Blanc',40,'actif',0),
(25,6,'Protège-dents basketball','protege-dents-basketball','Protège-dents thermoformable à adapter à la mâchoire, livré avec son boîtier de transport.',8000.00,NULL,'assets/images/produits/photos/protege-dents-basketball.webp','Shield',NULL,'Vert',55,'actif',0),
(26,1,'Brassard de compression (édition limitée)','brassard-de-compression-edition-limitee','Brassard de maintien musculaire pour l’avant-bras, en édition limitée. Article retiré de la vente.',10000.00,NULL,'assets/images/produits/photos/brassard-de-compression-edition-limitee.webp','Benito','S-M','Noir',0,'inactif',0);

-- Commande de démonstration pour le client Jean Kabila (id 2)
INSERT INTO `commandes` (`id`,`numero_commande`,`numero_suivi`,`utilisateur_id`,`destinataire_nom`,`destinataire_telephone`,`nom_complet`,`email`,`telephone`,`adresse`,`ville`,`code_postal`,`pays`,`province`,`sous_total`,`frais_livraison`,`frais_livraison_statut`,`total`,`statut`,`methode_paiement`,`paiement_statut`,`notes`) VALUES
(1,'BS-20260101-DEMO01','BS-TRK-000001',2,'Jean Kabila','+243 810 000 002','Jean Kabila','client@benito-sport.cd','+243 810 000 002','12 rue de la Paix','Kinshasa','1001','RD Congo','Kinshasa',104000.00,5000.00,'fixe',109000.00,'livree','paiement_livraison_simule','simule','Commande de démonstration.');

INSERT INTO `details_commande` (`commande_id`,`produit_id`,`nom_produit`,`prix_unitaire`,`quantite`,`taille`,`couleur`,`sous_total`) VALUES
(1,1,'Chaussures de running AeroFlex',72000.00,1,'42','Noir / Vert',72000.00),
(1,9,'Ballon de football Match Pro',32000.00,1,'Taille 5','Blanc / Vert',32000.00);

INSERT INTO `commande_statuts_historique` (`commande_id`,`ancien_statut`,`nouveau_statut`,`commentaire`,`auteur_id`) VALUES
(1,NULL,'en_attente','Commande enregistrée.',2),
(1,'en_attente','confirmee','Paiement simulé confirmé.',NULL),
(1,'confirmee','expediee','Colis remis pour livraison à Kinshasa.',NULL),
(1,'expediee','livree','Livraison confirmée.',NULL);

INSERT INTO `paiements` (`commande_id`,`methode`,`statut`,`reference`,`montant`,`notes`) VALUES
(1,'paiement_livraison_simule','simule','SIM-BS-20260101-DEMO01',109000.00,'Paiement simulé (projet académique) - aucune transaction réelle.');

-- Fin du fichier.
