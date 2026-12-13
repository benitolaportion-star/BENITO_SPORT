<?php
/**
 * BENITO SPORT - Générateur d'images de remplacement (SVG).
 * Produit des visuels locaux propres pour les produits et catégories
 * de démonstration. À remplacer par de vraies photos via l'admin.
 *
 * Usage : /opt/lampp/bin/php tests/generer_placeholders.php
 */

declare(strict_types=1);

$racine = dirname(__DIR__);

$categories = [
    'chaussures-sportives'        => ['Chaussures sportives', 'CS', '#21c26a'],
    'maillots-vetements-sportifs' => ['Maillots & vêtements', 'MV', '#2bd67b'],
    'ballons'                     => ['Ballons', 'BA', '#1fb35f'],
    'fitness-musculation'         => ['Fitness & musculation', 'FM', '#17a856'],
    'accessoires-sportifs'        => ['Accessoires sportifs', 'AS', '#25cc70'],
    'equipements-basketball'      => ['Équipements basketball', 'EB', '#1aa85a'],
];

$produits = [
    'chaussures-running-aeroflex'        => ['Chaussures de running AeroFlex', 'Chaussures'],
    'chaussures-basketball-slam-dunk-pro' => ['Chaussures de basketball Slam Dunk Pro', 'Chaussures'],
    'chaussures-football-velocity-fg'    => ['Chaussures de football Velocity FG', 'Chaussures'],
    'chaussures-training-crossfit-grip'  => ['Chaussures de training CrossFit Grip', 'Chaussures'],
    'maillot-football-domicile-benito-fc' => ['Maillot de football domicile Benito FC', 'Maillots'],
    'maillot-basketball-los-leopards'    => ['Maillot de basketball Los Leopards', 'Maillots'],
    'survetement-training-pro'           => ['Survêtement training Pro', 'Vêtements'],
    'tshirt-sport-dryfit'                => ['T-shirt sport DryFit', 'Vêtements'],
    'ballon-football-match-pro'          => ['Ballon de football Match Pro', 'Ballons'],
    'ballon-basketball-street-elite'     => ['Ballon de basketball Street Elite', 'Ballons'],
    'ballon-football-entrainement'       => ['Ballon de football entraînement', 'Ballons'],
    'kit-halteres-ajustables-20kg'       => ['Kit haltères ajustables 20 kg', 'Fitness'],
    'tapis-de-course-treadlite-x2'       => ['Tapis de course TreadLite X2', 'Fitness'],
    'banc-de-musculation-fitnessfold'    => ['Banc de musculation FitnessFold', 'Fitness'],
    'corde-a-sauter-prospeed'            => ['Corde à sauter ProSpeed', 'Fitness'],
    'halteres-neoprene-2x5kg'            => ['Haltères néoprène 2 x 5 kg', 'Fitness'],
    'gourde-isotherme-750ml'             => ['Gourde isotherme 750 ml', 'Accessoires'],
    'sac-de-sport-adventure-40l'         => ['Sac de sport Adventure 40 L', 'Accessoires'],
    'chaussettes-de-sport-lot-de-3'      => ['Chaussettes de sport lot de 3', 'Accessoires'],
    'protege-tibias-football-pro'        => ['Protège-tibias football Pro', 'Accessoires'],
    'gants-gardien-de-but-gripmax'       => ['Gants de gardien de but GripMax', 'Accessoires'],
    'panier-de-basketball-reglable'      => ['Panier de basketball réglable', 'Basketball'],
    'ballon-basketball-indoor-tf-1000'   => ['Ballon de basketball indoor TF-1000', 'Basketball'],
    'filet-de-panier-renforce'           => ['Filet de panier renforcé', 'Basketball'],
    'protege-dents-basketball'           => ['Protège-dents basketball', 'Basketball'],
    'brassard-de-compression-edition-limitee' => ['Brassard de compression édition limitée', 'Chaussures'],
];

function monogramme(string $texte): string
{
    $mots = preg_split('/\s+/u', trim($texte)) ?: [];
    $lettres = '';
    foreach ($mots as $mot) {
        if ($mot === '' || !preg_match('/[\p{L}\p{N}]/u', $mot)) {
            continue;
        }
        $lettres .= mb_strtoupper(mb_substr($mot, 0, 1));
        if (mb_strlen($lettres) >= 2) {
            break;
        }
    }
    return $lettres !== '' ? $lettres : 'BS';
}

function decouper(string $texte, int $maxParLigne): array
{
    $mots = preg_split('/\s+/u', trim($texte)) ?: [];
    $lignes = [];
    $courante = '';
    foreach ($mots as $mot) {
        $essai = $courante === '' ? $mot : $courante . ' ' . $mot;
        if (mb_strlen($essai) > $maxParLigne && $courante !== '') {
            $lignes[] = $courante;
            $courante = $mot;
        } else {
            $courante = $essai;
        }
    }
    if ($courante !== '') {
        $lignes[] = $courante;
    }
    return array_slice($lignes, 0, 3);
}

