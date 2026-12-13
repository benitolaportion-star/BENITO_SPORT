<?php
/**
 * BENITO SPORT - Gestion des utilisateurs (admin)
 * Un administrateur ne peut pas se retirer lui-même ses droits ni
 * désactiver son propre compte (anti-verrouillage).
 */

declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_admin();

$page_title = 'Utilisateurs';
$admin_active = 'utilisateurs';
$moi = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $id = (int) ($_POST['id'] ?? 0);
    $role = (string) ($_POST['role'] ?? '');
    $statut = (string) ($_POST['statut'] ?? '');

    if ($id <= 0 || !in_array($role, ['client', 'admin'], true) || !in_array($statut, ['actif', 'inactif'], true)) {
        flash('danger', 'Demande invalide.');
        redirect('admin/utilisateurs.php');
    }

    if ($id === (int) $moi['id'] && ($role !== 'admin' || $statut !== 'actif')) {
        flash('warning', 'Vous ne pouvez pas retirer vos propres droits d\'administrateur ni désactiver votre compte.');
        redirect('admin/utilisateurs.php');
    }

    try {
        $stmt = db()->prepare('UPDATE utilisateurs SET role = ?, statut = ? WHERE id = ?');
        $stmt->execute([$role, $statut, $id]);
        flash('success', 'Utilisateur mis à jour.');
    } catch (Throwable $e) {
        error_log('admin utilisateurs : ' . $e->getMessage());
        flash('danger', 'Impossible de mettre à jour cet utilisateur.');
    }
    redirect('admin/utilisateurs.php');
}

$q = trim((string) ($_GET['q'] ?? ''));
$params = [];
$sql = 'SELECT u.*, (SELECT COUNT(*) FROM commandes c WHERE c.utilisateur_id = u.id) AS nb_commandes FROM utilisateurs u';
if ($q !== '') {
    $sql .= ' WHERE u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?';
    $motif = '%' . $q . '%';
    $params = [$motif, $motif, $motif];
}
$sql .= ' ORDER BY u.created_at DESC';
$utilisateurs = [];
try {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $utilisateurs = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('admin utilisateurs liste : ' . $e->getMessage());
}

require __DIR__ . '/includes/admin_header.php';
?>

<div class="card-soft p-3 p-lg-4 mb-4">
  <form method="get" action="<?= url('admin/utilisateurs.php') ?>" class="row g-2 align-items-end">
    <div class="col-md-8">
      <label class="form-label small" for="q">Recherche</label>
      <input type="search" id="q" name="q" class="form-control" value="<?= e($q) ?>" placeholder="Nom, prénom ou e-mail">
    </div>
    <div class="col-md-4 d-flex gap-2">
      <button type="submit" class="btn btn-benito flex-grow-1"><i class="bi bi-search me-1"></i>Rechercher</button>
      <a href="<?= url('admin/utilisateurs.php') ?>" class="btn btn-outline-secondary">Reset</a>
    </div>
  </form>
</div>

<p class="text-muted"><?= count($utilisateurs) ?> utilisateur<?= count($utilisateurs) > 1 ? 's' : '' ?>.</p>

<div class="card-soft p-3 p-lg-4">
  <?php if (empty($utilisateurs)): ?>
    <p class="text-muted mb-0">Aucun utilisateur trouvé.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Utilisateur</th><th>Inscription</th><th class="text-center">Commandes</th><th class="text-center">Rôle</th><th class="text-center">Statut</th><th class="text-end">Enregistrer</th></tr></thead>
        <tbody>
          <?php foreach ($utilisateurs as $u): ?>
            <tr>
              <td>
                <span class="fw-semibold d-block"><?= e($u['prenom'] . ' ' . $u['nom']) ?><?= (int) $u['id'] === (int) $moi['id'] ? ' (vous)' : '' ?></span>
                <span class="small text-muted"><?= e($u['email']) ?></span>
              </td>
              <td class="small"><?= e(date('d/m/Y', strtotime($u['created_at']))) ?></td>
              <td class="text-center"><?= (int) $u['nb_commandes'] ?></td>
              <td class="text-center" colspan="2">
                <form action="<?= url('admin/utilisateurs.php') ?>" method="post" class="d-flex gap-2 justify-content-center align-items-center">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                  <select name="role" class="form-select form-select-sm" style="min-width:100px">
                    <option value="client" <?= $u['role'] === 'client' ? 'selected' : '' ?>>Client</option>
                    <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                  </select>
                  <select name="statut" class="form-select form-select-sm" style="min-width:100px">
                    <option value="actif" <?= $u['statut'] === 'actif' ? 'selected' : '' ?>>Actif</option>
                    <option value="inactif" <?= $u['statut'] === 'inactif' ? 'selected' : '' ?>>Inactif</option>
                  </select>
                  <button type="submit" class="btn btn-sm btn-outline-benito" aria-label="Enregistrer"><i class="bi bi-check2"></i></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/admin_footer.php'; ?>
