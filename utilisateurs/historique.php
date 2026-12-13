<?php
/**
 * BENITO SPORT - Historique des commandes du client
 * Ne montre que les commandes de l'utilisateur connecté.
 */

declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_login();

$page_title = 'Mes commandes';
$utilisateur = current_user();
$commandes = [];

try {
    $stmt = db()->prepare(
        'SELECT c.*,
                (SELECT COALESCE(SUM(quantite), 0) FROM details_commande d WHERE d.commande_id = c.id) AS nb_articles
         FROM commandes c
         WHERE c.utilisateur_id = ?
         ORDER BY c.created_at DESC'
    );
    $stmt->execute([(int) $utilisateur['id']]);
    $commandes = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('historique : ' . $e->getMessage());
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-head py-4">
  <div class="container">
    <nav class="breadcrumb-benito" aria-label="Fil d'Ariane">
      <a href="<?= url('index.php') ?>">Accueil</a><span class="sep">/</span>
      <a href="<?= url('utilisateurs/profil.php') ?>">Mon profil</a><span class="sep">/</span><span>Mes commandes</span>
    </nav>
    <h1 class="mb-0">Mes commandes</h1>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
      <p class="text-muted mb-0">Retrouvez ici l'historique de vos achats BENITO SPORT.</p>
      <a href="<?= url('produits.php') ?>" class="btn btn-benito"><i class="bi bi-bag me-2"></i>Continuer mes achats</a>
    </div>

    <?php if (empty($commandes)): ?>
      <div class="empty-state card-soft">
        <i class="bi bi-receipt d-block mb-3"></i>
        <h4 class="fw-bold">Aucune commande pour le moment</h4>
        <p>Vos commandes apparaîtront ici après votre premier achat.</p>
        <a href="<?= url('produits.php') ?>" class="btn btn-benito">Découvrir la boutique</a>
      </div>
    <?php else: ?>
      <div class="card-soft p-3 p-lg-4">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead>
              <tr>
                <th>Numéro</th><th>Date</th><th class="text-center">Articles</th><th class="text-end">Total</th><th>Statut</th><th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($commandes as $cmd): ?>
                <tr>
                  <td class="fw-bold"><?= e($cmd['numero_commande']) ?></td>
                  <td><?= e(date('d/m/Y H:i', strtotime($cmd['created_at']))) ?></td>
                  <td class="text-center"><?= (int) $cmd['nb_articles'] ?></td>
                  <td class="text-end fw-semibold"><?= e(format_prix($cmd['total'])) ?></td>
                  <td><span class="badge bg-<?= e(badge_statut_commande($cmd['statut'])) ?> badge-status"><?= e(libelle_statut_commande($cmd['statut'])) ?></span></td>
                  <td class="text-end">
                    <a href="<?= url('utilisateurs/commande-detail.php?id=' . (int) $cmd['id']) ?>" class="btn btn-sm btn-outline-benito">Détails</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
