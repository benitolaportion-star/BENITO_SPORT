<?php
/**
 * BENITO SPORT - Configuration générale
 * ---------------------------------------------------------------
 * Ce fichier centralise les constantes de l'application, la
 * configuration des sessions et les en-têtes de sécurité.
 * Aucun secret réel ne doit être versionné ici : les identifiants
 * de la base sont lus depuis l'environnement avec des valeurs par
 * défaut adaptées à une installation XAMPP locale.
 */

declare(strict_types=1);

// --- Environnement -------------------------------------------------
define('APP_NAME', 'BENITO SPORT');
define('APP_DEBUG', getenv('APP_DEBUG') === '1');
define('APP_TIMEZONE', 'Africa/Kinshasa');

// --- Chemins et URL ------------------------------------------------
define('ROOT_PATH', dirname(__DIR__));
define('BASE_URL', rtrim(getenv('BASE_URL') ?: '/benito_sport', '/'));
define('UPLOAD_DIR', ROOT_PATH . '/uploads/produits');
define('UPLOAD_URL', BASE_URL . '/uploads/produits');

// --- Devise --------------------------------------------------------
define('DEVISE', getenv('DEVISE') ?: 'FC');
define('DEVISE_SYMBOL', DEVISE === 'USD' ? '$' : 'FC');
define('FRAIS_LIVRAISON', DEVISE === 'USD' ? 5 : 5000);

// --- Erreurs -------------------------------------------------------
date_default_timezone_set(APP_TIMEZONE);
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', ROOT_PATH . '/storage_errors.log');

// --- Sessions sécurisées ------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('BENITOSPORTSESS');
    session_start();
}

// --- En-têtes de sécurité -----------------------------------------
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header(
        "Content-Security-Policy: default-src 'self'; " .
        "img-src 'self' data:; " .
        "style-src 'self' 'unsafe-inline'; " .
        "script-src 'self'; " .
        "font-src 'self' data:; " .
        "base-uri 'self'; form-action 'self'; frame-ancestors 'self'"
    );
}
