<?php
/**
 * BENITO SPORT - Détail et suivi d'une commande (admin)
 */

declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_admin();

$page_title = 'Détail de la commande';
$admin_active = 'commandes';
$statuts = statuts_commande();
$utilisateur = current_user();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $action = (string) ($_POST['action'] ?? 'statut');
    $commentaire = trim((string) ($_POST['commentaire'] ?? ''));
    $commentaire = mb_substr($commentaire, 0, 255);

    try {
        if ($action === 'statut') {
            $nouveauStatut = (string) ($_POST['statut'] ?? '');
            $ok = changer_statut_commande(db(), $id, $nouveauStatut, $commentaire, (int) $utilisateur['id']);
            flash($ok ? 'success' : 'danger', $ok ? 'Statut et historique mis à jour.' : 'Statut ou commande invalide.');
        } elseif ($action === 'frais' && $id > 0) {
            $fraisSaisis = trim((string) ($_POST['frais_livraison'] ?? ''));
            $statutFrais = (string) ($_POST['frais_livraison_statut'] ?? '');
            if (!prix_valide($fraisSaisis) || !in_array($statutFrais, ['fixe', 'offert'], true)) {
                flash('danger', 'Montant des frais ou statut invalide.');
            } else {
                $frais = round((float) str_replace(',', '.', $fraisSaisis), 2);
                if ($statutFrais === 'offert') {
                    $frais = 0.0;
                }
                $pdo = db();
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('SELECT sous_total, statut FROM commandes WHERE id = ? FOR UPDATE');
                $stmt->execute([$id]);
                $cmd = $stmt->fetch();
                if (!$cmd) {
                    $pdo->rollBack();
                    flash('danger', 'Commande introuvable.');
                } else {
                    $total = round((float) $cmd['sous_total'] + $frais, 2);
                    $maj = $pdo->prepare('UPDATE commandes SET frais_livraison = ?, frais_livraison_statut = ?, total = ? WHERE id = ?');
                    $maj->execute([$frais, $statutFrais, $total, $id]);
                    $note = $commentaire !== '' ? $commentaire : 'Frais de livraison confirmés : ' . ($statutFrais === 'offert' ? 'offerts' : format_prix($frais));
                    enregistrer_historique_statut($pdo, $id, (string) $cmd['statut'], (string) $cmd['statut'], $note, (int) $utilisateur['id']);
                    $pdo->commit();
                    flash('success', 'Frais de livraison et total mis à jour.');
                }
            }
        } else {
            flash('danger', 'Action invalide.');
        }
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        error_log('admin commande detail : ' . $e->getMessage());
        flash('danger', 'Impossible de mettre à jour la commande.');
    }
    redirect('admin/commande-detail.php?id=' . $id);
}

