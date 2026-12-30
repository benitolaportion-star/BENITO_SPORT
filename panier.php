<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

$page_title = 'Mon panier';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $action = (string) ($_POST['action'] ?? '');

    try {
        $token = cart_token();
        $uid   = is_logged_in() ? (int) $_SESSION['user_id'] : null;

        if ($action === 'ajouter') {
            $produitId = isset($_POST['produit_id']) ? (int) $_POST['produit_id'] : 0;
            $quantite  = isset($_POST['quantite']) ? (int) $_POST['quantite'] : 0;
            $taille    = mb_substr(trim((string) ($_POST['taille'] ?? '')), 0, 50);
            $couleur   = mb_substr(trim((string) ($_POST['couleur'] ?? '')), 0, 50);

            if ($produitId <= 0 || $quantite <= 0) {
                flash('danger', 'Impossible d’ajouter cet article : la quantité demandée n’est pas valide.');
                redirect('panier.php');
            }

            $stmt = db()->prepare("SELECT id, nom, stock, statut FROM produits WHERE id = ? LIMIT 1");
            $stmt->execute([$produitId]);
            $prod = $stmt->fetch();

            if (!$prod || $prod['statut'] !== 'actif') {
                flash('danger', 'Cet article n’est plus proposé dans le catalogue.');
                redirect('panier.php');
            }
            $stockDispo = (int) $prod['stock'];
            if ($stockDispo <= 0) {
                flash('danger', '« ' . $prod['nom'] . ' » est momentanément en rupture de stock.');
                redirect('panier.php');
            }
            if ($quantite > $stockDispo) {
                flash('warning', 'Il ne reste que ' . $stockDispo . ' unité(s) disponible(s) pour « ' . $prod['nom'] . ' ».');
                redirect('panier.php');
            }

            $stmt = db()->prepare('SELECT id, quantite FROM panier WHERE cart_token = ? AND produit_id = ? AND taille = ? AND couleur = ? LIMIT 1');
            $stmt->execute([$token, $produitId, $taille, $couleur]);
            $ligne = $stmt->fetch();

            if ($ligne) {
                $nouvelleQte = (int) $ligne['quantite'] + $quantite;
                if ($nouvelleQte > $stockDispo) {
                    $nouvelleQte = $stockDispo;
                    flash('warning', 'Quantité ajustée au stock disponible pour « ' . $prod['nom'] . ' ».');
                } else {
                    flash('success', 'La quantité de « ' . $prod['nom'] . ' » a été ajustée.');
                }
                $stmt = db()->prepare('UPDATE panier SET quantite = ?, utilisateur_id = ? WHERE id = ? AND cart_token = ?');
                $stmt->execute([$nouvelleQte, $uid, (int) $ligne['id'], $token]);
            } else {
                $stmt = db()->prepare('INSERT INTO panier (cart_token, utilisateur_id, produit_id, quantite, taille, couleur) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$token, $uid, $produitId, $quantite, $taille, $couleur]);
                flash('success', '« ' . $prod['nom'] . ' » a été ajouté au panier.');
            }
            redirect('panier.php');
        }

        if ($action === 'modifier') {
            $ligneId  = isset($_POST['ligne_id']) ? (int) $_POST['ligne_id'] : 0;
            $quantite = isset($_POST['quantite']) ? (int) $_POST['quantite'] : 0;

            if ($ligneId <= 0) {
                flash('danger', 'Article introuvable dans votre panier.');
                redirect('panier.php');
            }
            if ($quantite <= 0) {
                flash('warning', 'Pour retirer un article, utilisez le bouton de suppression.');
                redirect('panier.php');
            }

            $stmt = db()->prepare('SELECT pa.id, p.stock, p.nom FROM panier pa JOIN produits p ON p.id = pa.produit_id WHERE pa.id = ? AND pa.cart_token = ? LIMIT 1');
            $stmt->execute([$ligneId, $token]);
            $ligne = $stmt->fetch();
            if (!$ligne) {
                flash('danger', 'Article introuvable dans votre panier.');
                redirect('panier.php');
            }
            if ($quantite > (int) $ligne['stock']) {
                flash('warning', 'Stock insuffisant pour « ' . $ligne['nom'] . ' » (max ' . (int) $ligne['stock'] . ').');
                redirect('panier.php');
            }
            $stmt = db()->prepare('UPDATE panier SET quantite = ? WHERE id = ? AND cart_token = ?');
            $stmt->execute([$quantite, $ligneId, $token]);
            flash('success', 'Votre panier a été mis à jour.');
            redirect('panier.php');
        }

        if ($action === 'supprimer') {
            $ligneId = isset($_POST['ligne_id']) ? (int) $_POST['ligne_id'] : 0;
            $stmt = db()->prepare('DELETE FROM panier WHERE id = ? AND cart_token = ?');
            $stmt->execute([$ligneId, $token]);
            flash('success', 'Article retiré du panier.');
            redirect('panier.php');
        }

        if ($action === 'vider') {
            $stmt = db()->prepare('DELETE FROM panier WHERE cart_token = ?');
            $stmt->execute([$token]);
            flash('success', 'Votre panier a été vidé.');
            redirect('panier.php');
        }
    } catch (Throwable $e) {
        error_log('panier : ' . $e->getMessage());
        flash('danger', 'Une erreur est survenue lors de la mise à jour du panier.');
        redirect('panier.php');
    }

    redirect('panier.php');
}

