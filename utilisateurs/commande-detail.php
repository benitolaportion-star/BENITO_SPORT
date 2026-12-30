<?php
/**
 * BENITO SPORT - Détail d'une commande du client
 * Contrôle de propriété : l'utilisateur ne voit que ses commandes.
 */

declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_login();

$utilisateur = current_user();
$id = (int) ($_GET['id'] ?? 0);
$commande = null;
$details = [];
$historique = [];

if ($id > 0) {
    try {
        $stmt = db()->prepare('SELECT * FROM commandes WHERE id = ? AND utilisateur_id = ? LIMIT 1');
        $stmt->execute([$id, (int) $utilisateur['id']]);
        $commande = $stmt->fetch() ?: null;

        if ($commande) {
            $stmt = db()->prepare('SELECT * FROM details_commande WHERE commande_id = ? ORDER BY id');
            $stmt->execute([$id]);
            $details = $stmt->fetchAll();

            $stmt = db()->prepare('SELECT * FROM commande_statuts_historique WHERE commande_id = ? ORDER BY created_at ASC, id ASC');
            $stmt->execute([$id]);
            $historique = $stmt->fetchAll();
        }
    } catch (Throwable $e) {
        error_log('commande detail client : ' . $e->getMessage());
    }
}

$page_title = $commande ? 'Commande ' . $commande['numero_commande'] : 'Commande introuvable';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-head py-4">
  <div class="container">
    <nav class="breadcrumb-benito" aria-label="Fil d'Ariane">
      <a href="<?= url('index.php') ?>">Accueil</a><span class="sep">/</span>
      <a href="<?= url('utilisateurs/historique.php') ?>">Mes commandes</a><span class="sep">/</span>
      <span>Détails</span>
    </nav>
    <h1 class="mb-0"><?= $commande ? 'Commande ' . e($commande['numero_commande']) : 'Commande introuvable' ?></h1>
  </div>
</section>

<section class="section">
  <div class="container">
    <?php if (!$commande): ?>
      <div class="empty-state card-soft">
        <i class="bi bi-x-circle d-block mb-3"></i>
        <h4 class="fw-bold">Commande introuvable</h4>
        <p>Cette commande n'existe pas ou ne vous appartient pas.</p>
        <a href="<?= url('utilisateurs/historique.php') ?>" class="btn btn-benito">Retour à mes commandes</a>
      </div>
    <?php else: ?>
      <div class="row g-4">
        <div class="col-lg-7">
          <div class="card-soft p-4">
            <h5 class="fw-bold mb-3">Articles</h5>
            <div class="table-responsive">
              <table class="table align-middle mb-0">
                <thead><tr><th>Article</th><th class="text-center">Qté</th><th class="text-end">Sous-total</th></tr></thead>
                <tbody>
                  <?php foreach ($details as $d): ?>
                    <tr>
                      <td>
                        <span class="fw-semibold"><?= e($d['nom_produit']) ?></span>
                        <span class="d-block small text-muted"><?= e(format_prix($d['prix_unitaire'])) ?>
                          <?php if ($d['taille']): ?> · Taille <?= e($d['taille']) ?><?php endif; ?>
                          <?php if ($d['couleur']): ?> · <?= e($d['couleur']) ?><?php endif; ?>
                        </span>
                      </td>
                      <td class="text-center"><?= (int) $d['quantite'] ?></td>
                      <td class="text-end fw-semibold"><?= e(format_prix($d['sous_total'])) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <div class="summary-row mt-3"><span>Sous-total</span><span><?= e(format_prix($commande['sous_total'])) ?></span></div>
            <div class="summary-row">
              <span>Livraison</span>
              <span><?= ($commande['frais_livraison_statut'] ?? 'fixe') === 'a_confirmer' && (float) $commande['frais_livraison'] <= 0 ? '<span class="text-warning">À confirmer</span>' : e(format_prix($commande['frais_livraison'])) ?></span>
            </div>
            <hr>
            <div class="summary-row align-items-center"><span class="fw-bold">Total</span><span class="summary-total"><?= e(format_prix($commande['total'])) ?></span></div>
          </div>

          <div class="card-soft p-4 mt-4">
            <h5 class="fw-bold mb-3">Historique de livraison</h5>
            <?php if (empty($historique)): ?>
              <p class="text-muted small mb-0">Aucune étape enregistrée.</p>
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
        <div class="col-lg-5">
          <div class="card-soft p-4">
            <h5 class="fw-bold mb-3">Suivi</h5>
            <p class="mb-2"><span class="badge bg-<?= e(badge_statut_commande($commande['statut'])) ?> badge-status"><?= e(libelle_statut_commande($commande['statut'])) ?></span></p>
            <ul class="list-unstyled small mb-0 d-grid gap-2">
              <li><strong>Numéro de suivi :</strong> <?= e($commande['numero_suivi'] ?? '—') ?></li>
              <li><strong>Date :</strong> <?= e(date('d/m/Y H:i', strtotime($commande['created_at']))) ?></li>
              <li><strong>Paiement :</strong> <?= e(methode_paiement_libelle((string) $commande['methode_paiement'])) ?> (<?= e(statut_paiement_libelle((string) ($commande['paiement_statut'] ?? 'simule'))) ?>)</li>
              <li><strong>Destinataire :</strong> <?= e($commande['destinataire_nom'] ?: $commande['nom_complet']) ?></li>
              <li><strong>Téléphone :</strong> <?= e($commande['destinataire_telephone'] ?: $commande['telephone']) ?></li>
              <li><strong>Province :</strong> <?= e($commande['province'] ?: '—') ?></li>
              <li><strong>Ville / territoire :</strong> <?= e($commande['ville']) ?></li>
              <li><strong>Commune / quartier :</strong> <?= e($commande['commune_quartier'] ?: '—') ?></li>
              <li><strong>Adresse :</strong> <?= e($commande['adresse']) ?></li>
              <li><strong>Point de repère :</strong> <?= e($commande['reference_adresse'] ?: '—') ?></li>
              <li><strong>Pays :</strong> <?= e($commande['pays']) ?></li>
            </ul>
            <?php if (!empty($commande['notes'])): ?><hr><p class="small mb-0"><strong>Notes :</strong> <?= nl2br(e($commande['notes'])) ?></p><?php endif; ?>
          </div>
          <a href="<?= url('utilisateurs/historique.php') ?>" class="btn btn-outline-benito w-100 mt-3"><i class="bi bi-arrow-left me-1"></i>Retour à mes commandes</a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