$commande = null;
$details = [];
$historique = [];
$paiement = null;
try {
    $stmt = db()->prepare('SELECT c.*, u.email AS compte_email FROM commandes c LEFT JOIN utilisateurs u ON u.id = c.utilisateur_id WHERE c.id = ? LIMIT 1');
    $stmt->execute([$id]);
    $commande = $stmt->fetch() ?: null;
    if ($commande) {
        $stmt = db()->prepare('SELECT * FROM details_commande WHERE commande_id = ? ORDER BY id');
        $stmt->execute([$id]);
        $details = $stmt->fetchAll();

        $stmt = db()->prepare('SELECT * FROM commande_statuts_historique WHERE commande_id = ? ORDER BY created_at ASC, id ASC');
        $stmt->execute([$id]);
        $historique = $stmt->fetchAll();

        $stmt = db()->prepare('SELECT * FROM paiements WHERE commande_id = ? LIMIT 1');
        $stmt->execute([$id]);
        $paiement = $stmt->fetch() ?: null;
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
      <div class="card-soft p-3 p-lg-4 mb-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
          <div>
            <h5 class="fw-bold mb-1"><?= e($commande['numero_commande']) ?></h5>
            <span class="text-muted small">Passée le <?= e(date('d/m/Y à H:i', strtotime($commande['created_at']))) ?></span>
            <span class="d-block small">Suivi : <strong><?= e($commande['numero_suivi'] ?? '—') ?></strong></span>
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
        <div class="summary-row">
          <span>Livraison</span>
          <span>
            <?php if (($commande['frais_livraison_statut'] ?? '') === 'a_confirmer' && (float) $commande['frais_livraison'] <= 0): ?>
              <span class="text-warning fw-semibold">À confirmer</span>
            <?php else: ?>
              <?= e(format_prix($commande['frais_livraison'])) ?>
            <?php endif; ?>
          </span>
        </div>
        <hr>
        <div class="summary-row align-items-center"><span class="fw-bold">Total</span><span class="summary-total"><?= e(format_prix($commande['total'])) ?></span></div>
      </div>

      <div class="card-soft p-3 p-lg-4">
        <h5 class="fw-bold mb-3">Historique de suivi</h5>
        <?php if (empty($historique)): ?>
          <p class="text-muted mb-0">Aucun événement enregistré.</p>
        <?php else: ?>
          <ul class="list-unstyled mb-0 d-grid gap-3">
            <?php foreach ($historique as $h): ?>
              <li class="border-start border-3 ps-3" style="border-color: var(--brand-green)">
                <div class="fw-semibold small"><?= e(libelle_statut_commande($h['nouveau_statut'])) ?></div>
                <div class="text-muted small"><?= e(date('d/m/Y H:i', strtotime($h['created_at']))) ?></div>
                <?php if (!empty($h['commentaire'])): ?><div class="small"><?= e($h['commentaire']) ?></div><?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card-soft p-3 p-lg-4 mb-4">
        <h5 class="fw-bold mb-3">Changer le statut</h5>
        <form method="post" action="<?= url('admin/commande-detail.php?id=' . $id) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="statut">
          <input type="hidden" name="id" value="<?= $id ?>">
          <select name="statut" class="form-select mb-2">
            <?php foreach ($statuts as $s): ?>
              <option value="<?= e($s) ?>" <?= $commande['statut'] === $s ? 'selected' : '' ?>><?= e(libelle_statut_commande($s)) ?></option>
            <?php endforeach; ?>
          </select>
          <input type="text" name="commentaire" class="form-control form-control-sm mb-2" maxlength="255" placeholder="Commentaire de suivi (facultatif)">
          <button type="submit" class="btn btn-benito w-100"><i class="bi bi-check2-circle me-1"></i>Mettre à jour</button>
        </form>
      </div>

      <?php if (($commande['frais_livraison_statut'] ?? '') === 'a_confirmer'): ?>
        <div class="card-soft p-3 p-lg-4 mb-4 border-warning">
          <h5 class="fw-bold mb-3">Confirmer les frais de livraison</h5>
          <form method="post" action="<?= url('admin/commande-detail.php?id=' . $id) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="frais">
            <input type="hidden" name="id" value="<?= $id ?>">
            <label class="form-label small" for="frais_livraison">Montant (FC)</label>
            <input type="number" step="0.01" min="0" class="form-control mb-2" id="frais_livraison" name="frais_livraison" required placeholder="Ex. 5000">
            <select name="frais_livraison_statut" class="form-select mb-2">
              <option value="fixe">Frais fixés</option>
              <option value="offert">Livraison offerte</option>
            </select>
            <input type="text" name="commentaire" class="form-control form-control-sm mb-2" maxlength="255" placeholder="Précision (facultatif)">
            <button type="submit" class="btn btn-outline-benito w-100">Valider le montant</button>
          </form>
        </div>
      <?php endif; ?>

      <div class="card-soft p-3 p-lg-4">
        <h5 class="fw-bold mb-3">Livraison & paiement</h5>
        <ul class="list-unstyled small mb-0 d-grid gap-2">
          <li><strong>Destinataire :</strong> <?= e($commande['destinataire_nom'] ?: $commande['nom_complet']) ?></li>
          <li><strong>Compte :</strong> <?= $commande['utilisateur_id'] ? e($commande['compte_email']) : 'Invité' ?></li>
          <li><strong>E-mail :</strong> <?= e($commande['email']) ?></li>
          <li><strong>Téléphone :</strong> <?= e($commande['destinataire_telephone'] ?: $commande['telephone']) ?></li>
          <li><strong>Province :</strong> <?= e($commande['province'] ?: '—') ?></li>
          <li><strong>Ville / territoire :</strong> <?= e($commande['ville']) ?></li>
          <li><strong>Commune / quartier :</strong> <?= e($commande['commune_quartier'] ?: '—') ?></li>
          <li><strong>Adresse :</strong> <?= e($commande['adresse']) ?></li>
          <li><strong>Point de repère :</strong> <?= e($commande['reference_adresse'] ?: '—') ?></li>
          <li><strong>Pays :</strong> <?= e($commande['pays']) ?></li>
          <li><strong>Frais :</strong> <?= ($commande['frais_livraison_statut'] ?? '') === 'a_confirmer' ? 'À confirmer' : e(format_prix($commande['frais_livraison'])) ?></li>
          <li><strong>Paiement :</strong> <?= e(methode_paiement_libelle((string) $commande['methode_paiement'])) ?> (<?= e(statut_paiement_libelle((string) ($commande['paiement_statut'] ?? 'simule'))) ?>)</li>
          <?php if ($paiement): ?><li><strong>Réf. simulée :</strong> <?= e($paiement['reference'] ?? '—') ?></li><?php endif; ?>
        </ul>
        <?php if (!empty($commande['notes'])): ?><hr><p class="small mb-0"><strong>Notes :</strong> <?= nl2br(e($commande['notes'])) ?></p><?php endif; ?>
      </div>
    </div>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>
