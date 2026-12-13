<?php
/**
 * BENITO SPORT - Tests d'intégration HTTP
 * ---------------------------------------------------------------
 * Prérequis : serveur PHP lancé sur http://127.0.0.1:8099 et base de
 * démonstration importée. Exemple :
 *
 *   DB_SOCKET=/tmp/.../mysql.sock php -S 127.0.0.1:8099 -t /opt/lampp/htdocs
 *   DB_SOCKET=/tmp/.../mysql.sock php tests/test_http.php
 *
 * Le script crée un compte de test et une commande réelle dans la base
 * de démonstration. À exécuter sur une base jetable.
 */

declare(strict_types=1);

$baseUrl = getenv('TEST_BASE_URL') ?: 'http://127.0.0.1:8099/benito_sport';
$baseUrl = rtrim($baseUrl, '/');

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

function jar(string $nom): string
{
    $f = sys_get_temp_dir() . '/bsjar_' . $nom . '_' . getmypid() . '.txt';
    @unlink($f);
    return $f;
}

function req(string $method, string $path, string $jar, ?array $data = null): array
{
    global $baseUrl;
    $url = preg_match('#^https?://#i', $path) ? $path : $baseUrl . '/' . ltrim($path, '/');
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR      => $jar,
        CURLOPT_COOKIEFILE     => $jar,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_HEADER         => false,
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data ?? []));
    }
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $loc  = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
    $err  = curl_error($ch);
    curl_close($ch);
    return ['code' => $code, 'body' => (string) $body, 'location' => $loc, 'error' => $err];
}

function csrf(string $html): string
{
    if (preg_match('/name="csrf_token" value="([a-f0-9]{16,})"/', $html, $m)) {
        return $m[1];
    }
    return '';
}

function req_multipart(string $path, string $jar, array $fields, array $files): array
{
    global $baseUrl;
    $url = $baseUrl . '/' . ltrim($path, '/');
    $payload = $fields;
    foreach ($files as $champ => $fichier) {
        $payload[$champ] = new CURLFile($fichier['path'], $fichier['mime'], $fichier['name']);
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR      => $jar,
        CURLOPT_COOKIEFILE     => $jar,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
    ]);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $loc  = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
    curl_close($ch);
    return ['code' => $code, 'body' => (string) $body, 'location' => $loc];
}

/* --- Connexion base de test ------------------------------------- */
$dsn = getenv('DB_SOCKET')
    ? 'mysql:unix_socket=' . getenv('DB_SOCKET') . ';dbname=benito_sport_db;charset=utf8mb4'
    : 'mysql:host=127.0.0.1;port=3306;dbname=benito_sport_db;charset=utf8mb4';
