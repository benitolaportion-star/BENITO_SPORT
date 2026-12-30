<?php
/**
 * BENITO SPORT - Tests unitaires et de schéma (CLI)
 * Exécution :
 *   DB_SOCKET=/tmp/.../mysql.sock php tests/test_unites.php
 */

declare(strict_types=1);

if (getenv('DB_SOCKET')) {
    putenv('DB_SOCKET=' . getenv('DB_SOCKET'));
}
require_once __DIR__ . '/../includes/init.php';

$pass = 0;
$fail = 0;
$results = [];

function check(string $nom, bool $condition, string $detail = ''): void
{
    global $pass, $fail, $results;
    if ($condition) {
        $pass++;
        $results[] = ['ok' => true, 'nom' => $nom];
        echo "  [OK]   $nom\n";
    } else {
        $fail++;
        $results[] = ['ok' => false, 'nom' => $nom, 'detail' => $detail];
        echo "  [FAIL] $nom" . ($detail !== '' ? " — $detail" : '') . "\n";
    }
}

echo "=== BENITO SPORT - Tests unitaires ===\n\n";

echo "-- Fonctions utilitaires --\n";
check('e() échappe le HTML', e('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;');
check('e() échappe les guillemets', e('a"b\'c') === 'a&quot;b&#039;c');
check('slugify() normalise les accents', slugify('Chaussures Été 2026 !') === 'chaussures-ete-2026', slugify('Chaussures Été 2026 !'));
check('format_prix() contient FC', str_contains(format_prix(1500), 'FC'));
check('format_prix() sépare les milliers', str_contains(format_prix(1500), '1') && str_contains(format_prix(1500), '500'));
check('extrait() tronque', mb_strlen(extrait(str_repeat('a', 200), 50)) <= 51);
check('generer_numero_commande() respecte le format', preg_match('/^BS-\d{8}-[A-F0-9]{6}$/', generer_numero_commande()) === 1);
check('image_produit() convertit un SVG legacy en WebP', str_ends_with(image_produit('assets/images/produits/ballon-football-match-pro.svg'), 'assets/images/produits/photos/ballon-football-match-pro.webp'));
check('image_produit() replie sur placeholder si photo absente', str_ends_with(image_produit('assets/images/produits/inexistant-photo.webp'), 'assets/images/produits/placeholder.svg'));

echo "\n-- Livraison RDC & suivi --\n";
check('26 provinces RDC déclarées', count(provinces_rdc()) === 26);
check('10 statuts de commande déclarés', count(statuts_commande()) === 10);
check('Libellés de statut en français', libelle_statut_commande('en_cours_livraison') === 'En cours de livraison');
check('Normalisation des accents', normaliser_texte_destination('Équateur  /  Butembo') === 'equateur / butembo');

echo "\n-- Validation serveur --\n";
check('Email valide accepté', valider_email('client@example.cd'));
check('Email invalide refusé', !valider_email('pas-un-email'));
check('Entier positif accepté', entier_valide('42', 0));
check('Entier négatif refusé', !entier_valide('-3', 0));
check('Prix valide accepté', prix_valide('12000.50'));
check('Prix négatif refusé', !prix_valide('-10'));
check('Texte trop court refusé', !texte_valide('ab', 3, 10));

echo "\n-- Sécurité --\n";
$hashAdmin = '$2y$10$rf8hBjm7kuNpq/LEH3uJKO.3ZAeWPD8WV/7GCpyZAaPnlYMMQdSC2';
$hashClient = '$2y$10$WNS9M3WtxXDK7xF4JmzabuYA5A5jtn.Xaiux8a0Zf.cu6GRhfSmsS';
check('Mot de passe admin vérifié', password_verify('Admin123!', $hashAdmin));
check('Mot de passe client vérifié', password_verify('Client123!', $hashClient));
check('Mauvais mot de passe rejeté', !password_verify('Mauvais123!', $hashAdmin));

$tok = csrf_token();
check('Jeton CSRF généré (long)', strlen($tok) >= 32);
$_POST['csrf_token'] = $tok;
check('Jeton CSRF valide accepté', csrf_valide());
$_POST['csrf_token'] = str_repeat('0', strlen($tok));
check('Jeton CSRF falsifié rejeté', !csrf_valide());
unset($_POST['csrf_token']);

echo "\n-- Base de données & schéma --\n";
try {
    $pdo = db();
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach (['utilisateurs', 'categories', 'produits', 'panier', 'commandes', 'details_commande'] as $t) {
        check("Table $t présente", in_array($t, $tables, true));
    }

    $moteurs = $pdo->query("SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()")->fetchAll();
    $tousInnodb = true;
    foreach ($moteurs as $m) {
        if ($m['ENGINE'] !== 'InnoDB') $tousInnodb = false;
    }
    check('Toutes les tables en InnoDB', $tousInnodb);

    $nbFk = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE()")->fetchColumn();
    check('Clés étrangères déclarées (>= 6)', $nbFk >= 6, (string) $nbFk);

    check('6 catégories de démonstration', (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn() === 6);
    check('26 produits de démonstration', (int) $pdo->query('SELECT COUNT(*) FROM produits')->fetchColumn() === 26);
    check('25 produits actifs', (int) $pdo->query("SELECT COUNT(*) FROM produits WHERE statut = 'actif'")->fetchColumn() === 25);
    check('3 utilisateurs de démonstration', (int) $pdo->query('SELECT COUNT(*) FROM utilisateurs WHERE email LIKE "%@benito-sport.cd"')->fetchColumn() === 3);

    // Tentative d'injection SQL : doit retourner 0 résultat, pas une erreur.
    $injection = "%' OR 1=1 -- ";
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM produits WHERE nom LIKE ?');
    $stmt->execute([$injection]);
    check("Requête préparée résiste à l'injection", (int) $stmt->fetchColumn() === 0);

    $index = $pdo->query("SHOW INDEX FROM produits")->fetchAll();
    check('Index présents sur produits', count($index) >= 3);

    $tablesRdc = ['zones_livraison', 'commande_statuts_historique', 'paiements'];
    foreach ($tablesRdc as $t) {
        check("Table $t présente", in_array($t, $tables, true));
    }
    check('26 zones provinciales sans tarif inventé', (int) $pdo->query("SELECT COUNT(*) FROM zones_livraison WHERE frais IS NULL AND confirmation_requise = 1")->fetchColumn() === 26);
    $devis = calculer_frais_livraison($pdo, 'Kinshasa', 'Kinshasa');
    check('Devis sans tarif => frais à confirmer', $devis['statut'] === 'a_confirmer' && $devis['confirmation_requise'] === true);
} catch (Throwable $e) {
    check('Connexion base de données', false, $e->getMessage());
}

echo "\n=====================================================\n";
echo "Résultats : $pass réussis, $fail échoués.\n";
echo "=====================================================\n";

@mkdir(__DIR__ . '/resultats', 0775, true);
file_put_contents(__DIR__ . '/resultats/dernier_test_unites.json', json_encode([
    'date' => date('c'),
    'pass' => $pass,
    'fail' => $fail,
    'results' => $results,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

exit($fail === 0 ? 0 : 1);
