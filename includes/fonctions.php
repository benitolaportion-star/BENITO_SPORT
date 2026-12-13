<?php
/**
 * BENITO SPORT - Fonctions utilitaires
 * ---------------------------------------------------------------
 * Échappement, URLs, formatage, messages flash, panier et
 * informations utilisateur.
 */

declare(strict_types=1);

/** Échappe une valeur pour un affichage HTML sûr (anti-XSS). */
function e(mixed $valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Construit une URL interne à l'application. */
function url(string $chemin = ''): string
{
    return BASE_URL . '/' . ltrim($chemin, '/');
}

/** Construit une URL d'asset. */
function asset(string $chemin): string
{
    return BASE_URL . '/assets/' . ltrim($chemin, '/');
}

/** Redirige puis arrête l'exécution. */
function redirect(string $chemin): never
{
    $destination = preg_match('#^https?://#i', $chemin) ? $chemin : url($chemin);
    header('Location: ' . $destination);
    exit;
}

/** Récupère une valeur de formulaire (POST) échappée. */
function champ(string $cle, string $defaut = ''): string
{
    $valeur = $_POST[$cle] ?? $defaut;
    return is_scalar($valeur) ? e((string) $valeur) : $defaut;
}

/** Récupère une valeur GET échappée. */
function query(string $cle, string $defaut = ''): string
{
    $valeur = $_GET[$cle] ?? $defaut;
    return is_scalar($valeur) ? e((string) $valeur) : $defaut;
}

/** Formate un montant selon la devise configurée. */
function format_prix(float|int|string $montant): string
{
    $montant = (float) $montant;
    if (DEVISE === 'USD') {
        return '$' . number_format($montant, 2, '.', ',');
    }
    return number_format($montant, 0, ',', ' ') . ' FC';
}

/** Transforme un texte en slug URL. */
function slugify(string $texte): string
{
    $texte = trim($texte);
    $remplacements = [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a', 'å' => 'a',
        'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ì' => 'i',
        'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ò' => 'o', 'õ' => 'o',
        'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u',
        'ÿ' => 'y', 'ñ' => 'n', 'œ' => 'oe', 'æ' => 'ae',
    ];
    $texte = strtr(mb_strtolower($texte, 'UTF-8'), $remplacements);
    $texte = preg_replace('/[^a-z0-9]+/', '-', $texte) ?? '';
    return trim($texte, '-');
}

// --- Messages flash ------------------------------------------------
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function recuperer_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// --- Utilisateur courant ------------------------------------------
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function current_user(): ?array
{
    static $cache = false;
    static $utilisateur = null;

    if (!is_logged_in()) {
        return null;
    }

    if ($cache === false) {
        $stmt = db()->prepare('SELECT id, nom, prenom, email, telephone, adresse, ville, code_postal, role, statut, created_at FROM utilisateurs WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $_SESSION['user_id']]);
        $utilisateur = $stmt->fetch() ?: null;
        $cache = true;

        if ($utilisateur === null || $utilisateur['statut'] !== 'actif') {
            // Compte supprimé ou désactivé : on ferme la session.
            $_SESSION = [];
            session_destroy();
            $utilisateur = null;
        }
    }

    return $utilisateur;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

// --- Panier --------------------------------------------------------
function cart_token(): string
{
    if (empty($_SESSION['cart_token'])) {
        $_SESSION['cart_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['cart_token'];
}

function cart_count(): int
{
    if (!isset($_SESSION['cart_token'])) {
        return 0;
    }
    try {
        $stmt = db()->prepare('SELECT COALESCE(SUM(quantite), 0) FROM panier WHERE cart_token = ?');
        $stmt->execute([$_SESSION['cart_token']]);
        return (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        error_log('cart_count: ' . $e->getMessage());
        return 0;
    }
}

// --- Images --------------------------------------------------------
/** Retourne une URL d'image produit sûre (placeholder si absente). */
function image_produit(?string $chemin): string
{
    $defaut = 'assets/images/produits/placeholder.svg';
    if (empty($chemin)) {
        return url($defaut);
    }
    $chemin = ltrim($chemin, '/');
    if (preg_match('#^https?://#i', $chemin)) {
        return $chemin; // images externes déjà contrôlées en amont
    }
    if (!is_file(ROOT_PATH . '/' . $chemin)) {
        return url($defaut);
    }
    return url($chemin);
}

// --- Commandes -----------------------------------------------------
function generer_numero_commande(): string
{
    return 'BS-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

/** Badge Bootstrap associé à un statut de commande. */
function badge_statut_commande(string $statut): string
{
    return match ($statut) {
        'en_attente' => 'warning text-dark',
        'confirmee'  => 'info text-dark',
        'expediee'   => 'primary',
        'livree'     => 'success',
        'annulee'    => 'danger',
        default      => 'secondary',
    };
}

function libelle_statut_commande(string $statut): string
{
    return match ($statut) {
        'en_attente' => 'En attente',
        'confirmee'  => 'Confirmée',
        'expediee'   => 'Expédiée',
        'livree'     => 'Livrée',
        'annulee'    => 'Annulée',
        default      => ucfirst($statut),
    };
}

/** Tronque un texte proprement. */
function extrait(string $texte, int $longueur = 120): string
{
    $texte = trim(strip_tags($texte));
    if (mb_strlen($texte) <= $longueur) {
        return $texte;
    }
    return rtrim(mb_substr($texte, 0, $longueur)) . '…';
}