$lignes = [];
$sousTotal = 0.0;
$alerte = false;
try {
    if (isset($_SESSION['cart_token'])) {
        $stmt = db()->prepare(
            'SELECT pa.id, pa.quantite, pa.taille, pa.couleur, p.id AS produit_id, p.nom, p.slug, p.image,
                    p.prix, p.prix_promo, p.stock, p.statut
             FROM panier pa JOIN produits p ON p.id = pa.produit_id
             WHERE pa.cart_token = ? ORDER BY pa.created_at'
        );
        $stmt->execute([$_SESSION['cart_token']]);
        $lignes = $stmt->fetchAll();
    }

    foreach ($lignes as &$ligne) {
        $prixBrut = (float) $ligne['prix'];
        $promo = ((float) $ligne['prix_promo'] > 0 && (float) $ligne['prix_promo'] < $prixBrut) ? (float) $ligne['prix_promo'] : null;
        $ligne['prix_unitaire'] = $promo ?? $prixBrut;
        $ligne['sous_total'] = $ligne['prix_unitaire'] * (int) $ligne['quantite'];
        $sousTotal += $ligne['sous_total'];
        if ($ligne['statut'] !== 'actif' || (int) $ligne['stock'] < (int) $ligne['quantite']) {
            $alerte = true;
        }
    }
    unset($ligne);
} catch (Throwable $e) {
    error_log('panier affichage : ' . $e->getMessage());
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-head py-5">
  <div class="container">
    <nav class="breadcrumb-benito mb-2"><a href="<?= url('index.php') ?>">Accueil</a><span class="sep">/</span><span>Panier</span></nav>
    <h1 class="mb-0">Mon panier</h1>
  </div>
</section>

<section class="section">
  <div class="container">
    <?php if (empty($lignes)): ?>
      <div class="empty-state card-soft">
        <i class="bi bi-bag d-block mb-3"></i>
        <h4 class="fw-bold">Votre panier est vide</h4>
        <p>Parcourez le catalogue BENITO SPORT et ajoutez l'équipement qui vous convient. Votre sélection reste enregistrée pendant votre visite.</p>
        <a href="<?= url('produits.php') ?>" class="btn btn-benito">Voir le catalogue</a>
      </div>
    <?php else: ?>
      <?php if ($alerte): ?>
        <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>La disponibilité de certains articles a changé. Ajustez les quantités avant de passer commande.</div>
      <?php endif; ?>
      <div class="row g-4">
        <div class="col-lg-8">
          <div class="card-soft p-3 p-lg-4">
            <div class="table-responsive">
              <table class="table align-middle mb-0">
                <thead>
                  <tr>
                    <th>Article</th>
                    <th class="text-center">Prix</th>
                    <th class="text-center">Quantité</th>
                    <th class="text-end">Sous-total</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($lignes as $ligne): ?>
                    <tr>
                      <td>
                        <div class="d-flex align-items-center gap-3">
                          <img src="<?= e(image_produit($ligne['image'])) ?>" alt="<?= e($ligne['nom']) ?>" class="cart-thumb">
                          <div>
                            <a href="<?= url('detail-produit.php?slug=' . urlencode($ligne['slug'])) ?>" class="fw-bold text-dark d-block"><?= e($ligne['nom']) ?></a>
                            <?php if ($ligne['taille'] !== ''): ?><span class="badge bg-light text-dark">Taille : <?= e($ligne['taille']) ?></span><?php endif; ?>
                            <?php if ($ligne['couleur'] !== ''): ?><span class="badge bg-light text-dark"><?= e($ligne['couleur']) ?></span><?php endif; ?>
                            <?php if ($ligne['statut'] !== 'actif'): ?><span class="badge bg-danger">Indisponible</span><?php endif; ?>
                          </div>
                        </div>
                      </td>
                      <td class="text-center"><?= e(format_prix($ligne['prix_unitaire'])) ?></td>
                      <td class="text-center">
                        <form action="<?= url('panier.php') ?>" method="post" class="d-inline-block">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="modifier">
                          <input type="hidden" name="ligne_id" value="<?= (int) $ligne['id'] ?>">
                          <div class="input-group input-group-sm" data-qty style="width:110px">
                            <button class="btn btn-outline-secondary" type="button" data-step="-1">−</button>
                            <input type="number" name="quantite" class="form-control text-center qty-input" value="<?= (int) $ligne['quantite'] ?>" min="1" max="<?= (int) $ligne['stock'] ?>" onchange="this.form.submit()">
                            <button class="btn btn-outline-secondary" type="button" data-step="1">+</button>
                          </div>
                        </form>
                        <div class="small text-muted mt-1">Stock : <?= (int) $ligne['stock'] ?></div>
                      </td>
                      <td class="text-end fw-bold"><?= e(format_prix($ligne['sous_total'])) ?></td>
                      <td class="text-end">
                        <form action="<?= url('panier.php') ?>" method="post" data-confirm="Retirer cet article du panier ?">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="supprimer">
                          <input type="hidden" name="ligne_id" value="<?= (int) $ligne['id'] ?>">
                          <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Supprimer"><i class="bi bi-trash"></i></button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
          <div class="d-flex flex-wrap justify-content-between gap-2 mt-3">
            <a href="<?= url('produits.php') ?>" class="btn btn-outline-benito"><i class="bi bi-arrow-left me-1"></i>Continuer mes achats</a>
            <form action="<?= url('panier.php') ?>" method="post" data-confirm="Vider tout le panier ?">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="vider">
              <button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Vider le panier</button>
            </form>
          </div>
        </div>

        <div class="col-lg-4">
          <div class="card-soft p-4 sticky-summary">
            <h5 class="fw-bold mb-3">Récapitulatif</h5>
            <div class="summary-row"><span>Sous-total</span><span><?= e(format_prix($sousTotal)) ?></span></div>
            <div class="summary-row"><span>Frais de livraison</span><span class="text-muted small">Selon la destination</span></div>
            <div class="small text-muted">Indiqués avant validation selon votre province, ville et zone tarifaire. Si aucune zone n'est définie, les frais restent <strong>à confirmer</strong>.</div>
            <hr>
            <div class="summary-row align-items-center"><span class="fw-bold">Total articles</span><span class="summary-total"><?= e(format_prix($sousTotal)) ?></span></div>
            <?php if ($alerte): ?>
              <div class="alert alert-warning small mt-3 mb-0">Mettez votre panier à jour pour continuer.</div>
            <?php else: ?>
              <a href="<?= url('commande.php') ?>" class="btn btn-benito btn-lg w-100 mt-3"><i class="bi bi-bag-check me-2"></i>Commander</a>
              <?php if (!is_logged_in()): ?>
                <p class="small text-muted text-center mt-2 mb-0">La connexion ou la création d'un compte sera demandée à l'étape suivante, sans perdre votre panier.</p>
              <?php endif; ?>
            <?php endif; ?>
            <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>Projet académique : paiement simulé, aucun débit bancaire réel.</p>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
