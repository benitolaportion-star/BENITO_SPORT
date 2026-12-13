<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$produit = null;
$similaires = [];

if ($slug !== '') {
    try {
        $stmt = db()->prepare(
            "SELECT p.*, c.nom AS categorie_nom, c.slug AS categorie_slug
             FROM produits p JOIN categories c ON c.id = p.categorie_id
             WHERE p.slug = ? AND p.statut = 'actif' AND c.statut = 'actif' LIMIT 1"
        );
        $stmt->execute([$slug]);
        $produit = $stmt->fetch() ?: null;

        if ($produit) {
            $stmt = db()->prepare(
                "SELECT p.*, c.nom AS categorie_nom, c.slug AS categorie_slug
                 FROM produits p JOIN categories c ON c.id = p.categorie_id
                 WHERE p.categorie_id = ? AND p.id <> ? AND p.statut = 'actif'
                 ORDER BY p.vedette DESC, RAND() LIMIT 4"
            );
            $stmt->execute([(int) $produit['categorie_id'], (int) $produit['id']]);
            $similaires = $stmt->fetchAll();
        }
    } catch (Throwable $e) {
        error_log('detail produit : ' . $e->getMessage());
    }
}

if (!$produit) {
    http_response_code(404);
    $page_title = 'Produit introuvable';
    require_once __DIR__ . '/includes/header.php';
    ?>
    <section class="section">
      <div class="container">
        <div class="empty-state card-soft">
          <i class="bi bi-box d-block mb-3"></i>
          <h4 class="fw-bold">Produit introuvable</h4>
          <p>Cet article n'existe pas ou n'est plus disponible.</p>
          <a href="<?= url('produits.php') ?>" class="btn btn-benito">Retour au catalogue</a>
        </div>
      </div>
    </section>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$page_title = $produit['nom'];
$page_desc  = extrait($produit['description'], 150);

$prix = (float) $produit['prix'];
$promo = ($produit['prix_promo'] !== null && (float) $produit['prix_promo'] > 0 && (float) $produit['prix_promo'] < $prix) ? (float) $produit['prix_promo'] : null;
$prixActuel = $promo ?? $prix;
$stock = (int) $produit['stock'];

// Construction des options de taille à partir de la valeur du produit
$taillesOptions = [];
$tailleBrute = trim((string) ($produit['taille'] ?? ''));
if ($tailleBrute !== '') {
    if (preg_match('/^(\d{1,3})\s*-\s*(\d{1,3})$/u', $tailleBrute, $m)) {
        $debut = (int) $m[1];
        $fin = (int) $m[2];
        if ($fin >= $debut && ($fin - $debut) <= 30) {
            for ($i = $debut; $i <= $fin; $i++) {
                $taillesOptions[] = (string) $i;
            }
        }
    } elseif (preg_match('/^S\s*-\s*XXL$/iu', $tailleBrute)) {
        $taillesOptions = ['S', 'M', 'L', 'XL', 'XXL'];
    } elseif (str_contains($tailleBrute, '/')) {
        $taillesOptions = array_values(array_filter(array_map('trim', explode('/', $tailleBrute))));
    } else {
        $taillesOptions = [$tailleBrute];
    }
}

// Couleurs : on sépare les variantes éventuelles
$couleursOptions = [];
$couleurBrute = trim((string) ($produit['couleur'] ?? ''));
if ($couleurBrute !== '') {
    $couleursOptions = array_values(array_filter(array_map('trim', preg_split('#[/,]#', $couleurBrute) ?: [])));
    if (count($couleursOptions) <= 1) {
        $couleursOptions = [$couleurBrute];
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-head py-4">
  <div class="container">
    <nav class="breadcrumb-benito" aria-label="Fil d'Ariane">
      <a href="<?= url('index.php') ?>">Accueil</a><span class="sep">/</span>
      <a href="<?= url('produits.php') ?>">Catalogue</a><span class="sep">/</span>
      <a href="<?= url('produits.php?categorie=' . urlencode($produit['categorie_slug'])) ?>"><?= e($produit['categorie_nom']) ?></a><span class="sep">/</span>
      <span><?= e($produit['nom']) ?></span>
    </nav>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-6">
        <div class="product-gallery">
          <img src="<?= e(image_produit($produit['image'])) ?>" alt="<?= e($produit['nom']) ?>" class="img-fluid">
        </div>
      </div>
      <div class="col-lg-6">
        <div class="product-cat mb-2"><?= e($produit['categorie_nom']) ?></div>
        <h1 class="fw-bold mb-2"><?= e($produit['nom']) ?></h1>
        <div class="d-flex align-items-center gap-2 mb-3">
          <span class="text-warning"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-half"></i></span>
          <span class="text-muted small">Sélection BENITO SPORT</span>
        </div>

        <div class="d-flex align-items-baseline gap-3 mb-3">
          <div class="product-detail-price"><?= e(format_prix($prixActuel)) ?></div>
          <?php if ($promo !== null): ?>
            <div class="price-old fs-5"><?= e(format_prix($prix)) ?></div>
            <span class="badge badge-promo">Économisez <?= e(format_prix($prix - $promo)) ?></span>
          <?php endif; ?>
        </div>

        <div class="mb-3">
          <?php if ($stock <= 0): ?>
            <span class="badge bg-danger fs-6"><i class="bi bi-x-circle me-1"></i>Rupture de stock</span>
          <?php elseif ($stock <= 5): ?>
            <span class="badge bg-warning text-dark fs-6"><i class="bi bi-exclamation-triangle me-1"></i>Plus que <?= $stock ?> en stock</span>
          <?php else: ?>
            <span class="badge bg-success fs-6"><i class="bi bi-check-circle me-1"></i>En stock (<?= $stock ?> disponibles)</span>
          <?php endif; ?>
        </div>

        <p class="text-muted"><?= nl2br(e($produit['description'])) ?></p>

        <ul class="list-unstyled small text-muted mb-4">
          <?php if ($produit['marque']): ?><li class="mb-1"><strong>Marque :</strong> <?= e($produit['marque']) ?></li><?php endif; ?>
          <?php if ($tailleBrute !== ''): ?><li class="mb-1"><strong>Tailles :</strong> <?= e($tailleBrute) ?></li><?php endif; ?>
          <?php if ($couleurBrute !== ''): ?><li class="mb-1"><strong>Couleurs :</strong> <?= e($couleurBrute) ?></li><?php endif; ?>
          <li><strong>Référence :</strong> BS-<?= str_pad((string) $produit['id'], 4, '0', STR_PAD_LEFT) ?></li>
        </ul>

        <?php if ($stock > 0): ?>
          <form action="<?= url('panier.php') ?>" method="post" class="card-soft p-3 p-lg-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="ajouter">
            <input type="hidden" name="produit_id" value="<?= (int) $produit['id'] ?>">

            <div class="row g-3">
              <?php if (!empty($taillesOptions)): ?>
                <div class="col-sm-6">
                  <label for="taille" class="form-label">Taille</label>
                  <select name="taille" id="taille" class="form-select" required>
                    <?php foreach ($taillesOptions as $opt): ?>
                      <option value="<?= e($opt) ?>"><?= e($opt) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              <?php else: ?>
                <input type="hidden" name="taille" value="">
              <?php endif; ?>

              <?php if (!empty($couleursOptions)): ?>
                <div class="col-sm-6">
                  <label for="couleur" class="form-label">Couleur</label>
                  <?php if (count($couleursOptions) > 1): ?>
                    <select name="couleur" id="couleur" class="form-select" required>
                      <?php foreach ($couleursOptions as $opt): ?>
                        <option value="<?= e($opt) ?>"><?= e($opt) ?></option>
                      <?php endforeach; ?>
                    </select>
                  <?php else: ?>
                    <input type="text" class="form-control" id="couleur" value="<?= e($couleursOptions[0]) ?>" readonly>
                    <input type="hidden" name="couleur" value="<?= e($couleursOptions[0]) ?>">
                  <?php endif; ?>
                </div>
              <?php else: ?>
                <input type="hidden" name="couleur" value="">
              <?php endif; ?>

              <div class="col-sm-6">
                <label for="quantite" class="form-label">Quantité</label>
                <div class="input-group" data-qty>
                  <button class="btn btn-outline-secondary" type="button" data-step="-1" aria-label="Réduire">−</button>
                  <input type="number" class="form-control text-center" id="quantite" name="quantite" value="1" min="1" max="<?= $stock ?>" inputmode="numeric">
                  <button class="btn btn-outline-secondary" type="button" data-step="1" aria-label="Augmenter">+</button>
                </div>
              </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-4">
              <button type="submit" class="btn btn-benito btn-lg flex-grow-1"><i class="bi bi-bag-plus me-2"></i>Ajouter au panier</button>
              <a href="<?= url('panier.php') ?>" class="btn btn-outline-benito btn-lg"><i class="bi bi-bag"></i></a>
            </div>
          </form>
        <?php else: ?>
          <div class="alert alert-secondary"><i class="bi bi-info-circle me-2"></i>Ce produit est actuellement indisponible. Revenez bientôt ou consultez nos articles similaires.</div>
        <?php endif; ?>

        <div class="row g-3 mt-3">
          <div class="col-6"><div class="feature-item"><div class="feature-icon"><i class="bi bi-truck"></i></div><div><h6 class="small">Livraison</h6><p class="small">Kinshasa & Lubumbashi</p></div></div></div>
          <div class="col-6"><div class="feature-item"><div class="feature-icon"><i class="bi bi-cash-coin"></i></div><div><h6 class="small">Paiement</h6><p class="small">À la livraison</p></div></div></div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php if (!empty($similaires)): ?>
<section class="section pt-0">
  <div class="container">
    <div class="section-head mb-4">
      <div>
        <div class="section-kicker">À découvrir aussi</div>
        <h2 class="section-title mb-0">Articles similaires</h2>
      </div>
      <a href="<?= url('produits.php?categorie=' . urlencode($produit['categorie_slug'])) ?>" class="btn btn-outline-benito">Voir la catégorie</a>
    </div>
    <div class="row g-3 g-lg-4">
      <?php foreach ($similaires as $produit): ?>
        <?php require __DIR__ . '/includes/carte_produit.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
