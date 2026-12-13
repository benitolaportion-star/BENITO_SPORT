<?php
/**
 * Carte produit réutilisable.
 * Variables attendues :
 *   $produit   : ligne produit (avec categorie_nom / categorie_slug)
 *   $col_class : classes de colonne Bootstrap (optionnel)
 */
if (!defined('APP_NAME')) {
    require_once __DIR__ . '/init.php';
}
$col_class = $col_class ?? 'col-6 col-md-4 col-lg-3';
$prix      = (float) $produit['prix'];
$promo     = ($produit['prix_promo'] !== null && (float) $produit['prix_promo'] > 0 && (float) $produit['prix_promo'] < $prix) ? (float) $produit['prix_promo'] : null;
$prixActuel = $promo ?? $prix;
$stock      = (int) $produit['stock'];
$enStock    = $stock > 0;
$stockClass = $stock <= 0 ? 'stock-out' : ($stock <= 5 ? 'stock-low' : 'stock-in');
$stockTxt   = $stock <= 0 ? 'Rupture de stock' : ($stock <= 5 ? 'Plus que ' . $stock . ' en stock' : 'En stock');
?>
<div class="<?= e($col_class) ?>">
  <article class="product-card">
    <div class="product-media">
      <a href="<?= url('detail-produit.php?slug=' . urlencode($produit['slug'])) ?>" aria-label="<?= e($produit['nom']) ?>">
        <img src="<?= e(image_produit($produit['image'])) ?>" alt="<?= e($produit['nom']) ?>" loading="lazy">
      </a>
      <div class="product-badges">
        <?php if (!$enStock): ?>
          <span class="product-badge badge-out">Rupture</span>
        <?php elseif ($promo !== null): ?>
          <span class="product-badge badge-promo">Promo</span>
        <?php endif; ?>
        <?php if (!empty($produit['vedette'])): ?>
          <span class="product-badge badge-featured">Populaire</span>
        <?php endif; ?>
      </div>
    </div>
    <div class="product-body">
      <div class="product-cat"><?= e($produit['categorie_nom'] ?? 'Sport') ?></div>
      <h3 class="product-name">
        <a href="<?= url('detail-produit.php?slug=' . urlencode($produit['slug'])) ?>"><?= e($produit['nom']) ?></a>
      </h3>
      <div class="product-price">
        <span class="price-current"><?= e(format_prix($prixActuel)) ?></span>
        <?php if ($promo !== null): ?>
          <span class="price-old"><?= e(format_prix($prix)) ?></span>
        <?php endif; ?>
      </div>
      <div class="product-stock <?= $stockClass ?>">
        <i class="bi <?= $enStock ? 'bi-check-circle' : 'bi-x-circle' ?>"></i> <?= e($stockTxt) ?>
      </div>
      <div class="product-actions">
        <a href="<?= url('detail-produit.php?slug=' . urlencode($produit['slug'])) ?>" class="btn btn-outline-benito">Détails</a>
        <form action="<?= url('panier.php') ?>" method="post" class="d-flex">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="ajouter">
          <input type="hidden" name="produit_id" value="<?= (int) $produit['id'] ?>">
          <input type="hidden" name="quantite" value="1">
          <input type="hidden" name="taille" value="<?= e($produit['taille'] ?? '') ?>">
          <input type="hidden" name="couleur" value="<?= e($produit['couleur'] ?? '') ?>">
          <button type="submit" class="btn btn-benito w-100" <?= $enStock ? '' : 'disabled' ?>>
            <i class="bi bi-bag-plus"></i>
          </button>
        </form>
      </div>
    </div>
  </article>
</div>
