<?php
/**
 * BENITO SPORT - Connexion PDO à MySQL
 * ---------------------------------------------------------------
 * Fournit une connexion unique (singleton) via PDO, configurée
 * pour lever des exceptions, désactiver l'émulation des requêtes
 * préparées et retourner des tableaux associatifs.
 *
 * Les identifiants peuvent être surchargés par variables
 * d'environnement (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS,
 * DB_SOCKET) sans jamais coder de secret en dur.
 */

declare(strict_types=1);

function env_valeur(string $cle, string $defaut = ''): string
{
    $valeur = getenv($cle);
    return ($valeur === false || $valeur === '') ? $defaut : $valeur;
}

define('DB_HOST', env_valeur('DB_HOST', '127.0.0.1'));
define('DB_PORT', env_valeur('DB_PORT', '3306'));
define('DB_NAME', env_valeur('DB_NAME', 'benito_sport_db'));
define('DB_USER', env_valeur('DB_USER', 'root'));
define('DB_PASS', env_valeur('DB_PASS', ''));
define('DB_SOCKET', env_valeur('DB_SOCKET', ''));

/**
 * Retourne la connexion PDO partagée.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
    ];

    try {
        if (DB_SOCKET !== '') {
            $dsn = sprintf('mysql:unix_socket=%s;dbname=%s;charset=utf8mb4', DB_SOCKET, DB_NAME);
        } else {
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        }
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        error_log('Connexion BDD impossible : ' . $e->getMessage());
        http_response_code(500);
        if (APP_DEBUG) {
            die('Erreur de connexion à la base de données : ' . htmlspecialchars($e->getMessage()));
        }
        die('Service momentanément indisponible. Veuillez réessayer plus tard.');
    }

    return $pdo;
}