function svg_produit(string $nom, string $categorie, string $accent): string
{
    $mono = htmlspecialchars(monogramme($nom), ENT_QUOTES);
    $categorie = htmlspecialchars($categorie, ENT_QUOTES);
    $lignes = decouper($nom, 20);
    $y = 468;
    $texte = '';
    foreach ($lignes as $i => $ligne) {
        $taille = $i === 0 ? 34 : 30;
        $texte .= '<text x="60" y="' . $y . '" font-family="Segoe UI, Arial, sans-serif" font-size="' . $taille . '" font-weight="700" fill="#ffffff">'
            . htmlspecialchars($ligne, ENT_QUOTES) . '</text>';
        $y += 40;
    }

    return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="600" height="600" viewBox="0 0 600 600">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="#0a0f0c"/>
      <stop offset="0.55" stop-color="#0f1b14"/>
      <stop offset="1" stop-color="#07110b"/>
    </linearGradient>
    <radialGradient id="glow" cx="70%" cy="30%" r="60%">
      <stop offset="0" stop-color="{$accent}" stop-opacity="0.55"/>
      <stop offset="1" stop-color="{$accent}" stop-opacity="0"/>
    </radialGradient>
    <linearGradient id="accent" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="{$accent}"/>
      <stop offset="1" stop-color="#0e7a3f"/>
    </linearGradient>
  </defs>
  <rect width="600" height="600" fill="url(#bg)"/>
  <rect width="600" height="600" fill="url(#glow)"/>
  <g opacity="0.10" stroke="{$accent}" stroke-width="2" fill="none">
    <circle cx="470" cy="140" r="120"/>
    <circle cx="470" cy="140" r="160"/>
    <path d="M-40 520 L220 260 L260 300 L0 560 Z"/>
  </g>
  <rect x="60" y="70" width="180" height="46" rx="23" fill="url(#accent)"/>
  <text x="150" y="101" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-size="22" font-weight="800" fill="#04140a" letter-spacing="2">BENITO</text>
  <text x="150" y="150" font-family="Segoe UI, Arial, sans-serif" font-size="18" font-weight="600" fill="{$accent}" letter-spacing="4">SPORT</text>
  <circle cx="440" cy="250" r="120" fill="none" stroke="url(#accent)" stroke-width="8" opacity="0.9"/>
  <text x="440" y="290" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-size="120" font-weight="800" fill="url(#accent)" opacity="0.85">{$mono}</text>
  <rect x="42" y="420" width="516" height="2" fill="{$accent}" opacity="0.4"/>
  {$texte}
  <text x="60" y="560" font-family="Segoe UI, Arial, sans-serif" font-size="18" font-weight="600" fill="{$accent}" letter-spacing="3">{$categorie}</text>
</svg>
SVG;
}

function svg_categorie(string $nom, string $mono, string $accent): string
{
    $nom = htmlspecialchars($nom, ENT_QUOTES);
    $mono = htmlspecialchars($mono, ENT_QUOTES);
    return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="800" height="520" viewBox="0 0 800 520">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="#08110c"/>
      <stop offset="1" stop-color="#0f2317"/>
    </linearGradient>
    <radialGradient id="glow" cx="80%" cy="20%" r="70%">
      <stop offset="0" stop-color="{$accent}" stop-opacity="0.6"/>
      <stop offset="1" stop-color="{$accent}" stop-opacity="0"/>
    </radialGradient>
  </defs>
  <rect width="800" height="520" fill="url(#bg)"/>
  <rect width="800" height="520" fill="url(#glow)"/>
  <g opacity="0.12" stroke="{$accent}" stroke-width="3" fill="none">
    <circle cx="640" cy="120" r="140"/>
    <circle cx="640" cy="120" r="190"/>
  </g>
  <text x="640" y="210" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-size="180" font-weight="800" fill="{$accent}" opacity="0.9">{$mono}</text>
  <rect x="60" y="80" width="150" height="42" rx="21" fill="{$accent}"/>
  <text x="135" y="108" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-size="20" font-weight="800" fill="#04140a" letter-spacing="2">BENITO</text>
  <text x="60" y="400" font-family="Segoe UI, Arial, sans-serif" font-size="46" font-weight="800" fill="#ffffff">{$nom}</text>
  <text x="60" y="446" font-family="Segoe UI, Arial, sans-serif" font-size="20" font-weight="600" fill="{$accent}" letter-spacing="3">DÉCOUVRIR LA COLLECTION</text>
</svg>
SVG;
}

@mkdir($racine . '/assets/images/produits', 0775, true);
@mkdir($racine . '/assets/images/categories', 0775, true);

foreach ($categories as $slug => $info) {
    $file = $racine . '/assets/images/categories/' . $slug . '.svg';
    file_put_contents($file, svg_categorie($info[0], $info[1], $info[2]));
    echo "catégorie : $slug\n";
}

foreach ($produits as $slug => $info) {
    $file = $racine . '/assets/images/produits/' . $slug . '.svg';
    $accent = '#22c55e';
    file_put_contents($file, svg_produit($info[0], $info[1], $accent));
    echo "produit   : $slug\n";
}

// Placeholder générique
$file = $racine . '/assets/images/produits/placeholder.svg';
file_put_contents($file, svg_produit('Image produit', 'BENITO SPORT', '#22c55e'));
echo "placeholder généré\n";
echo "Terminé.\n";
