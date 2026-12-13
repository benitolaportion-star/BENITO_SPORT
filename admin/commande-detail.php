<?php
/**
 * BENITO SPORT - Détail et suivi d'une commande (admin)
 */

declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_admin();

$page_title = 'Détail de la commande';
$admin_active = 'commandes';
$statuts = ['en_attente', 'confirmee', 'expediee', 'livree', 'annulee'];
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $nouveauStatut = (string) ($_POST['statut'] ?? '');
    if ($id > 0 && in_array($nouveauStatut, $statuts, true)) {
        $stmt = db()->prepare('UPDATE commandes SET statut = ? WHERE id = ?');
        $stmt->execute([$nouveauStatut, $id]);
        flash('success', 'Statut mis à jour.');
    }
    redirect('admin/commande-detail.php?id=' . $id);
}

$commande = null;
$details = [];
try {
    $stmt = db()->prepare('SELECT c.*, u.email AS compte_email FROM commandes c LEFT JOIN utilisateurs u ON u.id = c.utilisateur_id WHERE c.id = ? LIMIT 1');
    $stmt->execute([$id]);
    $commande = $stmt->fetch() ?: null;
    if ($commande) {
        $stmt = db()->prepare('SELECT * FROM details_commande WHERE commande_id = ? ORDER BY id');
        $stmt->execute([$id]);
        $details = $stmt->fetchAll();
    }
} catch (Throwable $e) {
    error_log('admin commande detail : ' . $e->getMessage());
}

require __DIR__ . '/includes/admin_header.php';
?>
<div class="mb-3">
  <a href="<?= url('admin/commandes.php') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Retour aux commandes</a>
</div>

<?php if (!$commande): ?>
  <div class="card-soft p-4"><p class="text-muted mb-0">Commande introuvable.</p></div>
<?php else: ?>
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card-soft p-3 p-lg-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
          <div>
            <h5 class="fw-bold mb-1"><?= e($commande['numero_commande']) ?></h5>
            <span class="text-muted small">Passée le <?= e(date('d/m/Y à H:i', strtotime($commande['created_at']))) ?></span>
          </div>
          <span class="badge bg-<?= e(badge_statut_commande($commande['statut'])) ?> badge-status fs-6"><?= e(libelle_statut_commande($commande['statut'])) ?></span>
        </div>

        <div class="table-responsive">
          <table class="table align-middle">
            <thead><tr><th>Article</th><th class="text-center">Qté</th><th class="text-end">P.U.</th><th class="text-end">Sous-total</th></tr></thead>
            <tbody>
              <?php foreach ($details as $d): ?>
                <tr>
                  <td>
                    <span class="fw-semibold"><?= e($d['nom_produit']) ?></span>
                    <span class="d-block small text-muted">
                      <?php if ($d['taille']): ?>Taille <?= e($d['taille']) ?><?php endif; ?>
                      <?php if ($d['couleur']): ?> · <?= e($d['couleur']) ?><?php endif; ?>
                      <?php if ($d['produit_id']): ?> · Réf. BS-<?= str_pad((string) $d['produit_id'], 4, '0', STR_PAD_LEFT) ?><?php endif; ?>
                    </span>
                  </td>
                  <td class="text-center"><?= (int) $d['quantite'] ?></td>
                  <td class="text-end"><?= e(format_prix($d['prix_unitaire'])) ?></td>
                  <td class="text-end fw-semibold"><?= e(format_prix($d['sous_total'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="summary-row"><span>Sous-total</span><span><?= e(format_prix($commande['sous_total'])) ?></span></div>
        <div class="summary-row"><span>Livraison</span><span><?= e(format_prix($commande['frais_livraison'])) ?></span></div>
        <hr>
        <div class="summary-row align-items-center"><span class="fw-bold">Total</span><span class="summary-total"><?= e(format_prix($commande['total'])) ?></span></div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card-soft p-3 p-lg-4 mb-4">
        <h5 class="fw-bold mb-3">Changer le statut</h5>
        <form method="post" action="<?= url('admin/commande-detail.php?id=' . $id) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $id ?>">
          <select name="statut" class="form-select mb-2">
            <?php foreach ($statuts as $s): ?>
              <option value="<?= e($s) ?>" <?= $commande['statut'] === $s ? 'selected' : '' ?>><?= e(libelle_statut_commande($s)) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-benito w-100"><i class="bi bi-check2-circle me-1"></i>Mettre à jour</button>
        </form>
      </div>

      <div class="card-soft p-3 p-lg-4">
        <h5 class="fw-bold mb-3">Livraison</h5>
        <ul class="list-unstyled small mb-0 d-grid gap-2">
          <li><strong>Client :</strong> <?= e($commande['nom_complet']) ?></li>
          <li><strong>Compte :</strong> <?= $commande['utilisateur_id'] ? e($commande['compte_email']) : 'Invité' ?></li>
          <li><strong>E-mail :</strong> <?= e($commande['email']) ?></li>
          <li><strong>Téléphone :</strong> <?= e($commande['telephone']) ?></li>
          <li><strong>Adresse :</strong> <?= e($commande['adresse']) ?>, <?= e($commande['ville']) ?> <?= e($commande['code_postal'] ?? '') ?></li>
          <li><strong>Pays :</strong> <?= e($commande['pays']) ?></li>
          <li><strong>Paiement :</strong> <?= e($commande['methode_paiement']) ?></li>
        </ul>
        <?php if (!empty($commande['notes'])): ?><hr><p class="small mb-0"><strong>Notes :</strong> <?= nl2br(e($commande['notes'])) ?></p><?php endif; ?>
      </div>
    </div>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>
