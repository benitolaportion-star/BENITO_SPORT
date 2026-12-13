<?php
/**
 * BENITO SPORT - Gestion des produits (liste)
 */

declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_admin();

$page_title = 'Produits';
$admin_active = 'produits';

$q = trim((string) ($_GET['q'] ?? ''));
$statut = (string) ($_GET['statut'] ?? '');
$categorie = (int) ($_GET['categorie'] ?? 0);

$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = '(p.nom LIKE ? OR p.marque LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if (in_array($statut, ['actif', 'inactif'], true)) {
    $where[] = 'p.statut = ?';
    $params[] = $statut;
}
if ($categorie > 0) {
    $where[] = 'p.categorie_id = ?';
    $params[] = $categorie;
}
$whereSql = implode(' AND ', $where);

$produits = [];
$categories = [];
try {
    $categories = db()->query('SELECT id, nom FROM categories ORDER BY nom')->fetchAll();
    $stmt = db()->prepare(
        "SELECT p.*, c.nom AS categorie_nom
         FROM produits p JOIN categories c ON c.id = p.categorie_id
         WHERE $whereSql ORDER BY p.created_at DESC, p.id DESC"
    );
    $stmt->execute($params);
    $produits = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('admin produits : ' . $e->getMessage());
    flash('danger', 'Impossible de charger les produits.');
}

require __DIR__ . '/includes/admin_header.php';
?>

<div class="card-soft p-3 p-lg-4 mb-4">
  <form method="get" action="<?= url('admin/produits.php') ?>" class="row g-2 align-items-end">
    <div class="col-md-4">
      <label class="form-label small" for="q">Recherche</label>
      <input type="search" id="q" name="q" class="form-control" value="<?= e($q) ?>" placeholder="Nom ou marque">
    </div>
    <div class="col-md-3">
      <label class="form-label small" for="categorie">Catégorie</label>
      <select id="categorie" name="categorie" class="form-select">
        <option value="0">Toutes</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= $categorie === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label small" for="statut">Statut</label>
      <select id="statut" name="statut" class="form-select">
        <option value="">Tous</option>
        <option value="actif" <?= $statut === 'actif' ? 'selected' : '' ?>>Actif</option>
        <option value="inactif" <?= $statut === 'inactif' ? 'selected' : '' ?>>Inactif</option>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-benito flex-grow-1"><i class="bi bi-funnel me-1"></i>Filtrer</button>
      <a href="<?= url('admin/produits.php') ?>" class="btn btn-outline-secondary">Reset</a>
    </div>
  </form>
</div>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <p class="text-muted mb-0"><?= count($produits) ?> produit<?= count($produits) > 1 ? 's' : '' ?> affiché<?= count($produits) > 1 ? 's' : '' ?>.</p>
  <a href="<?= url('admin/ajouter-produit.php') ?>" class="btn btn-benito"><i class="bi bi-plus-lg me-1"></i>Ajouter un produit</a>
</div>

<div class="card-soft p-3 p-lg-4">
  <?php if (empty($produits)): ?>
    <p class="text-muted mb-0">Aucun produit ne correspond à ces critères.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead>
          <tr><th>Produit</th><th>Catégorie</th><th class="text-end">Prix</th><th class="text-center">Stock</th><th>Statut</th><th class="text-end">Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($produits as $p): ?>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <img src="<?= e(image_produit($p['image'])) ?>" alt="" class="admin-thumb">
                  <div>
                    <span class="fw-semibold d-block"><?= e($p['nom']) ?></span>
                    <span class="small text-muted"><?= e($p['marque'] ?? '') ?> · BS-<?= str_pad((string) $p['id'], 4, '0', STR_PAD_LEFT) ?></span>
                  </div>
                </div>
              </td>
              <td class="small"><?= e($p['categorie_nom']) ?></td>
              <td class="text-end small">
                <?php if ($p['prix_promo'] !== null): ?>
                  <span class="fw-semibold"><?= e(format_prix($p['prix_promo'])) ?></span>
                  <span class="d-block text-muted text-decoration-line-through"><?= e(format_prix($p['prix'])) ?></span>
                <?php else: ?>
                  <span class="fw-semibold"><?= e(format_prix($p['prix'])) ?></span>
                <?php endif; ?>
              </td>
              <td class="text-center"><span class="badge bg-<?= (int) $p['stock'] === 0 ? 'danger' : ((int) $p['stock'] <= 5 ? 'warning text-dark' : 'success') ?>"><?= (int) $p['stock'] ?></span></td>
              <td><span class="badge bg-<?= $p['statut'] === 'actif' ? 'success' : 'secondary' ?>"><?= e($p['statut']) ?></span></td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <a href="<?= url('admin/modifier-produit.php?id=' . (int) $p['id']) ?>" class="btn btn-sm btn-outline-benito" aria-label="Modifier"><i class="bi bi-pencil"></i></a>
                  <form action="<?= url('admin/supprimer-produit.php') ?>" method="post" data-confirm="Supprimer définitivement « <?= e($p['nom']) ?> » ?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Supprimer"><i class="bi bi-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/admin_footer.php'; ?>
