<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

$page_title = 'Catalogue des produits';
$page_desc  = 'Parcourez tous les articles sportifs BENITO SPORT : chaussures, maillots, ballons, fitness, accessoires et basketball.';

$q        = trim((string) ($_GET['q'] ?? ''));
$catSlug  = trim((string) ($_GET['categorie'] ?? ''));
$tri      = (string) ($_GET['tri'] ?? 'populaires');
$page     = max(1, (int) ($_GET['page'] ?? 1));
$parPage  = 12;

$trisAutorises = ['populaires', 'nouveautes', 'promo', 'prix_asc', 'prix_desc', 'nom'];
if (!in_array($tri, $trisAutorises, true)) {
    $tri = 'populaires';
}

$categories = [];
$categorieActive = null;
try {
    $categories = db()->query(
        "SELECT c.*, (SELECT COUNT(*) FROM produits p WHERE p.categorie_id = c.id AND p.statut = 'actif') AS nb_produits
         FROM categories c WHERE c.statut = 'actif' ORDER BY c.nom"
    )->fetchAll();

    if ($catSlug !== '') {
        $stmt = db()->prepare("SELECT * FROM categories WHERE slug = ? AND statut = 'actif' LIMIT 1");
        $stmt->execute([$catSlug]);
        $categorieActive = $stmt->fetch() ?: null;
        if ($categorieActive === null) {
            $catSlug = '';
        }
    }
} catch (Throwable $e) {
    error_log('produits init : ' . $e->getMessage());
}

$where  = ["p.statut = 'actif'", 'c.statut = \'actif\''];
$params = [];

if ($categorieActive !== null) {
    $where[]  = 'p.categorie_id = ?';
    $params[] = (int) $categorieActive['id'];
}
if ($q !== '') {
    $where[] = '(p.nom LIKE ? OR p.description LIKE ? OR p.marque LIKE ?)';
    $motif   = '%' . $q . '%';
    $params[] = $motif;
    $params[] = $motif;
    $params[] = $motif;
}
if ($tri === 'promo') {
    $where[] = 'p.prix_promo IS NOT NULL AND p.prix_promo > 0 AND p.prix_promo < p.prix';
}

$orderBy = match ($tri) {
    'nouveautes' => 'p.created_at DESC, p.id DESC',
    'prix_asc'   => 'COALESCE(NULLIF(p.prix_promo,0), p.prix) ASC',
    'prix_desc'  => 'COALESCE(NULLIF(p.prix_promo,0), p.prix) DESC',
    'nom'        => 'p.nom ASC',
    default      => 'p.vedette DESC, p.created_at DESC',
};

$produits   = [];
$total      = 0;
$nbPages    = 1;
try {
    $whereSql = implode(' AND ', $where);

    $stmtCount = db()->prepare("SELECT COUNT(*) FROM produits p JOIN categories c ON c.id = p.categorie_id WHERE $whereSql");
    $stmtCount->execute($params);
    $total   = (int) $stmtCount->fetchColumn();
    $nbPages = max(1, (int) ceil($total / $parPage));
    $page    = min($page, $nbPages);
    $offset  = ($page - 1) * $parPage;

    $sql = "SELECT p.*, c.nom AS categorie_nom, c.slug AS categorie_slug
            FROM produits p JOIN categories c ON c.id = p.categorie_id
            WHERE $whereSql ORDER BY $orderBy LIMIT $parPage OFFSET $offset";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $produits = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('produits requete : ' . $e->getMessage());
}

