<?php
/**
 * BENITO SPORT - Profil personnel
 * L'utilisateur ne peut modifier que ses propres informations.
 */

declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_login();

$page_title = 'Mon profil';
$utilisateur = current_user();
$erreurs = [];
$succes = false;

$champs = [
    'nom' => $utilisateur['nom'], 'prenom' => $utilisateur['prenom'], 'email' => $utilisateur['email'],
    'telephone' => $utilisateur['telephone'] ?? '', 'adresse' => $utilisateur['adresse'] ?? '',
    'ville' => $utilisateur['ville'] ?? '', 'code_postal' => $utilisateur['code_postal'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $action = (string) ($_POST['action'] ?? 'informations');

    if ($action === 'informations') {
        $champs = [
            'nom' => trim((string) ($_POST['nom'] ?? '')),
            'prenom' => trim((string) ($_POST['prenom'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'telephone' => trim((string) ($_POST['telephone'] ?? '')),
            'adresse' => trim((string) ($_POST['adresse'] ?? '')),
            'ville' => trim((string) ($_POST['ville'] ?? '')),
            'code_postal' => trim((string) ($_POST['code_postal'] ?? '')),
        ];

        if (!texte_valide($champs['nom'], 2, 80)) $erreurs[] = 'Nom invalide.';
        if (!texte_valide($champs['prenom'], 2, 80)) $erreurs[] = 'Prénom invalide.';
        if (!valider_email($champs['email'])) $erreurs[] = 'E-mail invalide.';
        if ($champs['telephone'] !== '' && !texte_valide($champs['telephone'], 6, 30)) $erreurs[] = 'Téléphone invalide.';
        if ($champs['adresse'] !== '' && !texte_valide($champs['adresse'], 5, 255)) $erreurs[] = 'Adresse invalide.';
        if ($champs['ville'] !== '' && !texte_valide($champs['ville'], 2, 100)) $erreurs[] = 'Ville invalide.';

        if (empty($erreurs)) {
            try {
                $stmt = db()->prepare('SELECT id FROM utilisateurs WHERE email = ? AND id <> ? LIMIT 1');
                $stmt->execute([$champs['email'], (int) $utilisateur['id']]);
                if ($stmt->fetchColumn()) {
                    $erreurs[] = 'Cette adresse e-mail est déjà utilisée par un autre compte.';
                } else {
                    $stmt = db()->prepare(
                        'UPDATE utilisateurs SET nom = ?, prenom = ?, email = ?, telephone = ?, adresse = ?, ville = ?, code_postal = ? WHERE id = ?'
                    );
                    $stmt->execute([
                        $champs['nom'], $champs['prenom'], $champs['email'],
                        $champs['telephone'] !== '' ? $champs['telephone'] : null,
                        $champs['adresse'] !== '' ? $champs['adresse'] : null,
                        $champs['ville'] !== '' ? $champs['ville'] : null,
                        $champs['code_postal'] !== '' ? $champs['code_postal'] : null,
                        (int) $utilisateur['id'],
                    ]);
                    $succes = true;
                    flash('success', 'Vos informations ont été mises à jour.');
                    redirect('utilisateurs/profil.php');
                }
            } catch (Throwable $e) {
                error_log('profil maj : ' . $e->getMessage());
                $erreurs[] = 'Impossible d\'enregistrer les modifications.';
            }
        }
    }

    if ($action === 'mot_de_passe') {
        $ancien = (string) ($_POST['ancien_mot_de_passe'] ?? '');
        $nouveau = (string) ($_POST['nouveau_mot_de_passe'] ?? '');
        $confirmation = (string) ($_POST['confirmation_mot_de_passe'] ?? '');

        try {
            $stmt = db()->prepare('SELECT mot_de_passe FROM utilisateurs WHERE id = ? LIMIT 1');
            $stmt->execute([(int) $utilisateur['id']]);
            $hash = (string) $stmt->fetchColumn();

            if (!password_verify($ancien, $hash)) {
                $erreurs[] = 'L\'ancien mot de passe est incorrect.';
            }
            if (mb_strlen($nouveau) < 8 || mb_strlen($nouveau) > 128) {
                $erreurs[] = 'Le nouveau mot de passe doit contenir entre 8 et 128 caractères.';
            }
            if (!preg_match('/[A-Za-z]/', $nouveau) || !preg_match('/[0-9]/', $nouveau)) {
                $erreurs[] = 'Le nouveau mot de passe doit contenir une lettre et un chiffre.';
            }
            if ($nouveau !== $confirmation) {
                $erreurs[] = 'La confirmation du nouveau mot de passe ne correspond pas.';
            }

            if (empty($erreurs)) {
                $stmt = db()->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?');
                $stmt->execute([password_hash($nouveau, PASSWORD_BCRYPT, ['cost' => 12]), (int) $utilisateur['id']]);
                flash('success', 'Votre mot de passe a été modifié.');
                redirect('utilisateurs/profil.php');
            }
        } catch (Throwable $e) {
            error_log('profil mot de passe : ' . $e->getMessage());
            $erreurs[] = 'Impossible de modifier le mot de passe.';
        }
    }
}

$nbCommandes = 0;
try {
    $stmt = db()->prepare('SELECT COUNT(*) FROM commandes WHERE utilisateur_id = ?');
    $stmt->execute([(int) $utilisateur['id']]);
    $nbCommandes = (int) $stmt->fetchColumn();
} catch (Throwable $e) {
    error_log('profil commandes : ' . $e->getMessage());
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-head py-4">
  <div class="container">
    <nav class="breadcrumb-benito" aria-label="Fil d'Ariane">
      <a href="<?= url('index.php') ?>">Accueil</a><span class="sep">/</span><span>Mon profil</span>
    </nav>
    <h1 class="mb-0">Mon profil</h1>
  </div>
</section>

<section class="section">
  <div class="container">
    <?php if (!empty($erreurs)): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($erreurs as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <div class="row g-4">
      <div class="col-lg-4">
        <div class="card-soft p-4 text-center">
          <div class="feature-icon mx-auto mb-3" style="width:64px;height:64px;font-size:1.7rem;"><i class="bi bi-person-circle"></i></div>
          <h5 class="fw-bold mb-1"><?= e($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?></h5>
          <p class="text-muted small mb-3"><?= e($utilisateur['email']) ?></p>
          <span class="badge bg-success">Compte actif</span>
          <hr>
          <div class="d-grid gap-2">
            <a href="<?= url('utilisateurs/historique.php') ?>" class="btn btn-outline-benito"><i class="bi bi-receipt me-2"></i>Mes commandes (<?= $nbCommandes ?>)</a>
            <a href="<?= url('panier.php') ?>" class="btn btn-outline-benito"><i class="bi bi-bag me-2"></i>Mon panier</a>
          </div>
        </div>
      </div>

      <div class="col-lg-8">
        <div class="card-soft p-4 mb-4">
          <h5 class="fw-bold mb-3">Informations personnelles</h5>
          <form method="post" action="<?= url('utilisateurs/profil.php') ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="informations">
            <div class="row g-3">
              <div class="col-md-6"><label class="form-label" for="nom">Nom</label><input type="text" class="form-control" id="nom" name="nom" value="<?= e($champs['nom']) ?>" required maxlength="80"></div>
              <div class="col-md-6"><label class="form-label" for="prenom">Prénom</label><input type="text" class="form-control" id="prenom" name="prenom" value="<?= e($champs['prenom']) ?>" required maxlength="80"></div>
              <div class="col-12"><label class="form-label" for="email">E-mail</label><input type="email" class="form-control" id="email" name="email" value="<?= e($champs['email']) ?>" required maxlength="190"></div>
              <div class="col-md-6"><label class="form-label" for="telephone">Téléphone</label><input type="tel" class="form-control" id="telephone" name="telephone" value="<?= e($champs['telephone']) ?>" maxlength="30"></div>
              <div class="col-md-6"><label class="form-label" for="ville">Ville</label><input type="text" class="form-control" id="ville" name="ville" value="<?= e($champs['ville']) ?>" maxlength="100"></div>
              <div class="col-12"><label class="form-label" for="adresse">Adresse</label><input type="text" class="form-control" id="adresse" name="adresse" value="<?= e($champs['adresse']) ?>" maxlength="255"></div>
              <div class="col-md-6"><label class="form-label" for="code_postal">Code postal</label><input type="text" class="form-control" id="code_postal" name="code_postal" value="<?= e($champs['code_postal']) ?>" maxlength="20"></div>
            </div>
            <button type="submit" class="btn btn-benito mt-4"><i class="bi bi-save me-2"></i>Enregistrer les modifications</button>
          </form>
        </div>

        <div class="card-soft p-4">
          <h5 class="fw-bold mb-3">Modifier mon mot de passe</h5>
          <form method="post" action="<?= url('utilisateurs/profil.php') ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="mot_de_passe">
            <div class="row g-3">
              <div class="col-12"><label class="form-label" for="ancien_mot_de_passe">Mot de passe actuel</label><input type="password" class="form-control" id="ancien_mot_de_passe" name="ancien_mot_de_passe" required autocomplete="current-password"></div>
              <div class="col-md-6"><label class="form-label" for="nouveau_mot_de_passe">Nouveau mot de passe</label><input type="password" class="form-control" id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" required minlength="8" autocomplete="new-password"></div>
              <div class="col-md-6"><label class="form-label" for="confirmation_mot_de_passe">Confirmer</label><input type="password" class="form-control" id="confirmation_mot_de_passe" name="confirmation_mot_de_passe" required minlength="8" autocomplete="new-password"></div>
            </div>
            <button type="submit" class="btn btn-outline-benito mt-4"><i class="bi bi-key me-2"></i>Changer le mot de passe</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
