<?php
/**
 * BENITO SPORT - Gestion des commandes (admin)
 */

declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_admin();

$page_title = 'Commandes';
$admin_active = 'commandes';
$statuts = statuts_commande();
$utilisateur = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    $nouveauStatut = (string) ($_POST['statut'] ?? '');
    $commentaire = trim((string) ($_POST['commentaire'] ?? ''));

    if ($action === 'statut' && $id > 0 && in_array($nouveauStatut, $statuts, true)) {
        try {
            $ok = changer_statut_commande(db(), $id, $nouveauStatut, mb_substr($commentaire, 0, 255), (int) $utilisateur['id']);
            flash($ok ? 'success' : 'danger', $ok ? 'Statut de la commande mis à jour.' : 'Statut ou commande invalide.');
        } catch (Throwable $e) {
            error_log('commande statut : ' . $e->getMessage());
            flash('danger', 'Impossible de mettre à jour le statut.');
        }
    } else {
        flash('danger', 'Demande invalide.');
    }
    redirect('admin/commandes.php');
}

$q = trim((string) ($_GET['q'] ?? ''));
$statut = (string) ($_GET['statut'] ?? '');
$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = '(c.numero_commande LIKE ? OR c.numero_suivi LIKE ? OR c.nom_complet LIKE ? OR c.email LIKE ?)';
    $motif = '%' . $q . '%';
    array_push($params, $motif, $motif, $motif, $motif);
}
if (in_array($statut, $statuts, true)) {
    $where[] = 'c.statut = ?';
    $params[] = $statut;
}

$commandes = [];
try {
    $stmt = db()->prepare(
        'SELECT c.*, (SELECT COALESCE(SUM(quantite),0) FROM details_commande d WHERE d.commande_id = c.id) AS nb_articles
         FROM commandes c WHERE ' . implode(' AND ', $where) . ' ORDER BY c.created_at DESC'
    );
    $stmt->execute($params);
    $commandes = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('admin commandes : ' . $e->getMessage());
    flash('danger', 'Impossible de charger les commandes.');
}

require __DIR__ . '/includes/admin_header.php';
?>

<div class="card-soft p-3 p-lg-4 mb-4">
  <form method="get" action="<?= url('admin/commandes.php') ?>" class="row g-2 align-items-end">
    <div class="col-md-6">
      <label class="form-label small" for="q">Recherche</label>
      <input type="search" id="q" name="q" class="form-control" value="<?= e($q) ?>" placeholder="Numéro, suivi, nom ou e-mail">
    </div>
    <div class="col-md-3">
      <label class="form-label small" for="statut">Statut</label>
      <select id="statut" name="statut" class="form-select">
        <option value="">Tous</option>
        <?php foreach ($statuts as $s): ?>
          <option value="<?= e($s) ?>" <?= $statut === $s ? 'selected' : '' ?>><?= e(libelle_statut_commande($s)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-benito flex-grow-1"><i class="bi bi-funnel me-1"></i>Filtrer</button>
      <a href="<?= url('admin/commandes.php') ?>" class="btn btn-outline-secondary">Reset</a>
    </div>
  </form>
</div>

<p class="text-muted"><?= count($commandes) ?> commande<?= count($commandes) > 1 ? 's' : '' ?>.</p>

<div class="card-soft p-3 p-lg-4">
  <?php if (empty($commandes)): ?>
    <p class="text-muted mb-0">Aucune commande ne correspond à ces critères.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Numéro / suivi</th><th>Client / destination</th><th>Date</th><th class="text-center">Articles</th><th class="text-end">Total</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($commandes as $cmd): ?>
            <tr>
              <td class="fw-semibold small"><?= e($cmd['numero_commande']) ?><span class="d-block text-muted fw-normal"><?= e($cmd['numero_suivi'] ?? '—') ?></span></td>
              <td class="small"><?= e($cmd['destinataire_nom'] ?: $cmd['nom_complet']) ?><span class="d-block text-muted"><?= e($cmd['province'] ?: 'Province non précisée') ?> · <?= e($cmd['ville']) ?></span></td>
              <td class="small"><?= e(date('d/m/Y H:i', strtotime($cmd['created_at']))) ?></td>
              <td class="text-center"><?= (int) $cmd['nb_articles'] ?></td>
              <td class="text-end fw-semibold small"><?= e(format_prix($cmd['total'])) ?><?php if (($cmd['frais_livraison_statut'] ?? '') === 'a_confirmer'): ?><span class="d-block text-warning fw-normal">Frais à confirmer</span><?php endif; ?></td>
              <td>
                <span class="badge bg-<?= e(badge_statut_commande($cmd['statut'])) ?> mb-2"><?= e(libelle_statut_commande($cmd['statut'])) ?></span>
                <form action="<?= url('admin/commandes.php') ?>" method="post" class="d-flex gap-1 align-items-center">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="statut">
                  <input type="hidden" name="id" value="<?= (int) $cmd['id'] ?>">
                  <select name="statut" class="form-select form-select-sm" style="min-width:120px">
                    <?php foreach ($statuts as $s): ?>
                      <option value="<?= e($s) ?>" <?= $cmd['statut'] === $s ? 'selected' : '' ?>><?= e(libelle_statut_commande($s)) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="btn btn-sm btn-outline-benito" aria-label="Mettre à jour"><i class="bi bi-check2"></i></button>
                </form>
              </td>
              <td class="text-end">
                <a href="<?= url('admin/commande-detail.php?id=' . (int) $cmd['id']) ?>" class="btn btn-sm btn-outline-secondary">Ouvrir</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/admin_footer.php'; ?>
