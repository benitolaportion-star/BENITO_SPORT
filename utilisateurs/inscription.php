<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';

if (isset($_GET['retour'])) {
    $_SESSION['redirect_after_login'] = destination_retour((string) $_GET['retour']);
}

$page_title = 'Créer un compte';
$erreurs = [];
$valeurs = [
    'nom' => '', 'prenom' => '', 'email' => '', 'telephone' => '', 'adresse' => '', 'ville' => '', 'code_postal' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();

    $valeurs = [
        'nom'        => trim((string) ($_POST['nom'] ?? '')),
        'prenom'     => trim((string) ($_POST['prenom'] ?? '')),
        'email'      => trim((string) ($_POST['email'] ?? '')),
        'telephone'  => trim((string) ($_POST['telephone'] ?? '')),
        'adresse'    => trim((string) ($_POST['adresse'] ?? '')),
        'ville'      => trim((string) ($_POST['ville'] ?? '')),
        'code_postal' => trim((string) ($_POST['code_postal'] ?? '')),
    ];
    $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');
    $confirmation = (string) ($_POST['confirmation'] ?? '');

    if (!texte_valide($valeurs['nom'], 2, 80)) $erreurs[] = 'Le nom doit contenir entre 2 et 80 caractères.';
    if (!texte_valide($valeurs['prenom'], 2, 80)) $erreurs[] = 'Le prénom doit contenir entre 2 et 80 caractères.';
    if (!valider_email($valeurs['email'])) $erreurs[] = 'Adresse e-mail invalide.';
    if ($valeurs['telephone'] !== '' && !texte_valide($valeurs['telephone'], 6, 30)) $erreurs[] = 'Numéro de téléphone invalide.';
    if (mb_strlen($motDePasse) < 8 || mb_strlen($motDePasse) > 128) $erreurs[] = 'Le mot de passe doit contenir entre 8 et 128 caractères.';
    if ($motDePasse !== $confirmation) $erreurs[] = 'Les deux mots de passe ne correspondent pas.';
    if (!preg_match('/[A-Za-z]/', $motDePasse) || !preg_match('/[0-9]/', $motDePasse)) {
        $erreurs[] = 'Le mot de passe doit contenir au moins une lettre et un chiffre.';
    }

    if (empty($erreurs)) {
        try {
            $stmt = db()->prepare('SELECT 1 FROM utilisateurs WHERE email = ? LIMIT 1');
            $stmt->execute([$valeurs['email']]);
            if ($stmt->fetchColumn()) {
                $erreurs[] = 'Cette adresse e-mail est déjà utilisée. Connectez-vous ou utilisez une autre adresse.';
            } else {
                $hash = password_hash($motDePasse, PASSWORD_BCRYPT, ['cost' => 12]);
                $stmt = db()->prepare(
                    'INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, telephone, adresse, ville, code_postal, role, statut)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $valeurs['nom'], $valeurs['prenom'], $valeurs['email'], $hash,
                    $valeurs['telephone'] !== '' ? $valeurs['telephone'] : null,
                    $valeurs['adresse'] !== '' ? $valeurs['adresse'] : null,
                    $valeurs['ville'] !== '' ? $valeurs['ville'] : null,
                    $valeurs['code_postal'] !== '' ? $valeurs['code_postal'] : null,
                    'client', 'actif',
                ]);
                flash('success', 'Votre compte a été créé. Vous pouvez vous connecter.');
                redirect('utilisateurs/connexion.php');
            }
        } catch (Throwable $e) {
            error_log('inscription : ' . $e->getMessage());
            $erreurs[] = 'Impossible de créer le compte pour le moment. Veuillez réessayer.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="row g-4 justify-content-center">
      <div class="col-lg-7">
        <div class="card-soft p-4 p-lg-5">
          <h1 class="h3 fw-bold mb-2">Créer mon compte</h1>
          <p class="text-muted mb-4">Inscrivez-vous pour suivre vos commandes et gagner du temps lors de vos achats.</p>

          <?php if (!empty($erreurs)): ?>
            <div class="alert alert-danger">
              <ul class="mb-0"><?php foreach ($erreurs as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
            </div>
          <?php endif; ?>

          <form method="post" action="<?= url('utilisateurs/inscription.php') ?>" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label" for="nom">Nom *</label>
                <input type="text" class="form-control" id="nom" name="nom" value="<?= e($valeurs['nom']) ?>" required maxlength="80">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="prenom">Prénom *</label>
                <input type="text" class="form-control" id="prenom" name="prenom" value="<?= e($valeurs['prenom']) ?>" required maxlength="80">
              </div>
              <div class="col-12">
                <label class="form-label" for="email">E-mail *</label>
                <input type="email" class="form-control" id="email" name="email" value="<?= e($valeurs['email']) ?>" required maxlength="190" autocomplete="email">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="telephone">Téléphone</label>
                <input type="tel" class="form-control" id="telephone" name="telephone" value="<?= e($valeurs['telephone']) ?>" maxlength="30">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="ville">Ville</label>
                <input type="text" class="form-control" id="ville" name="ville" value="<?= e($valeurs['ville']) ?>" maxlength="100">
              </div>
              <div class="col-12">
                <label class="form-label" for="adresse">Adresse</label>
                <input type="text" class="form-control" id="adresse" name="adresse" value="<?= e($valeurs['adresse']) ?>" maxlength="255">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="mot_de_passe">Mot de passe *</label>
                <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe" required minlength="8" maxlength="128" autocomplete="new-password">
                <div class="form-text">8 caractères minimum, avec au moins une lettre et un chiffre.</div>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="confirmation">Confirmer le mot de passe *</label>
                <input type="password" class="form-control" id="confirmation" name="confirmation" required maxlength="128" autocomplete="new-password">
              </div>
            </div>
            <div class="d-grid gap-2 mt-4">
              <button type="submit" class="btn btn-benito btn-lg"><i class="bi bi-person-plus me-2"></i>Créer mon compte</button>
              <a href="<?= url('utilisateurs/connexion.php') ?>" class="btn btn-outline-benito">J'ai déjà un compte</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
