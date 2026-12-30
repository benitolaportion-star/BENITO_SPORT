UPDATE `produits`
SET `description` = CASE `slug`
  WHEN 'chaussures-running-aeroflex' THEN 'Amorti souple et tige aérée pour les sorties régulières sur route. La semelle accompagne la foulée sans alourdir le pied.'
  WHEN 'chaussures-basketball-slam-dunk-pro' THEN 'Col remonté et semelle à forte accroche pour les appuis et changements de direction sur parquet. Conçues pour les séances intensives de jeu.'
  WHEN 'chaussures-football-velocity-fg' THEN 'Crampons adaptés aux terrains secs, avec une tige fine pour un contact précis avec le ballon. Un choix simple pour l’entraînement comme pour le match.'
  WHEN 'chaussures-training-crossfit-grip' THEN 'Assise plate et renforts latéraux pour rester stable pendant les squats, les charges et les circuits fonctionnels.'
  WHEN 'maillot-football-domicile-benito-fc' THEN 'Coupe de jeu aux couleurs BENITO SPORT, avec un tissu léger qui évacue la transpiration pendant les matchs.'
  WHEN 'maillot-basketball-los-leopards' THEN 'Maillot sans manches à coupe ample pour la liberté des épaules au tir. Impression résistante aux lavages répétés.'
  WHEN 'survetement-training-pro' THEN 'Veste zippée et pantalon assorti pour l’échauffement, les trajets et les séances en salle. Tissu souple qui suit les mouvements.'
  WHEN 'tshirt-sport-dryfit' THEN 'Maille fine à séchage rapide pour les entraînements quotidiens. Se porte seul ou sous un maillot.'
  WHEN 'ballon-football-match-pro' THEN 'Taille 5, enveloppe thermosoudée pour garder sa forme sur gazon naturel comme synthétique. Adapté aux rencontres et aux séances exigeantes.'
  WHEN 'ballon-basketball-street-elite' THEN 'Taille 7 avec revêtement granuleux qui garde la prise en main sur les terrains extérieurs poussiéreux.'
  WHEN 'ballon-football-entrainement' THEN 'Taille 5 à enveloppe robuste pour répéter les passes et les tirs sans ménager le ballon. Un basique du quotidien d’entraînement.'
  WHEN 'kit-halteres-ajustables-20kg' THEN 'Deux haltères réglables pour faire évoluer la charge sans multiplier le matériel. Poignées striées et disques vissés pour un maintien sûr.'
  WHEN 'tapis-de-course-treadlite-x2' THEN 'Bande de course pliable avec affichage LCD et plusieurs programmes d’allure. Pensé pour les séances de cardio à domicile.'
  WHEN 'banc-de-musculation-fitnessfold' THEN 'Dossier inclinable et assise repliable pour le développé, les abdominaux et les exercices avec haltères. Se range facilement après la séance.'
  WHEN 'corde-a-sauter-prospeed' THEN 'Roulements fluides et longueur réglable pour enchaîner les sauts sans accroc. Utile pour échauffer ou travailler la coordination.'
  WHEN 'halteres-neoprene-2x5kg' THEN 'Paire de 5 kg enrobée de néoprène pour une prise confortable et une pose sans bruit. Pratique pour le fitness et la tonification.'
  WHEN 'gourde-isotherme-750ml' THEN 'Double paroi en inox de 750 ml qui conserve les boissons fraîches pendant la journée. Bouchon étanche pour le sac de sport.'
  WHEN 'sac-de-sport-adventure-40l' THEN 'Volume de 40 L avec compartiment séparé pour les chaussures et bandoulière rembourrée. De quoi rassembler tenue, ballon et accessoires.'
  WHEN 'chaussettes-de-sport-lot-de-3' THEN 'Lot de trois paires à maille respirante, avec renforts au talon et aux orteils pour les longues séances.'
  WHEN 'protege-tibias-football-pro' THEN 'Coque rigide légère et doublure intérieure pour protéger le tibia sans gêner le mouvement. Se glisse sous les chaussettes de jeu.'
  WHEN 'gants-gardien-de-but-gripmax' THEN 'Paume en latex adhérent et doigts protégés pour amortir les tirs. La prise reste stable par temps sec comme par temps humide.'
  WHEN 'panier-de-basketball-reglable' THEN 'Hauteur ajustable et cerceau renforcé pour installer un terrain de jeu à la maison. Filet résistant aux usages répétés.'
  WHEN 'ballon-basketball-indoor-tf-1000' THEN 'Taille 7 en cuir composite à grain fin, pensé pour le rebond et le toucher sur parquet.'
  WHEN 'filet-de-panier-renforce' THEN 'Filet de remplacement en nylon tressé, simple à fixer sur un cerceau standard. Supporte les séances extérieures répétées.'
  WHEN 'protege-dents-basketball' THEN 'Protège-dents thermoformable à adapter à la mâchoire, livré avec son boîtier de transport.'
  WHEN 'brassard-de-compression-edition-limitee' THEN 'Brassard de maintien musculaire pour l’avant-bras, en édition limitée. Article retiré de la vente.'
  ELSE `description`
END
WHERE `slug` IN (
  'chaussures-running-aeroflex', 'chaussures-basketball-slam-dunk-pro', 'chaussures-football-velocity-fg',
  'chaussures-training-crossfit-grip', 'maillot-football-domicile-benito-fc', 'maillot-basketball-los-leopards',
  'survetement-training-pro', 'tshirt-sport-dryfit', 'ballon-football-match-pro',
  'ballon-basketball-street-elite', 'ballon-football-entrainement', 'kit-halteres-ajustables-20kg',
  'tapis-de-course-treadlite-x2', 'banc-de-musculation-fitnessfold', 'corde-a-sauter-prospeed',
  'halteres-neoprene-2x5kg', 'gourde-isotherme-750ml', 'sac-de-sport-adventure-40l',
  'chaussettes-de-sport-lot-de-3', 'protege-tibias-football-pro', 'gants-gardien-de-but-gripmax',
  'panier-de-basketball-reglable', 'ballon-basketball-indoor-tf-1000', 'filet-de-panier-renforce',
  'protege-dents-basketball', 'brassard-de-compression-edition-limitee'
);