// Conserve les filtres dans les liens de pagination
$paramsUrl = array_filter([
    'q'         => $q,
    'categorie' => $catSlug,
    'tri'       => $tri !== 'populaires' ? $tri : '',
], static fn ($v) => $v !== '');
$baseUrl = url('produits.php') . ($paramsUrl ? '?' . http_build_query($paramsUrl) : '');

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-head py-5">
  <div class="container">
    <nav class="breadcrumb-benito mb-2" aria-label="Fil d'Ariane">
      <a href="<?= url('index.php') ?>">Accueil</a><span class="sep">/</span>
      <a href="<?= url('produits.php') ?>">Catalogue</a>
      <?php if ($categorieActive): ?><span class="sep">/</span><span><?= e($categorieActive['nom']) ?></span><?php endif; ?>
    </nav>
    <h1 class="mb-2"><?= $categorieActive ? e($categorieActive['nom']) : 'Tous les produits' ?></h1>
    <p class="text-white-50 mb-0">
      <?php if ($q !== ''): ?>
        Résultats pour « <?= e($q) ?> » — <?= (int) $total ?> article<?= $total > 1 ? 's' : '' ?>
      <?php else: ?>
        <?= (int) $total ?> article<?= $total > 1 ? 's' : '' ?> disponible<?= $total > 1 ? 's' : '' ?>
      <?php endif; ?>
    </p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row g-4">
      <!-- Filtres -->
      <aside class="col-lg-3">
        <div class="card-soft p-3 p-lg-4 sticky-summary">
          <h6 class="fw-bold mb-3"><i class="bi bi-funnel me-2 text-benito"></i>Filtres</h6>
          <form action="<?= url('produits.php') ?>" method="get" class="mb-4">
            <label class="form-label small" for="rechercheCatalogue">Recherche</label>
            <div class="input-group mb-2">
              <input type="search" id="rechercheCatalogue" name="q" class="form-control" value="<?= e($q) ?>" placeholder="Nom, marque…">
              <button class="btn btn-benito" type="submit"><i class="bi bi-search"></i></button>
            </div>
            <?php if ($catSlug !== ''): ?><input type="hidden" name="categorie" value="<?= e($catSlug) ?>"><?php endif; ?>
            <?php if ($tri !== 'populaires'): ?><input type="hidden" name="tri" value="<?= e($tri) ?>"><?php endif; ?>
          </form>

          <div class="mb-2 text-uppercase small fw-bold text-muted">Catégories</div>
          <div class="list-group list-group-flush mb-4">
            <a href="<?= url('produits.php' . ($q !== '' ? '?q=' . urlencode($q) : '')) ?>"
               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center px-0 <?= $categorieActive === null ? 'fw-bold text-benito' : '' ?>">
              Toutes <span class="badge bg-light text-dark"><?= array_sum(array_map(static fn ($c) => (int) $c['nb_produits'], $categories)) ?></span>
            </a>
            <?php foreach ($categories as $cat): ?>
              <a href="<?= url('produits.php?categorie=' . urlencode($cat['slug']) . ($q !== '' ? '&q=' . urlencode($q) : '')) ?>"
                 class="list-group-item list-group-item-action d-flex justify-content-between align-items-center px-0 <?= $catSlug === $cat['slug'] ? 'fw-bold text-benito' : '' ?>">
                <?= e($cat['nom']) ?> <span class="badge bg-light text-dark"><?= (int) $cat['nb_produits'] ?></span>
              </a>
            <?php endforeach; ?>
          </div>

          <div class="mb-2 text-uppercase small fw-bold text-muted">Trier par</div>
          <form action="<?= url('produits.php') ?>" method="get">
            <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
            <?php if ($catSlug !== ''): ?><input type="hidden" name="categorie" value="<?= e($catSlug) ?>"><?php endif; ?>
            <select name="tri" class="form-select" onchange="this.form.submit()">
              <option value="populaires" <?= $tri === 'populaires' ? 'selected' : '' ?>>Populaires</option>
              <option value="nouveautes" <?= $tri === 'nouveautes' ? 'selected' : '' ?>>Nouveautés</option>
              <option value="promo" <?= $tri === 'promo' ? 'selected' : '' ?>>Promotions</option>
              <option value="prix_asc" <?= $tri === 'prix_asc' ? 'selected' : '' ?>>Prix croissant</option>
              <option value="prix_desc" <?= $tri === 'prix_desc' ? 'selected' : '' ?>>Prix décroissant</option>
              <option value="nom" <?= $tri === 'nom' ? 'selected' : '' ?>>Nom (A-Z)</option>
            </select>
          </form>
          <?php if ($q !== '' || $catSlug !== '' || $tri !== 'populaires'): ?>
            <a href="<?= url('produits.php') ?>" class="btn btn-outline-secondary btn-sm w-100 mt-3"><i class="bi bi-x-circle me-1"></i>Réinitialiser</a>
          <?php endif; ?>
        </div>
      </aside>

      <!-- Grille -->
      <div class="col-lg-9">
        <?php if (empty($produits)): ?>
          <div class="empty-state card-soft">
            <i class="bi bi-search d-block mb-3"></i>
            <h5 class="fw-bold">Aucun produit ne correspond à votre recherche</h5>
            <p class="mb-3">Essayez un autre mot-clé ou parcourez toutes nos catégories.</p>
            <a href="<?= url('produits.php') ?>" class="btn btn-benito">Voir tout le catalogue</a>
          </div>
        <?php else: ?>
          <div class="row g-3 g-lg-4">
            <?php foreach ($produits as $produit): ?>
              <?php require __DIR__ . '/includes/carte_produit.php'; ?>
            <?php endforeach; ?>
          </div>

          <?php if ($nbPages > 1): ?>
            <nav class="mt-4" aria-label="Pagination">
              <ul class="pagination justify-content-center">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                  <a class="page-link" href="<?= e($baseUrl . ($paramsUrl ? '&' : '?') . 'page=' . ($page - 1)) ?>">&laquo;</a>
                </li>
                <?php for ($i = 1; $i <= $nbPages; $i++): ?>
                  <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                    <a class="page-link" href="<?= e($baseUrl . ($paramsUrl ? '&' : '?') . 'page=' . $i) ?>"><?= $i ?></a>
                  </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $nbPages ? 'disabled' : '' ?>">
                  <a class="page-link" href="<?= e($baseUrl . ($paramsUrl ? '&' : '?') . 'page=' . ($page + 1)) ?>">&raquo;</a>
                </li>
              </ul>
            </nav>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
