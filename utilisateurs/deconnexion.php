<?php
/**
 * BENITO SPORT - Déconnexion
 * Exige une méthode POST et un jeton CSRF valide.
 */

declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valide()) {
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => 'Lax',
        ]);
    }

    session_destroy();
    redirect('index.php');
}

http_response_code(405);
$page_title = 'Déconnexion';
require_once __DIR__ . '/../includes/header.php';
?>
<section class="section">
  <div class="container">
    <div class="empty-state card-soft">
      <h4 class="fw-bold">Déconnexion impossible</h4>
      <p>Utilisez le bouton « Déconnexion » du menu pour quitter votre session en toute sécurité.</p>
      <a href="<?= url('index.php') ?>" class="btn btn-benito">Retour à l'accueil</a>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
