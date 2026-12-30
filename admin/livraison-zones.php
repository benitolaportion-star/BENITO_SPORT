<?php
/**
 * BENITO SPORT - Gestion des zones de livraison (admin)
 */

declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_admin();

$page_title = 'Zones de livraison';
$admin_active = 'livraison';
$provinces = provinces_rdc();
$erreurs = [];
$editId = (int) ($_GET['edit'] ?? 0);
$editZone = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'ajouter' || $action === 'modifier') {
        $id = (int) ($_POST['id'] ?? 0);
        $province = trim((string) ($_POST['province'] ?? ''));
        $ville = trim((string) ($_POST['ville'] ?? ''));
        $commune = trim((string) ($_POST['commune'] ?? ''));
        $fraisSaisis = trim((string) ($_POST['frais'] ?? ''));
        $delaiMin = trim((string) ($_POST['delai_min_jours'] ?? ''));
        $delaiMax = trim((string) ($_POST['delai_max_jours'] ?? ''));
        $confirmation = isset($_POST['confirmation_requise']) ? 1 : 0;
        $statut = (string) ($_POST['statut'] ?? 'actif');
        $notes = trim((string) ($_POST['notes'] ?? ''));

        if (!in_array($province, $provinces, true)) $erreurs[] = 'Veuillez sélectionner une province de la RDC.';
        if ($ville !== '' && !texte_valide($ville, 2, 120)) $erreurs[] = 'La ville est invalide.';
        if ($commune !== '' && !texte_valide($commune, 2, 120)) $erreurs[] = 'La commune est invalide.';
        if ($fraisSaisis !== '' && !prix_valide($fraisSaisis)) $erreurs[] = 'Le montant des frais est invalide.';
        if ($delaiMin !== '' && !entier_valide($delaiMin, 1)) $erreurs[] = 'Le délai minimum est invalide.';
        if ($delaiMax !== '' && !entier_valide($delaiMax, 1)) $erreurs[] = 'Le délai maximum est invalide.';
        if ($delaiMin !== '' && $delaiMax !== '' && (int) $delaiMax < (int) $delaiMin) $erreurs[] = 'Le délai maximum doit être supérieur ou égal au minimum.';
        if (!in_array($statut, ['actif', 'inactif'], true)) $statut = 'actif';
        if (mb_strlen($notes) > 255) $erreurs[] = 'Les notes ne doivent pas dépasser 255 caractères.';

        $frais = $fraisSaisis === '' ? null : round((float) str_replace(',', '.', $fraisSaisis), 2);
        if ($frais === null) {
            $confirmation = 1;
        }

        if (empty($erreurs)) {
            try {
                $vals = [
                    $province, $ville !== '' ? $ville : '', $commune !== '' ? $commune : '',
                    $frais, $delaiMin !== '' ? (int) $delaiMin : null, $delaiMax !== '' ? (int) $delaiMax : null,
                    $confirmation, $statut, $notes !== '' ? $notes : null,
                ];
                if ($action === 'ajouter') {
                    $stmt = db()->prepare('INSERT INTO zones_livraison (province, ville, commune, frais, delai_min_jours, delai_max_jours, confirmation_requise, statut, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $stmt->execute($vals);
                    flash('success', 'Zone de livraison ajoutée.');
                } else {
                    $vals[] = $id;
                    $stmt = db()->prepare('UPDATE zones_livraison SET province = ?, ville = ?, commune = ?, frais = ?, delai_min_jours = ?, delai_max_jours = ?, confirmation_requise = ?, statut = ?, notes = ? WHERE id = ?');
                    $stmt->execute($vals);
                    flash('success', 'Zone de livraison mise à jour.');
                }
                redirect('admin/livraison-zones.php');
            } catch (Throwable $e) {
                error_log('admin zone livraison : ' . $e->getMessage());
                $erreurs[] = 'Impossible d\'enregistrer cette zone (destination déjà configurée ?).';
            }
        }
        $editId = $id;
    }

    if ($action === 'statut') {
        $id = (int) ($_POST['id'] ?? 0);
        $nouveau = (string) ($_POST['statut'] ?? '');
        if ($id > 0 && in_array($nouveau, ['actif', 'inactif'], true)) {
            $stmt = db()->prepare('UPDATE zones_livraison SET statut = ? WHERE id = ?');
            $stmt->execute([$nouveau, $id]);
            flash('success', 'Statut de la zone mis à jour.');
        } else {
            flash('danger', 'Demande invalide.');
        }
        redirect('admin/livraison-zones.php');
    }
}

