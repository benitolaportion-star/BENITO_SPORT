<?php
/**
 * Formulaire produit réutilisable (admin).
 * Variables : $form_donnees, $form_erreurs, $form_action, $form_bouton,
 *             $form_image_actuelle, $categories
 */
$form_donnees = $form_donnees ?? [];
$form_erreurs = $form_erreurs ?? [];
$form_action = $form_action ?? '';
$form_bouton = $form_bouton ?? 'Enregistrer';
$form_image_actuelle = $form_image_actuelle ?? null;
$categories = $categories ?? [];

$v = static function (string $cle, string $defaut = '') use ($form_donnees): string {
    return (string) ($form_donnees[$cle] ?? $defaut);
};
?>
<?php if (!empty($form_erreurs)): ?>
  <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($form_erreurs as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="post" action="<?= e($form_action) ?>" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card-soft p-3 p-lg-4">
        <h5 class="fw-bold mb-3">Informations du produit</h5>
        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label" for="nom">Nom *</label>
            <input type="text" class="form-control" id="nom" name="nom" value="<?= e($v('nom')) ?>" required maxlength="150">
          </div>
          <div class="col-md-4">
            <label class="form-label" for="categorie_id">Catégorie *</label>
            <select class="form-select" id="categorie_id" name="categorie_id" required>
              <option value="">Choisir…</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= (int) $v('categorie_id') === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label" for="description">Description *</label>
            <textarea class="form-control" id="description" name="description" rows="5" required maxlength="5000"><?= e($v('description')) ?></textarea>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="prix">Prix de base (<?= e(DEVISE) ?>) *</label>
            <input type="number" step="0.01" min="0" class="form-control" id="prix" name="prix" value="<?= e($v('prix')) ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="prix_promo">Prix promo (<?= e(DEVISE) ?>)</label>
            <input type="number" step="0.01" min="0" class="form-control" id="prix_promo" name="prix_promo" value="<?= e($v('prix_promo')) ?>" placeholder="Laisser vide si aucune">
          </div>
          <div class="col-md-4">
            <label class="form-label" for="stock">Stock *</label>
            <input type="number" min="0" class="form-control" id="stock" name="stock" value="<?= e($v('stock', '0')) ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="marque">Marque</label>
            <input type="text" class="form-control" id="marque" name="marque" value="<?= e($v('marque')) ?>" maxlength="80">
          </div>
          <div class="col-md-4">
            <label class="form-label" for="taille">Tailles</label>
            <input type="text" class="form-control" id="taille" name="taille" value="<?= e($v('taille')) ?>" maxlength="50" placeholder="Ex : 39-44 ou S-XXL">
          </div>
          <div class="col-md-4">
            <label class="form-label" for="couleur">Couleurs</label>
            <input type="text" class="form-control" id="couleur" name="couleur" value="<?= e($v('couleur')) ?>" maxlength="50" placeholder="Ex : Noir / Vert">
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card-soft p-3 p-lg-4 mb-4">
        <h5 class="fw-bold mb-3">Image</h5>
        <?php if ($form_image_actuelle): ?>
          <img src="<?= e(image_produit($form_image_actuelle)) ?>" alt="Image actuelle" class="img-fluid rounded mb-3 border">
        <?php else: ?>
          <img src="<?= e(image_produit(null)) ?>" alt="Aucune image" class="img-fluid rounded mb-3 border">
        <?php endif; ?>
        <input type="file" class="form-control" id="image" name="image" accept="image/jpeg,image/png,image/webp" data-image-input>
        <div class="form-text">JPEG, PNG ou WebP — 3 Mo maximum. L'image est renommée côté serveur.</div>
        <img src="" alt="Aperçu" class="img-fluid rounded mt-3 border d-none" data-image-preview>
      </div>

      <div class="card-soft p-3 p-lg-4">
        <h5 class="fw-bold mb-3">Publication</h5>
        <div class="mb-3">
          <label class="form-label" for="statut">Statut</label>
          <select class="form-select" id="statut" name="statut">
            <option value="actif" <?= $v('statut', 'actif') === 'actif' ? 'selected' : '' ?>>Actif</option>
            <option value="inactif" <?= $v('statut') === 'inactif' ? 'selected' : '' ?>>Inactif</option>
          </select>
        </div>
        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" id="vedette" name="vedette" value="1" <?= (int) $v('vedette', '0') === 1 ? 'checked' : '' ?>>
          <label class="form-check-label" for="vedette">Mettre en avant (populaire)</label>
        </div>
        <div class="d-grid gap-2">
          <button type="submit" class="btn btn-benito"><i class="bi bi-save me-2"></i><?= e($form_bouton) ?></button>
          <a href="<?= url('admin/produits.php') ?>" class="btn btn-outline-secondary">Annuler</a>
        </div>
      </div>
    </div>
  </div>
</form>
