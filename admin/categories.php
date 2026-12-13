<?php
/**
 * BENITO SPORT - Gestion des catégories (admin)
 * Ajout, modification et suppression. Une catégorie contenant des
 * produits ne peut pas être supprimée (intégrité référentielle).
 */

declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_admin();

$page_title = 'Catégories';
$admin_active = 'categories';
$erreurs = [];
$editId = (int) ($_GET['edit'] ?? 0);
$editCat = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'ajouter' || $action === 'modifier') {
        $id = (int) ($_POST['id'] ?? 0);
        $nom = trim((string) ($_POST['nom'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $statut = (string) ($_POST['statut'] ?? 'actif');

        if (!texte_valide($nom, 2, 100)) $erreurs[] = 'Le nom doit contenir entre 2 et 100 caractères.';
        if ($description !== '' && mb_strlen($description) > 1000) $erreurs[] = 'La description est trop longue (1000 caractères max).';
        if (!in_array($statut, ['actif', 'inactif'], true)) $statut = 'actif';

        if (empty($erreurs)) {
            try {
                $slugBase = slugify($nom) ?: 'categorie-' . bin2hex(random_bytes(3));
                $slug = $slugBase;
                $i = 2;
                $chk = db()->prepare('SELECT 1 FROM categories WHERE slug = ? AND id <> ?');
                while (true) {
                    $chk->execute([$slug, $id]);
                    if (!$chk->fetchColumn()) break;
                    $slug = $slugBase . '-' . $i++;
                    if ($i > 500) { $slug = $slugBase . '-' . bin2hex(random_bytes(3)); break; }
                }

                if ($action === 'ajouter') {
                    $stmt = db()->prepare('INSERT INTO categories (nom, slug, description, statut) VALUES (?, ?, ?, ?)');
                    $stmt->execute([$nom, $slug, $description !== '' ? $description : null, $statut]);
                    flash('success', 'Catégorie ajoutée.');
                } else {
                    $stmt = db()->prepare('UPDATE categories SET nom = ?, slug = ?, description = ?, statut = ? WHERE id = ?');
                    $stmt->execute([$nom, $slug, $description !== '' ? $description : null, $statut, $id]);
                    flash('success', 'Catégorie mise à jour.');
                }
                redirect('admin/categories.php');
            } catch (Throwable $e) {
                error_log('categorie enregistrer : ' . $e->getMessage());
                $erreurs[] = 'Impossible d\'enregistrer la catégorie (nom déjà utilisé ?).';
            }
        }
        $editId = $id;
    }

    if ($action === 'supprimer') {
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $stmt = db()->prepare('SELECT COUNT(*) FROM produits WHERE categorie_id = ?');
            $stmt->execute([$id]);
            if ((int) $stmt->fetchColumn() > 0) {
                flash('danger', 'Impossible de supprimer : cette catégorie contient encore des produits.');
            } else {
                $stmt = db()->prepare('DELETE FROM categories WHERE id = ?');
                $stmt->execute([$id]);
                flash('success', 'Catégorie supprimée.');
            }
        } catch (Throwable $e) {
            error_log('categorie supprimer : ' . $e->getMessage());
            flash('danger', 'Impossible de supprimer cette catégorie.');
        }
        redirect('admin/categories.php');
    }
}

if ($editId > 0) {
    $stmt = db()->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editCat = $stmt->fetch() ?: null;
}

$categories = [];
try {
    $categories = db()->query(
        'SELECT c.*, (SELECT COUNT(*) FROM produits p WHERE p.categorie_id = c.id) AS nb_produits
         FROM categories c ORDER BY c.nom'
    )->fetchAll();
} catch (Throwable $e) {
    error_log('admin categories : ' . $e->getMessage());
}

require __DIR__ . '/includes/admin_header.php';
?>

<?php if (!empty($erreurs)): ?>
  <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($erreurs as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-soft p-3 p-lg-4">
      <h5 class="fw-bold mb-3"><?= $editCat ? 'Modifier la catégorie' : 'Nouvelle catégorie' ?></h5>
      <form method="post" action="<?= url('admin/categories.php') ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editCat ? 'modifier' : 'ajouter' ?>">
        <?php if ($editCat): ?><input type="hidden" name="id" value="<?= (int) $editCat['id'] ?>"><?php endif; ?>
        <div class="mb-3">
          <label class="form-label" for="nom">Nom *</label>
          <input type="text" class="form-control" id="nom" name="nom" value="<?= e($editCat['nom'] ?? '') ?>" required maxlength="100">
        </div>
        <div class="mb-3">
          <label class="form-label" for="description">Description</label>
          <textarea class="form-control" id="description" name="description" rows="3" maxlength="1000"><?= e($editCat['description'] ?? '') ?></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label" for="statut">Statut</label>
          <select class="form-select" id="statut" name="statut">
            <option value="actif" <?= ($editCat['statut'] ?? 'actif') === 'actif' ? 'selected' : '' ?>>Actif</option>
            <option value="inactif" <?= ($editCat['statut'] ?? '') === 'inactif' ? 'selected' : '' ?>>Inactif</option>
          </select>
        </div>
        <div class="d-grid gap-2">
          <button type="submit" class="btn btn-benito"><i class="bi bi-save me-2"></i><?= $editCat ? 'Mettre à jour' : 'Ajouter' ?></button>
          <?php if ($editCat): ?><a href="<?= url('admin/categories.php') ?>" class="btn btn-outline-secondary">Annuler</a><?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card-soft p-3 p-lg-4">
      <h5 class="fw-bold mb-3">Catégories existantes</h5>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead><tr><th>Catégorie</th><th class="text-center">Produits</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
            <?php foreach ($categories as $c): ?>
              <tr>
                <td>
                  <span class="fw-semibold d-block"><?= e($c['nom']) ?></span>
                  <span class="small text-muted"><?= e($c['slug']) ?></span>
                </td>
                <td class="text-center"><?= (int) $c['nb_produits'] ?></td>
                <td><span class="badge bg-<?= $c['statut'] === 'actif' ? 'success' : 'secondary' ?>"><?= e($c['statut']) ?></span></td>
                <td class="text-end">
                  <div class="d-inline-flex gap-1">
                    <a href="<?= url('admin/categories.php?edit=' . (int) $c['id']) ?>" class="btn btn-sm btn-outline-benito" aria-label="Modifier"><i class="bi bi-pencil"></i></a>
                    <form action="<?= url('admin/categories.php') ?>" method="post" data-confirm="Supprimer la catégorie « <?= e($c['nom']) ?> » ?">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="supprimer">
                      <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Supprimer"><i class="bi bi-trash"></i></button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/admin_footer.php'; ?>