if ($editId > 0) {
    $stmt = db()->prepare('SELECT * FROM zones_livraison WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editZone = $stmt->fetch() ?: null;
}

$zones = db()->query('SELECT * FROM zones_livraison ORDER BY province, ville, commune')->fetchAll();

require __DIR__ . '/includes/admin_header.php';
?>

<?php if (!empty($erreurs)): ?>
  <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($erreurs as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="alert alert-info small">
  <i class="bi bi-info-circle me-2"></i>Les 26 provinces sont présentes par défaut sans tarif inventé : les frais sont <strong>à confirmer</strong> par BENITO SPORT. Renseignez un montant uniquement pour les destinations dont le tarif est réellement défini, et précisez ville ou commune pour affiner le calcul.
</div>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-soft p-3 p-lg-4">
      <h5 class="fw-bold mb-3"><?= $editZone ? 'Modifier la zone' : 'Nouvelle zone' ?></h5>
      <form method="post" action="<?= url('admin/livraison-zones.php') ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editZone ? 'modifier' : 'ajouter' ?>">
        <?php if ($editZone): ?><input type="hidden" name="id" value="<?= (int) $editZone['id'] ?>"><?php endif; ?>
        <div class="mb-3">
          <label class="form-label" for="province">Province *</label>
          <select class="form-select" id="province" name="province" required>
            <option value="">Sélectionner une province</option>
            <?php foreach ($provinces as $p): ?>
              <option value="<?= e($p) ?>" <?= ($editZone['province'] ?? '') === $p ? 'selected' : '' ?>><?= e($p) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label" for="ville">Ville / territoire</label>
          <input type="text" class="form-control" id="ville" name="ville" value="<?= e($editZone['ville'] ?? '') ?>" maxlength="120" placeholder="Facultatif">
        </div>
        <div class="mb-3">
          <label class="form-label" for="commune">Commune / quartier</label>
          <input type="text" class="form-control" id="commune" name="commune" value="<?= e($editZone['commune'] ?? '') ?>" maxlength="120" placeholder="Facultatif">
        </div>
        <div class="mb-3">
          <label class="form-label" for="frais">Frais de livraison (FC)</label>
          <input type="number" step="0.01" min="0" class="form-control" id="frais" name="frais" value="<?= e($editZone['frais'] ?? '') ?>" placeholder="Laisser vide = à confirmer">
        </div>
        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label" for="delai_min_jours">Délai min (jours)</label>
            <input type="number" min="1" class="form-control" id="delai_min_jours" name="delai_min_jours" value="<?= e($editZone['delai_min_jours'] ?? '') ?>">
          </div>
          <div class="col-6">
            <label class="form-label" for="delai_max_jours">Délai max (jours)</label>
            <input type="number" min="1" class="form-control" id="delai_max_jours" name="delai_max_jours" value="<?= e($editZone['delai_max_jours'] ?? '') ?>">
          </div>
        </div>
        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" id="confirmation_requise" name="confirmation_requise" value="1" <?= ($editZone['confirmation_requise'] ?? 1) ? 'checked' : '' ?>>
          <label class="form-check-label small" for="confirmation_requise">Confirmation finale par BENITO SPORT avant expédition</label>
        </div>
        <div class="mb-3">
          <label class="form-label" for="statut">Statut</label>
          <select class="form-select" id="statut" name="statut">
            <option value="actif" <?= ($editZone['statut'] ?? 'actif') === 'actif' ? 'selected' : '' ?>>Actif</option>
            <option value="inactif" <?= ($editZone['statut'] ?? '') === 'inactif' ? 'selected' : '' ?>>Inactif</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label" for="notes">Notes</label>
          <input type="text" class="form-control" id="notes" name="notes" value="<?= e($editZone['notes'] ?? '') ?>" maxlength="255">
        </div>
        <div class="d-grid gap-2">
          <button type="submit" class="btn btn-benito"><i class="bi bi-save me-2"></i><?= $editZone ? 'Mettre à jour' : 'Ajouter la zone' ?></button>
          <?php if ($editZone): ?><a href="<?= url('admin/livraison-zones.php') ?>" class="btn btn-outline-secondary">Annuler</a><?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card-soft p-3 p-lg-4">
      <h5 class="fw-bold mb-3">Zones configurées (<?= count($zones) ?>)</h5>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead><tr><th>Destination</th><th>Frais</th><th>Délai</th><th>Confirmation</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
            <?php foreach ($zones as $z): ?>
              <tr>
                <td>
                  <span class="fw-semibold d-block"><?= e($z['province']) ?></span>
                  <span class="small text-muted"><?= e(trim($z['ville'] . ($z['commune'] !== '' ? ' · ' . $z['commune'] : ''))) ?: 'Province entière' ?></span>
                </td>
                <td class="small"><?= $z['frais'] === null ? '<span class="text-warning">À confirmer</span>' : e(format_prix($z['frais'])) ?></td>
                <td class="small text-muted">
                  <?php if ($z['delai_min_jours'] !== null || $z['delai_max_jours'] !== null): ?>
                    <?= e($z['delai_min_jours'] ?? '?') ?> – <?= e($z['delai_max_jours'] ?? '?') ?> j
                  <?php else: ?>—<?php endif; ?>
                </td>
                <td class="small"><?= (int) $z['confirmation_requise'] === 1 ? 'Oui' : 'Non' ?></td>
                <td><span class="badge bg-<?= $z['statut'] === 'actif' ? 'success' : 'secondary' ?>"><?= e($z['statut']) ?></span></td>
                <td class="text-end">
                  <div class="d-inline-flex gap-1">
                    <a href="<?= url('admin/livraison-zones.php?edit=' . (int) $z['id']) ?>" class="btn btn-sm btn-outline-benito" aria-label="Modifier"><i class="bi bi-pencil"></i></a>
                    <form action="<?= url('admin/livraison-zones.php') ?>" method="post">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="statut">
                      <input type="hidden" name="id" value="<?= (int) $z['id'] ?>">
                      <input type="hidden" name="statut" value="<?= $z['statut'] === 'actif' ? 'inactif' : 'actif' ?>">
                      <button type="submit" class="btn btn-sm btn-outline-secondary" aria-label="Changer le statut"><i class="bi bi-power"></i></button>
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
