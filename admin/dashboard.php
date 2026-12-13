<?php
/**
 * BENITO SPORT - Tableau de bord administrateur
 */

declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_admin();

$page_title = 'Tableau de bord';
$admin_active = 'dashboard';

$stats = [
    'produits'   => 0,
    'actifs'     => 0,
    'utilisateurs' => 0,
    'commandes'  => 0,
    'chiffre'    => 0.0,
    'attente'    => 0,
];
$dernieres = [];
$stockFaible = [];

try {
    $pdo = db();
    $stats['produits']     = (int) $pdo->query('SELECT COUNT(*) FROM produits')->fetchColumn();
    $stats['actifs']       = (int) $pdo->query("SELECT COUNT(*) FROM produits WHERE statut = 'actif'")->fetchColumn();
    $stats['utilisateurs'] = (int) $pdo->query('SELECT COUNT(*) FROM utilisateurs')->fetchColumn();
    $stats['commandes']    = (int) $pdo->query('SELECT COUNT(*) FROM commandes')->fetchColumn();
    $stats['attente']      = (int) $pdo->query("SELECT COUNT(*) FROM commandes WHERE statut = 'en_attente'")->fetchColumn();
    $stats['chiffre']      = (float) $pdo->query("SELECT COALESCE(SUM(total), 0) FROM commandes WHERE statut <> 'annulee'")->fetchColumn();

    $dernieres = $pdo->query(
        'SELECT id, numero_commande, nom_complet, email, total, statut, created_at
         FROM commandes ORDER BY created_at DESC LIMIT 6'
    )->fetchAll();

    $stockFaible = $pdo->query(
        "SELECT id, nom, stock FROM produits WHERE stock <= 5 AND statut = 'actif' ORDER BY stock ASC LIMIT 6"
    )->fetchAll();
} catch (Throwable $e) {
    error_log('dashboard : ' . $e->getMessage());
    flash('danger', 'Certaines statistiques n\'ont pas pu être chargées.');
}

require __DIR__ . '/includes/admin_header.php';
?>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="stat-card h-100">
      <div class="d-flex justify-content-between align-items-start">
        <div><div class="stat-value"><?= $stats['produits'] ?></div><div class="stat-label">Produits (<?= $stats['actifs'] ?> actifs)</div></div>
        <div class="stat-icon"><i class="bi bi-box-seam"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card h-100">
      <div class="d-flex justify-content-between align-items-start">
        <div><div class="stat-value"><?= $stats['utilisateurs'] ?></div><div class="stat-label">Utilisateurs</div></div>
        <div class="stat-icon"><i class="bi bi-people"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card h-100">
      <div class="d-flex justify-content-between align-items-start">
        <div><div class="stat-value"><?= $stats['commandes'] ?></div><div class="stat-label">Commandes (<?= $stats['attente'] ?> en attente)</div></div>
        <div class="stat-icon"><i class="bi bi-receipt"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card h-100">
      <div class="d-flex justify-content-between align-items-start">
        <div><div class="stat-value fs-5"><?= e(format_prix($stats['chiffre'])) ?></div><div class="stat-label">Chiffre d'affaires simulé</div></div>
        <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card-soft p-3 p-lg-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Dernières commandes</h5>
        <a href="<?= url('admin/commandes.php') ?>" class="btn btn-sm btn-outline-benito">Tout voir</a>
      </div>
      <?php if (empty($dernieres)): ?>
        <p class="text-muted mb-0">Aucune commande enregistrée.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead><tr><th>Numéro</th><th>Client</th><th class="text-end">Total</th><th>Statut</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($dernieres as $cmd): ?>
                <tr>
                  <td class="fw-semibold small"><?= e($cmd['numero_commande']) ?></td>
                  <td class="small"><?= e($cmd['nom_complet']) ?><span class="d-block text-muted"><?= e(date('d/m/Y H:i', strtotime($cmd['created_at']))) ?></span></td>
                  <td class="text-end fw-semibold small"><?= e(format_prix($cmd['total'])) ?></td>
                  <td><span class="badge bg-<?= e(badge_statut_commande($cmd['statut'])) ?> badge-status"><?= e(libelle_statut_commande($cmd['statut'])) ?></span></td>
                  <td class="text-end"><a href="<?= url('admin/commande-detail.php?id=' . (int) $cmd['id']) ?>" class="btn btn-sm btn-outline-secondary">Ouvrir</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card-soft p-3 p-lg-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Stock faible</h5>
        <a href="<?= url('admin/produits.php') ?>" class="btn btn-sm btn-outline-benito">Gérer</a>
      </div>
      <?php if (empty($stockFaible)): ?>
        <p class="text-muted mb-0">Aucun produit en stock faible.</p>
      <?php else: ?>
        <ul class="list-unstyled mb-0 d-grid gap-2">
          <?php foreach ($stockFaible as $p): ?>
            <li class="d-flex justify-content-between align-items-center border-bottom pb-2">
              <a href="<?= url('admin/modifier-produit.php?id=' . (int) $p['id']) ?>" class="small fw-semibold text-dark text-truncate me-2"><?= e($p['nom']) ?></a>
              <span class="badge bg-<?= (int) $p['stock'] === 0 ? 'danger' : 'warning text-dark' ?>"><?= (int) $p['stock'] ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/admin_footer.php'; ?>
