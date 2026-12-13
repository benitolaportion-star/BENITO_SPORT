<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

$page_title = 'Boutique d\'articles sportifs à Kinshasa';
$page_desc  = 'BENITO SPORT : chaussures, maillots, ballons, fitness et équipements de basketball. Livraison à Kinshasa et Lubumbashi.';

try {
    $categories = db()->query(
        "SELECT c.*, (SELECT COUNT(*) FROM produits p WHERE p.categorie_id = c.id AND p.statut = 'actif') AS nb_produits
         FROM categories c WHERE c.statut = 'actif' ORDER BY c.nom"
    )->fetchAll();

    $vedettes = db()->query(
        "SELECT p.*, c.nom AS categorie_nom, c.slug AS categorie_slug
         FROM produits p JOIN categories c ON c.id = p.categorie_id
         WHERE p.statut = 'actif' AND p.vedette = 1 AND p.stock > 0
         ORDER BY p.created_at DESC LIMIT 8"
    )->fetchAll();

    $nouveautes = db()->query(
        "SELECT p.*, c.nom AS categorie_nom, c.slug AS categorie_slug
         FROM produits p JOIN categories c ON c.id = p.categorie_id
         WHERE p.statut = 'actif'
         ORDER BY p.created_at DESC, p.id DESC LIMIT 4"
    )->fetchAll();
} catch (Throwable $e) {
    error_log('Accueil : ' . $e->getMessage());
    $categories = $vedettes = $nouveautes = [];
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- HERO -->
<section class="hero">
  <div class="container py-5">
    <div class="row align-items-center g-5 py-lg-4">
      <div class="col-lg-6">
        <span class="hero-kicker"><i class="bi bi-lightning-charge-fill"></i> Nouvelle collection sportive</span>
        <h1 class="mt-3 mb-3">Équipez votre <span class="accent">performance</span> avec BENITO SPORT</h1>
        <p class="lead mb-4">Chaussures, maillots, ballons, fitness et équipements de basketball. Des articles sélectionnés pour les athlètes de Kinshasa et d'ailleurs.</p>
        <div class="d-flex flex-wrap gap-3 mb-4">
          <a href="<?= url('produits.php') ?>" class="btn btn-benito btn-lg"><i class="bi bi-bag me-2"></i>Explorer la boutique</a>
          <a href="<?= url('produits.php?tri=promo') ?>" class="btn btn-outline-light btn-lg rounded-pill">Voir les promotions</a>
        </div>
        <div class="hero-stats">
          <div class="stat"><strong><?= count($categories) ?></strong><span>Catégories</span></div>
          <div class="stat"><strong>25+</strong><span>Articles en catalogue</span></div>
          <div class="stat"><strong>2</strong><span>Villes livrées</span></div>
          <div class="stat"><strong>100%</strong><span>Paiement à la livraison</span></div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="hero-visual ratio ratio-4x3">
          <img src="<?= asset('images/categories/chaussures-sportives.svg') ?>" alt="Collection sportive BENITO SPORT">
          <div class="hero-float" style="top:18px; right:18px;">
            <i class="bi bi-star-fill text-benito"></i> <strong>Sélection</strong> des athlètes
          </div>
          <div class="hero-float" style="bottom:18px; left:18px;">
            <i class="bi bi-truck text-benito"></i> Livraison <strong>Kinshasa</strong>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- AVANTAGES -->
<section class="py-4 bg-white border-bottom">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-3 col-6">
        <div class="feature-item"><div class="feature-icon"><i class="bi bi-truck"></i></div><div><h6>Livraison rapide</h6><p>Kinshasa & Lubumbashi</p></div></div>
      </div>
      <div class="col-md-3 col-6">
        <div class="feature-item"><div class="feature-icon"><i class="bi bi-shield-check"></i></div><div><h6>Paiement sécurisé</h6><p>À la livraison (simulation)</p></div></div>
      </div>
      <div class="col-md-3 col-6">
        <div class="feature-item"><div class="feature-icon"><i class="bi bi-arrow-repeat"></i></div><div><h6>Retours faciles</h6><p>Sous 7 jours</p></div></div>
      </div>
      <div class="col-md-3 col-6">
        <div class="feature-item"><div class="feature-icon"><i class="bi bi-headset"></i></div><div><h6>Conseil expert</h6><p>Lun – Sam, 8h – 18h</p></div></div>
      </div>
    </div>
  </div>
</section>

<!-- CATEGORIES -->
<section class="section">
  <div class="container">
    <div class="section-head mb-4">
      <div>
        <div class="section-kicker">Nos rayons</div>
        <h2 class="section-title mb-1">Parcourir par catégorie</h2>
        <p class="text-muted mb-0">Trouvez rapidement l'équipement correspondant à votre sport.</p>
      </div>
      <a href="<?= url('produits.php') ?>" class="btn btn-outline-benito">Tout voir <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-3 g-lg-4">
      <?php foreach ($categories as $cat): ?>
        <div class="col-6 col-lg-4">
          <a class="category-card" href="<?= url('produits.php?categorie=' . urlencode($cat['slug'])) ?>">
            <img src="<?= e(image_produit($cat['image'])) ?>" alt="<?= e($cat['nom']) ?>" loading="lazy">
            <div class="category-overlay">
              <h6><?= e($cat['nom']) ?></h6>
              <span><?= (int) $cat['nb_produits'] ?> article<?= (int) $cat['nb_produits'] > 1 ? 's' : '' ?></span>
            </div>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- PRODUITS POPULAIRES -->
<section class="section pt-0">
  <div class="container">
    <div class="section-head mb-4">
      <div>
        <div class="section-kicker">Les plus demandés</div>
        <h2 class="section-title mb-1">Produits populaires</h2>
      </div>
      <a href="<?= url('produits.php') ?>" class="btn btn-outline-benito">Tout le catalogue <i class="bi bi-arrow-right"></i></a>
    </div>
    <?php if (empty($vedettes)): ?>
      <div class="empty-state card-soft">
        <i class="bi bi-box-seam d-block mb-2"></i>
        <p class="mb-0">Aucun produit populaire pour le moment.</p>
      </div>
    <?php else: ?>
      <div class="row g-3 g-lg-4">
        <?php foreach ($vedettes as $produit): ?>
          <?php require __DIR__ . '/includes/carte_produit.php'; ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- BANDEAU PROMO -->
<section class="pb-2">
  <div class="container">
    <div class="promo-band p-4 p-lg-5">
      <div class="row align-items-center g-4">
        <div class="col-lg-8">
          <div class="section-kicker text-benito mb-2">Offre du moment</div>
          <h2 class="section-title mb-2 text-white">Jusqu'à -15% sur une sélection d'articles</h2>
          <p class="mb-0 text-white-50">Profitez de nos promotions sur les chaussures, maillots et équipements. Offres valables dans la limite des stocks disponibles.</p>
        </div>
        <div class="col-lg-4 text-lg-end">
          <a href="<?= url('produits.php?tri=promo') ?>" class="btn btn-benito btn-lg">Découvrir les offres <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- NOUVEAUTES -->
<section class="section">
  <div class="container">
    <div class="section-head mb-4">
      <div>
        <div class="section-kicker">Fraîchement arrivé</div>
        <h2 class="section-title mb-1">Nouveautés</h2>
      </div>
      <a href="<?= url('produits.php?tri=nouveautes') ?>" class="btn btn-outline-benito">Voir plus <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-3 g-lg-4">
      <?php foreach ($nouveautes as $produit): ?>
        <?php require __DIR__ . '/includes/carte_produit.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- A PROPOS -->
<section class="section pt-0">
  <div class="container">
    <div class="card-soft p-4 p-lg-5">
      <div class="row align-items-center g-4">
        <div class="col-lg-7">
          <div class="section-kicker">À propos de nous</div>
          <h2 class="section-title mb-3">Le sport, une passion partagée</h2>
          <p class="text-muted">BENITO SPORT est une boutique en ligne dédiée aux passionnés de sport. Nous sélectionnons des articles fiables pour le football, le basketball, la course et le fitness. Notre objectif : rendre l'équipement de qualité accessible à tous les athlètes, du débutant au compétiteur.</p>
          <div class="row g-3 mt-1">
            <div class="col-sm-6"><div class="feature-item"><div class="feature-icon"><i class="bi bi-patch-check"></i></div><div><h6>Articles sélectionnés</h6><p>Qualité et durabilité</p></div></div></div>
            <div class="col-sm-6"><div class="feature-item"><div class="feature-icon"><i class="bi bi-people"></i></div><div><h6>Communauté sportive</h6><p>Conseils personnalisés</p></div></div></div>
          </div>
        </div>
        <div class="col-lg-5">
          <div class="row g-3">
            <div class="col-6"><img class="img-fluid rounded-3" src="<?= asset('images/categories/ballons.svg') ?>" alt="Ballons"></div>
            <div class="col-6"><img class="img-fluid rounded-3" src="<?= asset('images/categories/equipements-basketball.svg') ?>" alt="Basketball"></div>
            <div class="col-6"><img class="img-fluid rounded-3" src="<?= asset('images/categories/fitness-musculation.svg') ?>" alt="Fitness"></div>
            <div class="col-6"><img class="img-fluid rounded-3" src="<?= asset('images/categories/maillots-vetements-sportifs.svg') ?>" alt="Vêtements"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