try {
    $pdo = new PDO($dsn, getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Throwable $e) {
    fwrite(STDERR, "Base de test inaccessible : " . $e->getMessage() . "\n");
    exit(2);
}

echo "=== BENITO SPORT - Tests d'intégration HTTP ===\n";
echo "Base URL : $baseUrl\n\n";

/* --- 0. Serveur disponible -------------------------------------- */
$home = req('GET', 'index.php', jar('guest'));
if ($home['code'] !== 200) {
    fwrite(STDERR, "Serveur indisponible (code {$home['code']}). Lancez le serveur PHP d'abord.\n");
    exit(2);
}

echo "-- Pages publiques --\n";
check('Accueil accessible (200)', $home['code'] === 200);
check('Accueil contient BENITO SPORT', str_contains($home['body'], 'BENITO'));

$catalogue = req('GET', 'produits.php', jar('guest'));
check('Catalogue accessible (200)', $catalogue['code'] === 200);
check('Catalogue affiche des produits', str_contains($catalogue['body'], 'product-card'));

$detail = req('GET', 'detail-produit.php?slug=chaussures-running-aeroflex', jar('guest2'));
check('Détail produit accessible', $detail['code'] === 200 && str_contains($detail['body'], 'AeroFlex'));
check('Jeton CSRF présent sur le détail', csrf($detail['body']) !== '');

$recherche = req('GET', 'produits.php?q=zzzzintrouvablezzzz', jar('guest3'));
check('Recherche sans résultat gérée', str_contains($recherche['body'], 'Aucun produit ne correspond'));

$detail404 = req('GET', 'detail-produit.php?slug=inexistant-xyz', jar('guest4'));
check('Produit inexistant renvoie 404', $detail404['code'] === 404);

echo "\n-- Contrôle d'accès --\n";
$adminAnon = req('GET', 'admin/dashboard.php', jar('anon'));
check("Admin interdit sans connexion (redirection)", $adminAnon['code'] === 302 && str_contains($adminAnon['location'], 'connexion.php'));

/* --- 1. Inscription --------------------------------------------- */
echo "\n-- Inscription & connexion --\n";
$jarUser = jar('user');
$pageIns = req('GET', 'utilisateurs/inscription.php', $jarUser);
$tok = csrf($pageIns['body']);
check('Page inscription accessible', $pageIns['code'] === 200 && $tok !== '');

$emailTest = 'test' . time() . rand(100, 999) . '@benito-test.local';
$inscription = req('POST', 'utilisateurs/inscription.php', $jarUser, [
    'csrf_token' => $tok,
    'nom' => 'Testeur', 'prenom' => 'Alice', 'email' => $emailTest,
    'telephone' => '+243810000999', 'adresse' => '10 avenue de test', 'ville' => 'Kinshasa', 'code_postal' => '1000',
    'mot_de_passe' => 'Test1234!', 'confirmation' => 'Test1234!',
]);
check('Inscription valide acceptée (redirection)', $inscription['code'] === 302 && str_contains($inscription['location'], 'connexion.php'), $inscription['body']);

$stmt = $pdo->prepare('SELECT id, mot_de_passe FROM utilisateurs WHERE email = ?');
$stmt->execute([$emailTest]);
$userRow = $stmt->fetch();
check('Utilisateur créé en base', (bool) $userRow);
check('Mot de passe stocké haché (bcrypt)', $userRow && str_starts_with($userRow['mot_de_passe'], '$2y$'));
check('Mot de passe non stocké en clair', $userRow && $userRow['mot_de_passe'] !== 'Test1234!');

$pageCo = req('GET', 'utilisateurs/connexion.php', $jarUser);
$tokCo = csrf($pageCo['body']);
$connexion = req('POST', 'utilisateurs/connexion.php', $jarUser, [
    'csrf_token' => $tokCo, 'email' => $emailTest, 'mot_de_passe' => 'Test1234!',
]);
check('Connexion acceptée', $connexion['code'] === 302);

$jarBad = jar('bad');
$tokBad = csrf(req('GET', 'utilisateurs/connexion.php', $jarBad)['body']);
$mauvais = req('POST', 'utilisateurs/connexion.php', $jarBad, [
    'csrf_token' => $tokBad,
    'email' => $emailTest, 'mot_de_passe' => 'MauvaisMotDePasse1',
]);
check('Mauvais mot de passe refusé', $mauvais['code'] === 200 && str_contains($mauvais['body'], 'Identifiants incorrects'));

$profil = req('GET', 'utilisateurs/profil.php', $jarUser);
check('Profil accessible après connexion', $profil['code'] === 200 && str_contains($profil['body'], 'Informations personnelles'));

/* --- 2. Panier -------------------------------------------------- */
echo "\n-- Panier --\n";
$tok2 = csrf($profil['body']);
$stockAvant = (int) $pdo->query('SELECT stock FROM produits WHERE id = 19')->fetchColumn();

$ajout = req('POST', 'panier.php', $jarUser, [
    'csrf_token' => $tok2, 'action' => 'ajouter', 'produit_id' => 19, 'quantite' => 2, 'taille' => '42', 'couleur' => 'Blanc',
]);
check('Ajout au panier (redirection)', $ajout['code'] === 302);

$panier = req('GET', 'panier.php', $jarUser);
check('Article présent dans le panier', str_contains($panier['body'], 'Chaussettes de sport'));

$qteNeg = req('POST', 'panier.php', $jarUser, [
    'csrf_token' => $tok2, 'action' => 'modifier', 'ligne_id' => 1, 'quantite' => -5,
]);
check('Quantité négative refusée', $qteNeg['code'] === 302);
$panier2 = req('GET', 'panier.php', $jarUser);
check('Le panier reste cohérent après refus', str_contains($panier2['body'], 'quantité doit être supérieure'));

$stock13 = (int) $pdo->query('SELECT stock FROM produits WHERE id = 13')->fetchColumn();
$surStock = req('POST', 'panier.php', $jarUser, [
    'csrf_token' => $tok2, 'action' => 'ajouter', 'produit_id' => 13, 'quantite' => $stock13 + 50, 'taille' => '', 'couleur' => '',
]);
$panierSurStock = req('GET', 'panier.php', $jarUser);
check('Ajout supérieur au stock refusé', str_contains($panierSurStock['body'], 'dépasse le stock disponible'));
check('Produit sur-stocké absent du panier', !str_contains($panierSurStock['body'], 'Tapis de course'));

/* --- 3. Commande ------------------------------------------------ */
echo "\n-- Commande & stock --\n";
$pageCmd = req('GET', 'commande.php', $jarUser);
check('Page commande accessible avec panier', $pageCmd['code'] === 200 && str_contains($pageCmd['body'], 'Livraison'));
$tokCmd = csrf($pageCmd['body']);

$commande = req('POST', 'commande.php', $jarUser, [
    'csrf_token' => $tokCmd,
    'nom_complet' => 'Alice Testeur', 'email' => $emailTest, 'telephone' => '+243810000999',
    'adresse' => '10 avenue de test', 'ville' => 'Kinshasa', 'code_postal' => '1000', 'pays' => 'RD Congo',
    'notes' => 'Test automatisé', 'methode_paiement' => 'paiement_livraison',
]);
check('Commande enregistrée (redirection confirmation)', $commande['code'] === 302 && str_contains($commande['location'], 'confirmation.php'), $commande['body']);

$conf = req('GET', $commande['location'], $jarUser);
check('Page confirmation accessible au client', $conf['code'] === 200 && str_contains($conf['body'], 'commande est enregistrée'));

$stmt = $pdo->prepare('SELECT * FROM commandes WHERE email = ? ORDER BY id DESC LIMIT 1');
$stmt->execute([$emailTest]);
$cmdRow = $stmt->fetch();
check('Commande en base', (bool) $cmdRow);
check('Numéro de commande généré', $cmdRow && preg_match('/^BS-\d{8}-[A-F0-9]{6}$/', $cmdRow['numero_commande']) === 1);
check('Transaction : total cohérent', $cmdRow && abs((float) $cmdRow['total'] - ((float) $cmdRow['sous_total'] + (float) $cmdRow['frais_livraison'])) < 0.01);

$stockApres = (int) $pdo->query('SELECT stock FROM produits WHERE id = 19')->fetchColumn();
check('Stock décrémenté de 2', $stockApres === $stockAvant - 2, "avant=$stockAvant apres=$stockApres");

$nbLignes = (int) $pdo->query('SELECT COUNT(*) FROM details_commande WHERE commande_id = ' . (int) $cmdRow['id'])->fetchColumn();
check('Détails de commande enregistrés', $nbLignes >= 1);

$panierVide = req('GET', 'panier.php', $jarUser);
check('Panier vidé après commande', str_contains($panierVide['body'], 'Votre panier est vide'));

$historique = req('GET', 'utilisateurs/historique.php', $jarUser);
check('Historique affiche la commande', $historique['code'] === 200 && str_contains($historique['body'], $cmdRow['numero_commande']));

$detailCmd = req('GET', 'utilisateurs/commande-detail.php?id=' . (int) $cmdRow['id'], $jarUser);
check('Détail de sa propre commande accessible', $detailCmd['code'] === 200 && str_contains($detailCmd['body'], $cmdRow['numero_commande']));

/* --- 3bis. Anti-survente et transaction ------------------------- */
echo "\n-- Anti-survente & transaction --\n";
$tokRe = csrf(req('GET', 'produits.php', $jarUser)['body']);
req('POST', 'panier.php', $jarUser, [
    'csrf_token' => $tokRe, 'action' => 'ajouter', 'produit_id' => 11, 'quantite' => 2, 'taille' => 'Taille 5', 'couleur' => 'Blanc',
]);
$stock11 = (int) $pdo->query('SELECT stock FROM produits WHERE id = 11')->fetchColumn();
$pdo->exec('UPDATE produits SET stock = 1 WHERE id = 11');

$stmt = $pdo->prepare('SELECT COUNT(*) FROM commandes WHERE utilisateur_id = ?');
$stmt->execute([(int) $userRow['id']]);
$nbCommandesAvant = (int) $stmt->fetchColumn();

$pageCmd2 = req('GET', 'commande.php', $jarUser);
check('Commande bloquée quand stock insuffisant (affichage)', str_contains($pageCmd2['body'], 'article indisponible'));
$tokFailCmd = csrf($pageCmd2['body']);
$cmdEchouee = req('POST', 'commande.php', $jarUser, [
    'csrf_token' => $tokFailCmd,
    'nom_complet' => 'Alice Testeur', 'email' => $emailTest, 'telephone' => '+243810000999',
    'adresse' => '10 avenue de test', 'ville' => 'Kinshasa', 'code_postal' => '1000', 'pays' => 'RD Congo',
    'notes' => '', 'methode_paiement' => 'paiement_livraison',
]);
check('Validation serveur refuse la survente', $cmdEchouee['code'] === 200 && str_contains($cmdEchouee['body'], 'ne sont plus disponibles'), (string) $cmdEchouee['code']);

$stmt->execute([(int) $userRow['id']]);
$nbCommandesApres = (int) $stmt->fetchColumn();
check('Aucune commande créée en cas de stock insuffisant', $nbCommandesApres === $nbCommandesAvant);
$stock11Apres = (int) $pdo->query('SELECT stock FROM produits WHERE id = 11')->fetchColumn();
check('Stock inchangé après échec (rollback)', $stock11Apres === 1);

$pdo->exec('UPDATE produits SET stock = ' . $stock11 . ' WHERE id = 11');
$tokVider = csrf($cmdEchouee['body']);
req('POST', 'panier.php', $jarUser, ['csrf_token' => $tokVider, 'action' => 'vider']);

/* --- 4. Contrôle de propriété ----------------------------------- */
echo "\n-- Contrôle de propriété --\n";
$autreCommande = req('GET', 'utilisateurs/commande-detail.php?id=1', $jarUser);
check("Accès à la commande d'un autre client refusé", str_contains($autreCommande['body'], 'Commande introuvable'));

/* --- 5. CSRF ---------------------------------------------------- */
echo "\n-- Protection CSRF --\n";
$jarCsrf = jar('csrf');
$tokCsrf = csrf(req('GET', 'utilisateurs/connexion.php', $jarCsrf)['body']);
$sansToken = req('POST', 'panier.php', $jarCsrf, ['action' => 'ajouter', 'produit_id' => 19, 'quantite' => 1]);
check('POST panier sans jeton CSRF refusé (403)', $sansToken['code'] === 403 && str_contains($sansToken['body'], 'Requête refusée'));

/* --- 6. Administration ------------------------------------------ */
echo "\n-- Administration --\n";
$jarAdmin = jar('admin');
$pageAdminCo = req('GET', 'utilisateurs/connexion.php', $jarAdmin);
$tokAdmin = csrf($pageAdminCo['body']);
$loginAdmin = req('POST', 'utilisateurs/connexion.php', $jarAdmin, [
    'csrf_token' => $tokAdmin, 'email' => 'admin@benito-sport.cd', 'mot_de_passe' => 'Admin123!',
]);
check('Connexion administrateur', $loginAdmin['code'] === 302);

$dash = req('GET', 'admin/dashboard.php', $jarAdmin);
check('Tableau de bord admin accessible', $dash['code'] === 200 && str_contains($dash['body'], 'Tableau de bord'));
check('Statistiques affichées', str_contains($dash['body'], 'Produits') && str_contains($dash['body'], 'Commandes'));

$adminProds = req('GET', 'admin/produits.php', $jarAdmin);
check('Liste admin des produits', $adminProds['code'] === 200 && str_contains($adminProds['body'], 'Ajouter un produit'));

// Création d'un produit
$pageAjout = req('GET', 'admin/ajouter-produit.php', $jarAdmin);
$tokAjout = csrf($pageAjout['body']);

// Sécurité du téléversement : un faux fichier .jpg contenant du PHP doit être refusé.
$fauxFichier = sys_get_temp_dir() . '/bs_fake_' . getmypid() . '.jpg';
file_put_contents($fauxFichier, '<?php echo "pwned";');
$nomUploadTest = 'Upload interdit test ' . time();
$uploadInvalide = req_multipart('admin/ajouter-produit.php', $jarAdmin, [
    'csrf_token' => $tokAjout, 'nom' => $nomUploadTest, 'categorie_id' => 1,
    'description' => 'Tentative de téléversement malveillant pour le test.', 'prix' => '1000',
    'prix_promo' => '', 'stock' => '1', 'marque' => '', 'taille' => '', 'couleur' => '', 'statut' => 'actif',
], ['image' => ['path' => $fauxFichier, 'mime' => 'image/jpeg', 'name' => 'evil.jpg']]);
@unlink($fauxFichier);
check('Téléversement non-image refusé', $uploadInvalide['code'] === 200 && str_contains($uploadInvalide['body'], 'image non autoris'), (string) $uploadInvalide['code']);
$stmt = $pdo->prepare('SELECT COUNT(*) FROM produits WHERE nom = ?');
$stmt->execute([$nomUploadTest]);
check('Aucun produit créé par un upload invalide', (int) $stmt->fetchColumn() === 0);

$nomProduit = 'Produit Test ' . time();
$creation = req('POST', 'admin/ajouter-produit.php', $jarAdmin, [
    'csrf_token' => $tokAjout, 'nom' => $nomProduit, 'categorie_id' => 1,
    'description' => 'Produit créé par le test automatique de validation.',
    'prix' => '12345', 'prix_promo' => '', 'stock' => '7', 'marque' => 'TestBrand',
    'taille' => '40', 'couleur' => 'Noir', 'statut' => 'actif', 'vedette' => '1',
]);
check('Création produit (redirection)', $creation['code'] === 302, $creation['body']);
$stmt = $pdo->prepare('SELECT id FROM produits WHERE nom = ?');
$stmt->execute([$nomProduit]);
$prodId = (int) $stmt->fetchColumn();
check('Produit créé en base', $prodId > 0);

$modif = req('POST', 'admin/modifier-produit.php?id=' . $prodId, $jarAdmin, [
    'csrf_token' => $tokAjout, 'nom' => $nomProduit . ' modifié', 'categorie_id' => 2,
    'description' => 'Description mise à jour par le test automatique.', 'prix' => '15000',
    'prix_promo' => '13000', 'stock' => '9', 'marque' => 'TestBrand', 'taille' => '41',
    'couleur' => 'Vert', 'statut' => 'actif',
]);
check('Modification produit (redirection)', $modif['code'] === 302);
$stmt = $pdo->prepare('SELECT prix, stock FROM produits WHERE id = ?');
$stmt->execute([$prodId]);
$prodMaj = $stmt->fetch();
check('Modification enregistrée', $prodMaj && (float) $prodMaj['prix'] === 15000.0 && (int) $prodMaj['stock'] === 9);

$suppr = req('POST', 'admin/supprimer-produit.php', $jarAdmin, ['csrf_token' => $tokAjout, 'id' => $prodId]);
check('Suppression produit (redirection)', $suppr['code'] === 302);
$stmt = $pdo->prepare('SELECT COUNT(*) FROM produits WHERE id = ?');
$stmt->execute([$prodId]);
check('Produit supprimé de la base', (int) $stmt->fetchColumn() === 0);

// Un client ne peut pas accéder à l'admin
$adminParClient = req('GET', 'admin/dashboard.php', $jarUser);
check('Client interdit sur la page admin', $adminParClient['code'] === 302 && str_contains($adminParClient['location'], 'connexion.php'));

// Gestion du statut de commande
$pageCmdAdmin = req('GET', 'admin/commande-detail.php?id=' . (int) $cmdRow['id'], $jarAdmin);
$tokStat = csrf($pageCmdAdmin['body']);
$majStatut = req('POST', 'admin/commande-detail.php?id=' . (int) $cmdRow['id'], $jarAdmin, [
    'csrf_token' => $tokStat, 'id' => (int) $cmdRow['id'], 'statut' => 'confirmee',
]);
check('Mise à jour du statut de commande', $majStatut['code'] === 302);
$stmt = $pdo->prepare('SELECT statut FROM commandes WHERE id = ?');
$stmt->execute([(int) $cmdRow['id']]);
check('Statut commande = confirmee', $stmt->fetchColumn() === 'confirmee');

/* --- 7. Déconnexion --------------------------------------------- */
echo "\n-- Déconnexion --\n";
$profil2 = req('GET', 'utilisateurs/profil.php', $jarUser);
$tokDeco = csrf($profil2['body']);
$deco = req('POST', 'utilisateurs/deconnexion.php', $jarUser, ['csrf_token' => $tokDeco]);
check('Déconnexion (redirection)', $deco['code'] === 302);
$apresDeco = req('GET', 'utilisateurs/profil.php', $jarUser);
check('Profil inaccessible après déconnexion', $apresDeco['code'] === 302);

/* --- Résumé ----------------------------------------------------- */
echo "\n=====================================================\n";
echo "Résultats : $pass réussis, $fail échoués.\n";
echo "=====================================================\n";

$json = [
    'date' => date('c'),
    'pass' => $pass,
    'fail' => $fail,
    'results' => $results,
];
@mkdir(__DIR__ . '/resultats', 0775, true);
file_put_contents(__DIR__ . '/resultats/dernier_test_http.json', json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

exit($fail === 0 ? 0 : 1);
