<?php
declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valide(): bool
{
    $envoye = $_POST['csrf_token'] ?? '';
    return is_string($envoye) && $envoye !== ''
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $envoye);
}

/** Interrompt la requête si le jeton CSRF est absent/invalide. */
function csrf_verifier(): void
{
    if (!csrf_valide()) {
        http_response_code(403);
        die('Requête refusée : jeton de sécurité invalide ou expiré. Rechargez la page et réessayez.');
    }
}

function destination_retour(?string $candidate): string
{
    $autorisees = [
        'commande.php', 'panier.php',
        'utilisateurs/profil.php', 'utilisateurs/historique.php',
        'admin/dashboard.php', 'admin/produits.php', 'admin/commandes.php',
        'admin/categories.php', 'admin/utilisateurs.php', 'admin/livraison-zones.php',
    ];
    $candidate = trim((string) $candidate);
    if ($candidate === '') {
        return 'index.php';
    }
    $parts = parse_url($candidate);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user'])) {
        return 'index.php';
    }
    $chemin = ltrim((string) ($parts['path'] ?? ''), '/');
    $prefixe = trim(BASE_URL, '/');
    if ($prefixe !== '' && str_starts_with($chemin, $prefixe . '/')) {
        $chemin = substr($chemin, strlen($prefixe) + 1);
    }
    if ($chemin === 'commande') {
        return 'commande.php';
    }
    return in_array($chemin, $autorisees, true) ? $chemin : 'index.php';
}

function require_login(): void
{
    if (!is_logged_in() || current_user() === null) {
        flash('warning', 'Connectez-vous pour accéder à votre espace et finaliser vos achats.');
        $_SESSION['redirect_after_login'] = destination_retour($_SERVER['REQUEST_URI'] ?? '');
        redirect('utilisateurs/connexion.php');
    }
}

function require_admin(): void
{
    if (!is_logged_in() || !is_admin()) {
        http_response_code(403);
        flash('danger', 'Cette section est réservée à l’équipe d’administration.');
        redirect('utilisateurs/connexion.php');
    }
}
function valider_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function entier_valide(mixed $valeur, int $min = 0): bool
{
    if (!is_scalar($valeur)) {
        return false;
    }
    $entier = filter_var($valeur, FILTER_VALIDATE_INT);
    return $entier !== false && $entier >= $min;
}

function texte_valide(string $valeur, int $min, int $max): bool
{
    $longueur = mb_strlen(trim($valeur));
    return $longueur >= $min && $longueur <= $max;
}

function prix_valide(mixed $valeur): bool
{
    if (!is_scalar($valeur)) {
        return false;
    }
    $valeur = str_replace(',', '.', trim((string) $valeur));
    return is_numeric($valeur) && (float) $valeur >= 0 && (float) $valeur <= 99999999;
}

/** Valide et enregistre une image téléversée.
 * Retourne le chemin relatif (uploads/produits/xxx.ext) ou null si
 * aucun fichier n'a été fourni.
 *
 * @throws RuntimeException en cas de fichier invalide.
 */
function traiter_upload_image(?array $fichier): ?string
{
    if ($fichier === null || !isset($fichier['error']) || $fichier['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($fichier['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Le téléversement a échoué (code ' . (int) $fichier['error'] . ').');
    }

    $tailleMax = 3 * 1024 * 1024; // 3 Mo
    if (!is_uploaded_file($fichier['tmp_name'])) {
        throw new RuntimeException('Fichier téléversé invalide.');
    }
    if ((int) $fichier['size'] > $tailleMax) {
        throw new RuntimeException('L\'image ne doit pas dépasser 3 Mo.');
    }

    // On se base sur le type MIME RÉEL, jamais sur l'extension fournie.
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($fichier['tmp_name']) ?: '';
    $typesAutorises = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($typesAutorises[$mime])) {
        throw new RuntimeException('Format d\'image non autorisé (JPEG, PNG ou WebP uniquement).');
    }

    $infos = @getimagesize($fichier['tmp_name']);
    if ($infos === false || $infos[0] < 20 || $infos[1] < 20) {
        throw new RuntimeException('Le fichier n\'est pas une image valide.');
    }

    $extension = $typesAutorises[$mime];
    $nomGenere = 'produit_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $extension;

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0775, true) && !is_dir(UPLOAD_DIR)) {
        throw new RuntimeException('Impossible de préparer le dossier de téléversement.');
    }

    $destination = UPLOAD_DIR . '/' . $nomGenere;
    if (!move_uploaded_file($fichier['tmp_name'], $destination)) {
        throw new RuntimeException('Impossible d\'enregistrer l\'image sur le serveur.');
    }
    @chmod($destination, 0644);

    return 'uploads/produits/' . $nomGenere;
}

/** Supprime une image produit du dossier uploads (uniquement si locale). */
function supprimer_image_produit(?string $chemin): void
{
    if (!$chemin || !str_starts_with($chemin, 'uploads/produits/')) {
        return;
    }
    $absolu = ROOT_PATH . '/' . $chemin;
    if (is_file($absolu)) {
        @unlink($absolu);
    }
}
