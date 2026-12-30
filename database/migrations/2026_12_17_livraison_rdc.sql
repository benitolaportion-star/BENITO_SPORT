-- Migration livraison nationale RDC / suivi / paiements (réversible manuellement)
-- A exécuter sur une base benito_sport_db existante. Ne supprime aucune donnée.

CREATE TABLE IF NOT EXISTS `zones_livraison` (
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

CREATE TABLE IF NOT EXISTS `commande_statuts_historique` (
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
  CONSTRAINT `fk_hist_commande` FOREIGN KEY (`commande_id`) REFERENCES `commandes` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_hist_auteur` FOREIGN KEY (`auteur_id`) REFERENCES `utilisateurs` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `paiements` (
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
  CONSTRAINT `fk_paiement_commande` FOREIGN KEY (`commande_id`) REFERENCES `commandes` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Colonnes livraison sur commandes (ajout conditionnel via procédure simple)
SET @db := DATABASE();

-- province
SET @sql := (SELECT IF(COUNT(*)=0, "ALTER TABLE commandes ADD COLUMN province VARCHAR(120) DEFAULT NULL AFTER pays", "DO 1") FROM information_schema.columns WHERE table_schema=@db AND table_name='commandes' AND column_name='province');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := (SELECT IF(COUNT(*)=0, "ALTER TABLE commandes ADD COLUMN commune_quartier VARCHAR(120) DEFAULT NULL AFTER ville", "DO 1") FROM information_schema.columns WHERE table_schema=@db AND table_name='commandes' AND column_name='commune_quartier');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := (SELECT IF(COUNT(*)=0, "ALTER TABLE commandes ADD COLUMN reference_adresse VARCHAR(255) DEFAULT NULL AFTER adresse", "DO 1") FROM information_schema.columns WHERE table_schema=@db AND table_name='commandes' AND column_name='reference_adresse');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := (SELECT IF(COUNT(*)=0, "ALTER TABLE commandes ADD COLUMN destinataire_nom VARCHAR(160) DEFAULT NULL AFTER utilisateur_id", "DO 1") FROM information_schema.columns WHERE table_schema=@db AND table_name='commandes' AND column_name='destinataire_nom');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := (SELECT IF(COUNT(*)=0, "ALTER TABLE commandes ADD COLUMN destinataire_telephone VARCHAR(30) DEFAULT NULL AFTER destinataire_nom", "DO 1") FROM information_schema.columns WHERE table_schema=@db AND table_name='commandes' AND column_name='destinataire_telephone');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := (SELECT IF(COUNT(*)=0, "ALTER TABLE commandes ADD COLUMN numero_suivi VARCHAR(40) DEFAULT NULL AFTER numero_commande", "DO 1") FROM information_schema.columns WHERE table_schema=@db AND table_name='commandes' AND column_name='numero_suivi');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := (SELECT IF(COUNT(*)=0, "ALTER TABLE commandes ADD COLUMN zone_livraison_id INT UNSIGNED DEFAULT NULL AFTER pays", "DO 1") FROM information_schema.columns WHERE table_schema=@db AND table_name='commandes' AND column_name='zone_livraison_id');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := (SELECT IF(COUNT(*)=0, "ALTER TABLE commandes ADD COLUMN frais_livraison_statut ENUM('fixe','a_confirmer','offert') NOT NULL DEFAULT 'fixe' AFTER frais_livraison", "DO 1") FROM information_schema.columns WHERE table_schema=@db AND table_name='commandes' AND column_name='frais_livraison_statut');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := (SELECT IF(COUNT(*)=0, "ALTER TABLE commandes ADD COLUMN paiement_statut ENUM('simule','en_attente','confirme','echoue') NOT NULL DEFAULT 'simule' AFTER methode_paiement", "DO 1") FROM information_schema.columns WHERE table_schema=@db AND table_name='commandes' AND column_name='paiement_statut');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- élargir statut commande pour suivi livraison (garder valeurs existantes)
ALTER TABLE commandes MODIFY COLUMN statut ENUM('en_attente','confirmee','en_preparation','prete_expedition','expediee','en_transit','en_cours_livraison','livree','echec_livraison','annulee') NOT NULL DEFAULT 'en_attente';
ALTER TABLE commandes MODIFY COLUMN methode_paiement VARCHAR(50) NOT NULL DEFAULT 'paiement_livraison_simule';

-- index/unique numero_suivi
SET @sql := (SELECT IF(COUNT(*)=0, "ALTER TABLE commandes ADD UNIQUE KEY uq_commandes_suivi (numero_suivi)", "DO 1") FROM information_schema.statistics WHERE table_schema=@db AND table_name='commandes' AND index_name='uq_commandes_suivi');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- FK zone (si absente)
SET @sql := (SELECT IF(COUNT(*)=0, "ALTER TABLE commandes ADD CONSTRAINT fk_commandes_zone FOREIGN KEY (zone_livraison_id) REFERENCES zones_livraison(id) ON UPDATE CASCADE ON DELETE SET NULL", "DO 1") FROM information_schema.table_constraints WHERE table_schema=@db AND table_name='commandes' AND constraint_name='fk_commandes_zone');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Une zone par province, sans tarif inventé : confirmation manuelle par défaut.
INSERT IGNORE INTO `zones_livraison` (`province`, `ville`, `commune`, `frais`, `confirmation_requise`, `notes`)
SELECT p.province, '', '', NULL, 1, 'Tarif à confirmer par BENITO SPORT'
FROM (
  SELECT 'Bas-Uele' AS province UNION ALL SELECT 'Équateur' UNION ALL SELECT 'Haut-Katanga'
  UNION ALL SELECT 'Haut-Lomami' UNION ALL SELECT 'Haut-Uele' UNION ALL SELECT 'Ituri'
  UNION ALL SELECT 'Kasaï' UNION ALL SELECT 'Kasaï-Central' UNION ALL SELECT 'Kasaï-Oriental'
  UNION ALL SELECT 'Kinshasa' UNION ALL SELECT 'Kongo-Central' UNION ALL SELECT 'Kwango'
  UNION ALL SELECT 'Kwilu' UNION ALL SELECT 'Lomami' UNION ALL SELECT 'Lualaba'
  UNION ALL SELECT 'Mai-Ndombe' UNION ALL SELECT 'Maniema' UNION ALL SELECT 'Mongala'
  UNION ALL SELECT 'Nord-Kivu' UNION ALL SELECT 'Nord-Ubangi' UNION ALL SELECT 'Sankuru'
  UNION ALL SELECT 'Sud-Kivu' UNION ALL SELECT 'Sud-Ubangi' UNION ALL SELECT 'Tanganyika'
  UNION ALL SELECT 'Tshopo' UNION ALL SELECT 'Tshuapa'
) AS p;

-- backfill données existantes
UPDATE commandes SET destinataire_nom = nom_complet WHERE destinataire_nom IS NULL OR destinataire_nom = '';
UPDATE commandes SET destinataire_telephone = telephone WHERE destinataire_telephone IS NULL OR destinataire_telephone = '';
UPDATE commandes SET numero_suivi = CONCAT('BS-TRK-', LPAD(id, 6, '0')) WHERE numero_suivi IS NULL OR numero_suivi = '';
UPDATE commandes SET province = CASE WHEN ville LIKE '%Lubumbashi%' THEN 'Haut-Katanga' WHEN ville LIKE '%Kinshasa%' THEN 'Kinshasa' ELSE NULL END WHERE province IS NULL OR province = '';
UPDATE commandes SET commune_quartier = '' WHERE commune_quartier IS NULL;
UPDATE commandes SET reference_adresse = '' WHERE reference_adresse IS NULL;
UPDATE commandes SET frais_livraison_statut = 'fixe' WHERE frais_livraison_statut IS NULL;
UPDATE commandes SET paiement_statut = 'simule' WHERE paiement_statut IS NULL;

-- historique initial pour commandes existantes sans historique
INSERT INTO commande_statuts_historique (commande_id, ancien_statut, nouveau_statut, commentaire, auteur_id, created_at)
SELECT c.id, NULL, c.statut, 'Initialisation du suivi', NULL, c.created_at
FROM commandes c
LEFT JOIN commande_statuts_historique h ON h.commande_id = c.id
WHERE h.id IS NULL;

-- paiement initial
INSERT INTO paiements (commande_id, methode, statut, reference, montant, notes, created_at)
SELECT c.id, c.methode_paiement, 'simule', CONCAT('SIM-', c.numero_commande), c.total, 'Paiement simulé (projet académique)', c.created_at
FROM commandes c
LEFT JOIN paiements p ON p.commande_id = c.id
WHERE p.id IS NULL;

-- Photographies produits WebP (chemins legacy .svg ou vides uniquement)
UPDATE `produits`
SET `image` = CASE `slug`
  WHEN 'chaussures-running-aeroflex' THEN 'assets/images/produits/photos/chaussures-running-aeroflex.webp'
  WHEN 'chaussures-basketball-slam-dunk-pro' THEN 'assets/images/produits/photos/chaussures-basketball-slam-dunk-pro.webp'
  WHEN 'chaussures-football-velocity-fg' THEN 'assets/images/produits/photos/chaussures-football-velocity-fg.webp'
  WHEN 'chaussures-training-crossfit-grip' THEN 'assets/images/produits/photos/chaussures-training-crossfit-grip.webp'
  WHEN 'maillot-football-domicile-benito-fc' THEN 'assets/images/produits/photos/maillot-football-domicile-benito-fc.webp'
  WHEN 'maillot-basketball-los-leopards' THEN 'assets/images/produits/photos/maillot-basketball-los-leopards.webp'
  WHEN 'survetement-training-pro' THEN 'assets/images/produits/photos/survetement-training-pro.webp'
  WHEN 'tshirt-sport-dryfit' THEN 'assets/images/produits/photos/tshirt-sport-dryfit.webp'
  WHEN 'ballon-football-match-pro' THEN 'assets/images/produits/photos/ballon-football-match-pro.webp'
  WHEN 'ballon-basketball-street-elite' THEN 'assets/images/produits/photos/ballon-basketball-street-elite.webp'
  WHEN 'ballon-football-entrainement' THEN 'assets/images/produits/photos/ballon-football-entrainement.webp'
  WHEN 'kit-halteres-ajustables-20kg' THEN 'assets/images/produits/photos/kit-halteres-ajustables-20kg.webp'
  WHEN 'tapis-de-course-treadlite-x2' THEN 'assets/images/produits/photos/tapis-de-course-treadlite-x2.webp'
  WHEN 'banc-de-musculation-fitnessfold' THEN 'assets/images/produits/photos/banc-de-musculation-fitnessfold.webp'
  WHEN 'corde-a-sauter-prospeed' THEN 'assets/images/produits/photos/corde-a-sauter-prospeed.webp'
  WHEN 'halteres-neoprene-2x5kg' THEN 'assets/images/produits/photos/halteres-neoprene-2x5kg.webp'
  WHEN 'gourde-isotherme-750ml' THEN 'assets/images/produits/photos/gourde-isotherme-750ml.webp'
  WHEN 'sac-de-sport-adventure-40l' THEN 'assets/images/produits/photos/sac-de-sport-adventure-40l.webp'
  WHEN 'chaussettes-de-sport-lot-de-3' THEN 'assets/images/produits/photos/chaussettes-de-sport-lot-de-3.webp'
  WHEN 'protege-tibias-football-pro' THEN 'assets/images/produits/photos/protege-tibias-football-pro.webp'
  WHEN 'gants-gardien-de-but-gripmax' THEN 'assets/images/produits/photos/gants-gardien-de-but-gripmax.webp'
  WHEN 'panier-de-basketball-reglable' THEN 'assets/images/produits/photos/panier-de-basketball-reglable.webp'
  WHEN 'ballon-basketball-indoor-tf-1000' THEN 'assets/images/produits/photos/ballon-basketball-indoor-tf-1000.webp'
  WHEN 'filet-de-panier-renforce' THEN 'assets/images/produits/photos/filet-de-panier-renforce.webp'
  WHEN 'protege-dents-basketball' THEN 'assets/images/produits/photos/protege-dents-basketball.webp'
  WHEN 'brassard-de-compression-edition-limitee' THEN 'assets/images/produits/photos/brassard-de-compression-edition-limitee.webp'
  ELSE `image`
END
WHERE `image` IS NULL
   OR `image` = ''
   OR `image` = CONCAT('assets/images/produits/', `slug`, '.svg');
