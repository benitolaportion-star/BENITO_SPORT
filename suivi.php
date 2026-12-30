<?php
/**
 * BENITO SPORT - Suivi public d'une commande par numéro et e-mail
 */

declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

$page_title = 'Suivre ma commande';
$numero_suivi = '';
$email = '';
$erreurs = [];
$commande = null;
$historique = [];
$nbArticles = 0;
$recherche = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $recherche = true;
    $numero_suivi = strtoupper(trim((string) ($_POST['numero_suivi'] ?? '')));
    $email = trim((string) ($_POST['email'] ?? ''));

    if (!preg_match('/^BS-[A-Z0-9-]{6,40}$/', $numero_suivi)) {
        $erreurs[] = 'Le numéro de suivi est invalide.';
    }
    if (!valider_email($email)) {
        $erreurs[] = 'Veuillez saisir l\'adresse e-mail utilisée lors de la commande.';
    }

    if (empty($erreurs)) {
        try {
            $stmt = db()->prepare('SELECT id, numero_commande, numero_suivi, province, ville, sous_total, frais_livraison, frais_livraison_statut, total, statut, methode_paiement, paiement_statut, created_at FROM commandes WHERE numero_suivi = ? AND LOWER(email) = LOWER(?) LIMIT 1');
            $stmt->execute([$numero_suivi, $email]);
            $commande = $stmt->fetch() ?: null;
            if ($commande) {
                $stmt = db()->prepare('SELECT nouveau_statut, commentaire, created_at FROM commande_statuts_historique WHERE commande_id = ? ORDER BY created_at ASC, id ASC');
                $stmt->execute([(int) $commande['id']]);
                $historique = $stmt->fetchAll();
                $stmt = db()->prepare('SELECT COALESCE(SUM(quantite), 0) FROM details_commande WHERE commande_id = ?');
                $stmt->execute([(int) $commande['id']]);
                $nbArticles = (int) $stmt->fetchColumn();
            }
        } catch (Throwable $e) {
            error_log('suivi commande : ' . $e->getMessage());
            $erreurs[] = 'Le suivi est momentanément indisponible. Veuillez réessayer.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-head py-4">
  <div class="container">
    <nav class="breadcrumb-benito" aria-label="Fil d'Ariane">
      <a href="<?= url('index.php') ?>">Accueil</a><span class="sep">/</span><span>Suivre ma commande</span>
    </nav>
    <h1 class="mb-0">Suivre ma commande</h1>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row g-4 justify-content-center">
      <div class="col-lg-7">
        <div class="card-soft p-4 mb-4">
          <h5 class="fw-bold mb-2"><i class="bi bi-geo-alt me-2 text-benito"></i>Où en est ma livraison ?</h5>
          <p class="text-muted small">Saisissez le numéro de suivi communiqué après validation et l'e-mail utilisé lors de la commande. Par confidentialité, aucune adresse ni coordonnée n'est affichée.</p>
          <?php if (!empty($erreurs)): ?>
            <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($erreurs as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
          <?php endif; ?>
          <form method="post" action="<?= url('suivi.php') ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label" for="numero_suivi">Numéro de suivi *</label>
                <input type="text" class="form-control text-uppercase" id="numero_suivi" name="numero_suivi" value="<?= e($numero_suivi) ?>" required maxlength="40" placeholder="Ex. BS-TRK-000001">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="email">E-mail de commande *</label>
                <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" required maxlength="190" placeholder="vous@exemple.cd">
              </div>
            </div>
            <button type="submit" class="btn btn-benito mt-3"><i class="bi bi-search me-2"></i>Consulter le suivi</button>
          </form>
        </div>

        <?php if ($recherche && !$commande && empty($erreurs)): ?>
          <div class="empty-state card-soft">
            <i class="bi bi-question-circle d-block mb-3"></i>
            <h4 class="fw-bold">Aucune commande trouvée</h4>
            <p>Vérifiez le numéro de suivi et l'adresse e-mail saisis.</p>
          </div>
        <?php elseif ($commande): ?>
          <div class="card-soft p-4">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
              <div>
                <h5 class="fw-bold mb-1"><?= e($commande['numero_suivi']) ?></h5>
                <span class="text-muted small">Commande <?= e($commande['numero_commande']) ?> · <?= e(date('d/m/Y H:i', strtotime($commande['created_at']))) ?></span>
              </div>
              <span class="badge bg-<?= e(badge_statut_commande($commande['statut'])) ?> badge-status fs-6"><?= e(libelle_statut_commande($commande['statut'])) ?></span>
            </div>

            <div class="row g-3 small mb-4">
              <div class="col-sm-6"><strong>Destination :</strong> <?= e($commande['province'] ?: 'Province à préciser') ?> — <?= e($commande['ville']) ?></div>
              <div class="col-sm-6"><strong>Articles :</strong> <?= $nbArticles ?></div>
              <div class="col-sm-6"><strong>Sous-total :</strong> <?= e(format_prix($commande['sous_total'])) ?></div>
              <div class="col-sm-6"><strong>Livraison :</strong> <?= ($commande['frais_livraison_statut'] ?? '') === 'a_confirmer' && (float) $commande['frais_livraison'] <= 0 ? '<span class="text-warning">À confirmer</span>' : e(format_prix($commande['frais_livraison'])) ?></div>
              <div class="col-sm-6"><strong>Total :</strong> <?= e(format_prix($commande['total'])) ?></div>
              <div class="col-sm-6"><strong>Paiement :</strong> <?= e(statut_paiement_libelle((string) ($commande['paiement_statut'] ?? 'simule'))) ?></div>
            </div>

            <h6 class="fw-bold mb-3">Étapes de livraison</h6>
            <?php if (empty($historique)): ?>
              <p class="text-muted small mb-0">Aucune étape enregistrée pour le moment.</p>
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
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
