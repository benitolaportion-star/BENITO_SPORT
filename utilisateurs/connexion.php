<?php
/**
 * BENITO SPORT - Connexion utilisateur
 * ---------------------------------------------------------------
 * Vérifie le mot de passe haché, le statut du compte et régénère
 * l'identifiant de session pour éviter la fixation de session.
 */

declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';

if (is_logged_in()) {
    redirect('index.php');
}

$page_title = 'Connexion';
$erreurs = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $email = trim((string) ($_POST['email'] ?? ''));
    $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');

    if (!valider_email($email) || $motDePasse === '') {
        $erreurs[] = 'Veuillez saisir une adresse e-mail et un mot de passe valides.';
    } else {
        // Petite limitation des tentatives, stockée en session (aucune donnée privée).
        $_SESSION['login_attempts'] = $_SESSION['login_attempts'] ?? ['count' => 0, 'time' => time()];
        if (time() - (int) $_SESSION['login_attempts']['time'] > 900) {
            $_SESSION['login_attempts'] = ['count' => 0, 'time' => time()];
        }
        if ((int) $_SESSION['login_attempts']['count'] >= 8) {
            $erreurs[] = 'Trop de tentatives échouées. Réessayez dans quelques minutes.';
        } else {
            try {
                $stmt = db()->prepare('SELECT * FROM utilisateurs WHERE email = ? LIMIT 1');
                $stmt->execute([$email]);
                $utilisateur = $stmt->fetch();

                if (!$utilisateur || !password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
                    $_SESSION['login_attempts']['count'] = (int) $_SESSION['login_attempts']['count'] + 1;
                    $_SESSION['login_attempts']['time'] = time();
                    $erreurs[] = 'Identifiants incorrects.';
                } elseif ($utilisateur['statut'] !== 'actif') {
                    $erreurs[] = 'Ce compte est désactivé. Contactez l\'administrateur.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int) $utilisateur['id'];
                    unset($_SESSION['login_attempts']);
                    flash('success', 'Bienvenue ' . $utilisateur['prenom'] . ' !');

                    $destination = trim((string) ($_SESSION['redirect_after_login'] ?? 'index.php'));
                    unset($_SESSION['redirect_after_login']);
                    $destination = $destination !== '' && str_starts_with($destination, '/') ? ltrim($destination, '/') : 'index.php';
                    redirect($destination);
                }
            } catch (Throwable $e) {
                error_log('connexion : ' . $e->getMessage());
                $erreurs[] = 'Le service est momentanément indisponible. Veuillez réessayer.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="row g-0 auth-wrap shadow rounded-4 overflow-hidden">
      <div class="col-md-5 auth-side p-4 p-lg-5 d-none d-md-flex flex-column justify-content-center">
        <span class="brand-mark mb-3">BS</span>
        <h2 class="fw-bold h3">Bon retour parmi nous</h2>
        <p class="text-white-50 small">Connectez-vous pour retrouver votre panier, vos commandes et vos informations personnelles.</p>
      </div>
      <div class="col-md-7 bg-white p-4 p-lg-5">
        <h1 class="h3 fw-bold mb-2">Connexion</h1>
        <p class="text-muted mb-4">Accédez à votre espace personnel BENITO SPORT.</p>

        <?php if (!empty($erreurs)): ?>
          <div class="alert alert-danger">
            <ul class="mb-0"><?php foreach ($erreurs as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
          </div>
        <?php endif; ?>

        <form method="post" action="<?= url('utilisateurs/connexion.php') ?>" novalidate>
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label" for="email">Adresse e-mail</label>
            <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email">
          </div>
          <div class="mb-3">
            <label class="form-label" for="mot_de_passe">Mot de passe</label>
            <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe" required autocomplete="current-password">
          </div>
          <div class="d-grid gap-2 mt-4">
            <button type="submit" class="btn btn-benito btn-lg"><i class="bi bi-box-arrow-in-right me-2"></i>Se connecter</button>
            <a href="<?= url('utilisateurs/inscription.php') ?>" class="btn btn-outline-benito">Créer un compte</a>
          </div>
        </form>

        <hr class="my-4">
        <p class="small text-muted mb-1 fw-bold">Comptes de démonstration :</p>
        <ul class="small text-muted mb-0 ps-3">
          <li><code>admin@benito-sport.cd</code> / <code>Admin123!</code> (administrateur)</li>
          <li><code>client@benito-sport.cd</code> / <code>Client123!</code> (client)</li>
        </ul>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
