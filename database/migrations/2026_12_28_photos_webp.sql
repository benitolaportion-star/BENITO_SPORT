-- Migration photographies produits WebP (idempotente, sans suppression)
-- Corrige uniquement les chemins legacy .svg ou vides vers les photos locales.
-- N'écrase ni les chemins WebP existants ni les téléversements personnalisés.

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
