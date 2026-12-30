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

function req_asset(string $path): array
{
    global $baseUrl;
    $ch = curl_init($baseUrl . '/' . ltrim($path, '/'));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_HEADER         => false,
    ]);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $type = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);
    return ['code' => $code, 'type' => $type, 'bytes' => strlen((string) $body)];
}

function csrf(string $html): string
{
    if (preg_match('/name="csrf_token" value="([a-f0-9]{16,})"/', $html, $m)) {
        return $m[1];
    }
    return '';
}

function nonce_commande(string $html): string
{
    if (preg_match('/name="commande_nonce" value="([a-f0-9]{16,})"/', $html, $m)) {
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
/* Connexion base de test */
$dbName = getenv('DB_NAME') ?: 'benito_sport_db';
$dsn = getenv('DB_SOCKET')
    ? 'mysql:unix_socket=' . getenv('DB_SOCKET') . ';dbname=' . $dbName . ';charset=utf8mb4'
    : 'mysql:host=127.0.0.1;port=3306;dbname=' . $dbName . ';charset=utf8mb4';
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
/* 0. Serveur disponible */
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
/* 1. Inscription */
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
/* 2. Panier */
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
check('Le panier reste cohérent après refus', str_contains($panier2['body'], 'bouton de suppression'));

$stock13 = (int) $pdo->query('SELECT stock FROM produits WHERE id = 13')->fetchColumn();
$surStock = req('POST', 'panier.php', $jarUser, [
    'csrf_token' => $tok2, 'action' => 'ajouter', 'produit_id' => 13, 'quantite' => $stock13 + 50, 'taille' => '', 'couleur' => '',
]);
$panierSurStock = req('GET', 'panier.php', $jarUser);
check('Ajout supérieur au stock refusé', str_contains($panierSurStock['body'], 'Il ne reste que'));
check('Produit sur-stocké absent du panier', !str_contains($panierSurStock['body'], 'detail-produit.php?slug=tapis-de-course'));
/* 2bis. Panier visiteur et connexion requise */
echo "\n-- Panier sans compte & retour après connexion --\n";
$jarGuest = jar('guest');
$panierGuest0 = req('GET', 'panier.php', $jarGuest);
check('Panier consultable sans compte', $panierGuest0['code'] === 200 && str_contains($panierGuest0['body'], 'Votre panier est vide'));
$tokGuest = csrf(req('GET', 'produits.php', $jarGuest)['body']);
$ajoutGuest = req('POST', 'panier.php', $jarGuest, [
    'csrf_token' => $tokGuest, 'action' => 'ajouter', 'produit_id' => 19, 'quantite' => 1, 'taille' => '42', 'couleur' => 'Blanc',
]);
check('Ajout au panier sans compte', $ajoutGuest['code'] === 302);
$panierGuest = req('GET', 'panier.php', $jarGuest);
check('Article visible dans le panier visiteur', str_contains($panierGuest['body'], 'Chaussettes de sport'));
preg_match('/name="ligne_id" value="(\d+)"/', $panierGuest['body'], $mLigne);
$ligneGuest = (int) ($mLigne[1] ?? 0);
check('Identifiant de ligne panier présent', $ligneGuest > 0);
$tokGuestMod = csrf($panierGuest['body']);
$modifGuest = req('POST', 'panier.php', $jarGuest, [
    'csrf_token' => $tokGuestMod, 'action' => 'modifier', 'ligne_id' => $ligneGuest, 'quantite' => 2,
]);
check('Modification de quantité sans compte', $modifGuest['code'] === 302);
$panierGuestMod = req('GET', 'panier.php', $jarGuest);
check('Quantité mise à jour pour le visiteur', str_contains($panierGuestMod['body'], 'value="2"'));

$cmdGuest = req('GET', 'commande.php', $jarGuest);
check('Accès direct à commande.php sans compte affiche l’écran dédié', $cmdGuest['code'] === 200 && str_contains($cmdGuest['body'], 'Un compte est nécessaire'));
check('Écran propose connexion et inscription', str_contains($cmdGuest['body'], 'Se connecter') && str_contains($cmdGuest['body'], 'Créer un compte'));
check('Panier conservé sur l’écran connexion requise', str_contains($cmdGuest['body'], 'Chaussettes de sport'));
$nbCmdAvantGuest = (int) $pdo->query('SELECT COUNT(*) FROM commandes')->fetchColumn();
$postGuest = req('POST', 'commande.php', $jarGuest, [
    'csrf_token' => csrf($cmdGuest['body']), 'commande_nonce' => nonce_commande($cmdGuest['body']),
    'nom_complet' => 'Visiteur Test', 'email' => 'visiteur@example.cd', 'telephone' => '+243810000999',
    'province' => 'Kinshasa', 'ville' => 'Kinshasa', 'adresse' => '10 avenue de test',
    'methode_paiement' => 'paiement_livraison_simule',
]);
check('POST direct à commande.php sans compte refusé (403)', $postGuest['code'] === 403);
check('Aucune commande créée sans connexion', (int) $pdo->query('SELECT COUNT(*) FROM commandes')->fetchColumn() === $nbCmdAvantGuest);

$confGuest = req('GET', 'confirmation.php?numero=BS-TEST-INVALIDE', $jarGuest);
check('Accès direct à confirmation.php sans compte redirigé vers connexion', $confGuest['code'] === 302 && str_contains($confGuest['location'], 'connexion.php'));

$pageCoGuest = req('GET', 'utilisateurs/connexion.php?retour=commande', $jarGuest);
$coGuest = req('POST', 'utilisateurs/connexion.php', $jarGuest, [
    'csrf_token' => csrf($pageCoGuest['body']), 'email' => $emailTest, 'mot_de_passe' => 'Test1234!',
]);
check('Connexion ramène vers la validation de commande', $coGuest['code'] === 302 && str_contains($coGuest['location'], 'commande.php'), $coGuest['location']);
$cmdApresCo = req('GET', $coGuest['location'], $jarGuest);
check('Panier intégralement conservé après connexion', $cmdApresCo['code'] === 200 && str_contains($cmdApresCo['body'], 'Chaussettes de sport'));
/* 3. Commande */
echo "\n-- Commande & stock --\n";
$pageCmd = req('GET', 'commande.php', $jarUser);
check('Page commande accessible avec panier', $pageCmd['code'] === 200 && str_contains($pageCmd['body'], 'Livraison'));
$tokCmd = csrf($pageCmd['body']);
$nonceCmd = nonce_commande($pageCmd['body']);
check('Jeton anti-double-commande présent', $nonceCmd !== '');

$commande = req('POST', 'commande.php', $jarUser, [
    'csrf_token' => $tokCmd, 'commande_nonce' => $nonceCmd,
    'nom_complet' => 'Alice Testeur', 'email' => $emailTest, 'telephone' => '+243810000999',
    'province' => 'Kinshasa', 'ville' => 'Kinshasa', 'commune_quartier' => 'Gombe',
    'adresse' => '10 avenue de test', 'reference_adresse' => 'Près du stade',
    'notes' => 'Test automatisé', 'methode_paiement' => 'paiement_livraison_simule',
]);
check('Commande enregistrée (redirection confirmation)', $commande['code'] === 302 && str_contains($commande['location'], 'confirmation.php'), $commande['body']);

$conf = req('GET', $commande['location'], $jarUser);
check('Page confirmation accessible au client', $conf['code'] === 200 && str_contains($conf['body'], 'commande est enregistrée'));

$doubleClic = req('POST', 'commande.php', $jarUser, [
    'csrf_token' => $tokCmd, 'commande_nonce' => $nonceCmd,
    'nom_complet' => 'Alice Testeur', 'email' => $emailTest, 'telephone' => '+243810000999',
    'province' => 'Kinshasa', 'ville' => 'Kinshasa', 'adresse' => '10 avenue de test',
    'methode_paiement' => 'paiement_livraison_simule',
]);
check('Double clic redirige vers la confirmation sans recréer de commande', $doubleClic['code'] === 302 && str_contains($doubleClic['location'], 'confirmation.php'), $doubleClic['location']);

$stmt = $pdo->prepare('SELECT * FROM commandes WHERE email = ? ORDER BY id DESC LIMIT 1');
$stmt->execute([$emailTest]);
$cmdRow = $stmt->fetch();
check('Commande en base', (bool) $cmdRow);
check('Numéro de commande généré', $cmdRow && preg_match('/^BS-\d{8}-[A-F0-9]{6}$/', $cmdRow['numero_commande']) === 1);
check('Numéro de suivi généré', $cmdRow && preg_match('/^BS-TRK-\d{8}-[A-F0-9]{6}$/', (string) $cmdRow['numero_suivi']) === 1);
check('Province RDC enregistrée', $cmdRow && $cmdRow['province'] === 'Kinshasa');
check('Adresse précise + repère enregistrés', $cmdRow && $cmdRow['adresse'] === '10 avenue de test' && $cmdRow['reference_adresse'] === 'Près du stade');
check('Frais à confirmer (aucun tarif inventé)', $cmdRow && $cmdRow['frais_livraison_statut'] === 'a_confirmer' && (float) $cmdRow['frais_livraison'] === 0.0);
check('Transaction : total cohérent', $cmdRow && abs((float) $cmdRow['total'] - ((float) $cmdRow['sous_total'] + (float) $cmdRow['frais_livraison'])) < 0.01);

$stmt = $pdo->prepare('SELECT COUNT(*) FROM paiements WHERE commande_id = ? AND statut = ?');
$stmt->execute([(int) $cmdRow['id'], 'simule']);
check('Paiement simulé tracé', (int) $stmt->fetchColumn() === 1);

$stmt = $pdo->prepare('SELECT COUNT(*) FROM commande_statuts_historique WHERE commande_id = ?');
$stmt->execute([(int) $cmdRow['id']]);
check('Historique initial de suivi créé', (int) $stmt->fetchColumn() >= 1);

$suivi = req('POST', 'suivi.php', jar('suivi'), [
    'csrf_token' => csrf(req('GET', 'suivi.php', jar('suivi'))['body']),
    'numero_suivi' => $cmdRow['numero_suivi'], 'email' => $emailTest,
]);
check('Suivi public accessible avec numéro + e-mail', $suivi['code'] === 200 && str_contains($suivi['body'], $cmdRow['numero_suivi']));
check('Suivi public ne divulgue pas l\'adresse', !str_contains($suivi['body'], '10 avenue de test'));

$suiviRefuse = req('POST', 'suivi.php', jar('suivi2'), [
    'csrf_token' => csrf(req('GET', 'suivi.php', jar('suivi2'))['body']),
    'numero_suivi' => $cmdRow['numero_suivi'], 'email' => 'inconnu@example.cd',
]);
check('Suivi public refuse un e-mail incorrect', $suiviRefuse['code'] === 200 && str_contains($suiviRefuse['body'], 'Aucune commande trouvée'));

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

/* Anti-survente et transaction */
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
    'csrf_token' => $tokFailCmd, 'commande_nonce' => nonce_commande($pageCmd2['body']),
    'nom_complet' => 'Alice Testeur', 'email' => $emailTest, 'telephone' => '+243810000999',
    'province' => 'Kinshasa', 'ville' => 'Kinshasa', 'commune_quartier' => 'Gombe',
    'adresse' => '10 avenue de test', 'reference_adresse' => '',
    'notes' => '', 'methode_paiement' => 'paiement_livraison_simule',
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
/* 4. Contrôle de propriété */
echo "\n-- Contrôle de propriété --\n";
$autreCommande = req('GET', 'utilisateurs/commande-detail.php?id=1', $jarUser);
check("Accès à la commande d'un autre client refusé", str_contains($autreCommande['body'], 'Commande introuvable'));
/* 5. CSRF */
echo "\n-- Protection CSRF --\n";
$jarCsrf = jar('csrf');
$tokCsrf = csrf(req('GET', 'utilisateurs/connexion.php', $jarCsrf)['body']);
$sansToken = req('POST', 'panier.php', $jarCsrf, ['action' => 'ajouter', 'produit_id' => 19, 'quantite' => 1]);
check('POST panier sans jeton CSRF refusé (403)', $sansToken['code'] === 403 && str_contains($sansToken['body'], 'Requête refusée'));
/* 6. Administration */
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

// Gestion des zones de livraison (aucun tarif inventé par défaut)
$pageZones = req('GET', 'admin/livraison-zones.php', $jarAdmin);
check('Admin zones de livraison accessible', $pageZones['code'] === 200 && str_contains($pageZones['body'], '26 provinces'));
$tokZones = csrf($pageZones['body']);
$villeZone = 'ZoneTest' . time();
$ajoutZone = req('POST', 'admin/livraison-zones.php', $jarAdmin, [
    'csrf_token' => $tokZones, 'action' => 'ajouter', 'province' => 'Kwango',
    'ville' => $villeZone, 'commune' => '', 'frais' => '7500',
    'delai_min_jours' => '2', 'delai_max_jours' => '5', 'statut' => 'actif',
    'notes' => 'Zone de test automatisé',
]);
check('Création d\'une zone tarifée (redirection)', $ajoutZone['code'] === 302, $ajoutZone['body']);
$stmt = $pdo->prepare('SELECT id, frais FROM zones_livraison WHERE province = ? AND ville = ?');
$stmt->execute(['Kwango', $villeZone]);
$zoneTest = $stmt->fetch();
check('Zone enregistrée en base', $zoneTest && (float) $zoneTest['frais'] === 7500.0);
$desactivation = req('POST', 'admin/livraison-zones.php', $jarAdmin, [
    'csrf_token' => $tokZones, 'action' => 'statut', 'id' => (int) $zoneTest['id'], 'statut' => 'inactif',
]);
check('Désactivation d\'une zone (sans suppression)', $desactivation['code'] === 302);
$stmt = $pdo->prepare('SELECT statut FROM zones_livraison WHERE id = ?');
$stmt->execute([(int) $zoneTest['id']]);
check('Zone inactive en base', $stmt->fetchColumn() === 'inactif');

// Gestion du statut, de l'historique et confirmation des frais
$pageCmdAdmin = req('GET', 'admin/commande-detail.php?id=' . (int) $cmdRow['id'], $jarAdmin);
check('Admin propose les 10 statuts de suivi', str_contains($pageCmdAdmin['body'], 'En cours de livraison') && str_contains($pageCmdAdmin['body'], 'Échec de livraison'));
$tokStat = csrf($pageCmdAdmin['body']);
$majStatut = req('POST', 'admin/commande-detail.php?id=' . (int) $cmdRow['id'], $jarAdmin, [
    'csrf_token' => $tokStat, 'action' => 'statut', 'id' => (int) $cmdRow['id'],
    'statut' => 'en_cours_livraison', 'commentaire' => 'Colis confié au livreur',
]);
check('Mise à jour du statut de commande', $majStatut['code'] === 302);
$stmt = $pdo->prepare('SELECT statut FROM commandes WHERE id = ?');
$stmt->execute([(int) $cmdRow['id']]);
check('Statut commande = en_cours_livraison', $stmt->fetchColumn() === 'en_cours_livraison');
$stmt = $pdo->prepare('SELECT COUNT(*) FROM commande_statuts_historique WHERE commande_id = ? AND nouveau_statut = ? AND commentaire = ?');
$stmt->execute([(int) $cmdRow['id'], 'en_cours_livraison', 'Colis confié au livreur']);
check('Changement de statut tracé dans l\'historique', (int) $stmt->fetchColumn() === 1);

$confirmerFrais = req('POST', 'admin/commande-detail.php?id=' . (int) $cmdRow['id'], $jarAdmin, [
    'csrf_token' => $tokStat, 'action' => 'frais', 'id' => (int) $cmdRow['id'],
    'frais_livraison' => '5000', 'frais_livraison_statut' => 'fixe',
]);
check('Confirmation manuelle des frais (redirection)', $confirmerFrais['code'] === 302, $confirmerFrais['body']);
$stmt = $pdo->prepare('SELECT frais_livraison, frais_livraison_statut, total, sous_total FROM commandes WHERE id = ?');
$stmt->execute([(int) $cmdRow['id']]);
$cmdFrais = $stmt->fetch();
check('Frais confirmés et total recalculé', $cmdFrais && (float) $cmdFrais['frais_livraison'] === 5000.0 && $cmdFrais['frais_livraison_statut'] === 'fixe' && abs((float) $cmdFrais['total'] - ((float) $cmdFrais['sous_total'] + 5000.0)) < 0.01);
/* 6.5 Photographies produits WebP */
echo "\n-- Photographies produits --\n";
$stmt = $pdo->query('SELECT id, slug, image FROM produits ORDER BY id');
$produitsPhotos = $stmt->fetchAll();
check('26 produits récupérés pour contrôle des photos', count($produitsPhotos) === 26);
$imagesOk = 0;
foreach ($produitsPhotos as $p) {
    $attendu = 'assets/images/produits/photos/' . $p['slug'] . '.webp';
    $fichier = __DIR__ . '/../' . $attendu;
    if ($p['image'] === $attendu && is_file($fichier) && is_readable($fichier)) {
        $imagesOk++;
    }
}
check('26 produits associés à leur WebP local', $imagesOk === 26, "$imagesOk/26");

$assetsOk = 0;
foreach ($produitsPhotos as $p) {
    $r = req_asset('assets/images/produits/photos/' . $p['slug'] . '.webp');
    if ($r['code'] === 200 && str_contains($r['type'], 'image/webp') && $r['bytes'] > 1000) {
        $assetsOk++;
    }
}
check('26 WebP servis en HTTP 200 image/webp', $assetsOk === 26, "$assetsOk/26");

$homePhotos = req('GET', 'index.php', jar('photos'));
check('Accueil affiche des WebP et aucun SVG produit', str_contains($homePhotos['body'], 'assets/images/produits/photos/') && !preg_match('#assets/images/produits/[a-z0-9-]+\.svg#', $homePhotos['body']));
$catPhotos = req('GET', 'produits.php', jar('photos2'));
check('Catalogue affiche des WebP et aucun SVG produit', str_contains($catPhotos['body'], 'assets/images/produits/photos/') && !preg_match('#assets/images/produits/[a-z0-9-]+\.svg#', $catPhotos['body']));
$detPhotos = req('GET', 'detail-produit.php?slug=ballon-football-match-pro', jar('photos3'));
check('Fiche produit affiche son WebP', str_contains($detPhotos['body'], 'assets/images/produits/photos/ballon-football-match-pro.webp') && !str_contains($detPhotos['body'], 'assets/images/produits/ballon-football-match-pro.svg'));

$tokPanierPhoto = csrf(req('GET', 'utilisateurs/profil.php', $jarUser)['body']);
req('POST', 'panier.php', $jarUser, [
    'csrf_token' => $tokPanierPhoto, 'action' => 'ajouter', 'produit_id' => 9, 'quantite' => 1, 'taille' => '', 'couleur' => '',
]);
$panierPhotos = req('GET', 'panier.php', $jarUser);
check('Panier affiche le WebP du produit', str_contains($panierPhotos['body'], 'assets/images/produits/photos/ballon-football-match-pro.webp'));

$adminPhotos = req('GET', 'admin/produits.php', $jarAdmin);
check('Admin affiche des WebP et aucun SVG produit', str_contains($adminPhotos['body'], 'assets/images/produits/photos/') && !preg_match('#assets/images/produits/[a-z0-9-]+\.svg#', $adminPhotos['body']));
$adminForm = req('GET', 'admin/modifier-produit.php?id=9', $jarAdmin);
check('Formulaire admin affiche le WebP actuel', str_contains($adminForm['body'], 'assets/images/produits/photos/ballon-football-match-pro.webp'));
/* 7. Déconnexion */
echo "\n-- Déconnexion --\n";
$profil2 = req('GET', 'utilisateurs/profil.php', $jarUser);
$tokDeco = csrf($profil2['body']);
$deco = req('POST', 'utilisateurs/deconnexion.php', $jarUser, ['csrf_token' => $tokDeco]);
check('Déconnexion (redirection)', $deco['code'] === 302);
$apresDeco = req('GET', 'utilisateurs/profil.php', $jarUser);
check('Profil inaccessible après déconnexion', $apresDeco['code'] === 302);
/* Résumé */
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
