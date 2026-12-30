<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

$page_title = 'Équipement sportif en ligne';
$page_desc  = 'BENITO SPORT : chaussures, maillots, ballons, fitness et basketball. Panier sans compte, commande après connexion et livraison par zone en RDC.';

try {
    $nbProduits = (int) db()->query("SELECT COUNT(*) FROM produits WHERE statut = 'actif'")->fetchColumn();
    $nbPromos = (int) db()->query("SELECT COUNT(*) FROM produits WHERE statut = 'actif' AND prix_promo IS NOT NULL AND prix_promo > 0 AND prix_promo < prix")->fetchColumn();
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
    $nbProduits = $nbPromos = 0;
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="container py-5">
    <div class="row align-items-center g-5 py-lg-4">
      <div class="col-lg-6">
        <span class="hero-kicker"><i class="bi bi-lightning-charge-fill"></i> Boutique BENITO SPORT</span>
        <h1 class="mt-3 mb-3">Votre <span class="accent">équipement sportif</span>, de la sélection au suivi</h1>
        <p class="lead mb-4">Chaussures, maillots, ballons, fitness et basketball réunis dans un seul catalogue. Composez votre panier librement, puis connectez-vous au moment de valider votre commande en RDC.</p>
        <div class="d-flex flex-wrap gap-3 mb-4">
          <a href="<?= url('produits.php') ?>" class="btn btn-benito btn-lg"><i class="bi bi-bag me-2"></i>Parcourir le catalogue</a>
          <a href="<?= url('panier.php') ?>" class="btn btn-outline-light btn-lg rounded-pill"><i class="bi bi-bag-check me-2"></i>Voir mon panier</a>
        </div>
        <div class="hero-stats">
          <div class="stat"><strong><?= count($categories) ?></strong><span>Rayons</span></div>
          <div class="stat"><strong><?= $nbProduits ?></strong><span>Articles actifs</span></div>
          <div class="stat"><strong>26</strong><span>Provinces RDC</span></div>
          <div class="stat"><strong>Suivi</strong><span>Numéro par commande</span></div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="hero-visual ratio ratio-4x3">
          <img src="<?= asset('images/categories/chaussures-sportives.svg') ?>" alt="Rayon chaussures sportives BENITO SPORT">
          <div class="hero-float" style="top:18px; right:18px;">
            <i class="bi bi-bag-check text-benito"></i> <strong>Panier libre</strong> sans compte
          </div>
          <div class="hero-float" style="bottom:18px; left:18px;">
            <i class="bi bi-truck text-benito"></i> Livraison <strong>par zone RDC</strong>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="py-4 bg-white border-bottom">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-3 col-6">
        <div class="feature-item"><div class="feature-icon"><i class="bi bi-bag"></i></div><div><h6>Panier sans compte</h6><p>Votre sélection est gardée pendant la visite</p></div></div>
      </div>
      <div class="col-md-3 col-6">
        <div class="feature-item"><div class="feature-icon"><i class="bi bi-person-lock"></i></div><div><h6>Commande sécurisée</h6><p>Connexion demandée avant validation</p></div></div>
      </div>
      <div class="col-md-3 col-6">
        <div class="feature-item"><div class="feature-icon"><i class="bi bi-geo-alt"></i></div><div><h6>Livraison RDC</h6><p>Frais selon la province et la ville</p></div></div>
      </div>
      <div class="col-md-3 col-6">
        <div class="feature-item"><div class="feature-icon"><i class="bi bi-shield-check"></i></div><div><h6>Paiement simulé</h6><p>Aucun débit réel, suivi en ligne</p></div></div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head mb-4">
      <div>
        <div class="section-kicker">Nos rayons</div>
        <h2 class="section-title mb-1">Parcourir par catégorie</h2>
        <p class="text-muted mb-0">Filtrez le catalogue selon votre discipline : chaussures, maillots, ballons, fitness ou basketball.</p>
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

<section class="section pt-0">
  <div class="container">
    <div class="section-head mb-4">
      <div>
        <div class="section-kicker">Sélection du catalogue</div>
        <h2 class="section-title mb-1">Articles en vedette</h2>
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

<section class="pb-2">
  <div class="container">
    <div class="promo-band p-4 p-lg-5">
      <div class="row align-items-center g-4">
        <div class="col-lg-8">
          <div class="section-kicker text-benito mb-2">Prix réduits</div>
          <h2 class="section-title mb-2 text-white"><?= $nbPromos ?> article<?= $nbPromos > 1 ? 's' : '' ?> à prix réduit<?= $nbPromos > 1 ? 's' : '' ?></h2>
          <p class="mb-0 text-white-50">Les remises sont appliquées automatiquement au panier à partir du prix affiché sur chaque fiche produit, dans la limite du stock disponible.</p>
        </div>
        <div class="col-lg-4 text-lg-end">
          <a href="<?= url('produits.php?tri=promo') ?>" class="btn btn-benito btn-lg">Voir les promotions <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
      </div>
    </div>
  </div>
</section>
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

<section class="section pt-0">
  <div class="container">
    <div class="card-soft p-4 p-lg-5">
      <div class="row align-items-center g-4">
        <div class="col-lg-7">
          <div class="section-kicker">À propos de BENITO SPORT</div>
          <h2 class="section-title mb-3">Une boutique en ligne construite pour la démonstration</h2>
          <p class="text-muted">BENITO SPORT rassemble un catalogue d'articles de football, basketball, course et fitness dans une application PHP et MySQL. Le parcours complet — panier sans compte, création de compte, livraison par zone en RDC, suivi des commandes et administration — est fonctionnel, avec un paiement simulé et sans magasin ni service de livraison physique.</p>
          <div class="row g-3 mt-1">
            <div class="col-sm-6"><div class="feature-item"><div class="feature-icon"><i class="bi bi-patch-check"></i></div><div><h6>Prix recalculés serveur</h6><p>Promotions et stocks vérifiés à la validation</p></div></div></div>
            <div class="col-sm-6"><div class="feature-item"><div class="feature-icon"><i class="bi bi-geo-alt"></i></div><div><h6>Zones configurables</h6><p>Tarifs gérés depuis l'administration</p></div></div></div>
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
