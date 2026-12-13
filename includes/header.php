<?php
/**
 * En-tête public : <head>, barre supérieure, navigation et messages.
 * Variables attendues (optionnelles) :
 *   $page_title  : titre de l'onglet
 *   $page_desc   : description meta
 *   $body_class  : classe additionnelle du <body>
 */
if (!defined('APP_NAME')) {
    require_once __DIR__ . '/init.php';
}

$page_title = $page_title ?? 'Boutique d\'articles sportifs';
$page_desc  = $page_desc ?? 'BENITO SPORT : chaussures, maillots, ballons, fitness et équipements de basketball à Kinshasa.';
$body_class = $body_class ?? '';
$utilisateur = current_user();
$nb_panier   = cart_count();
$categorie_active = isset($_GET['categorie']) ? (string) $_GET['categorie'] : '';
$script_courant = basename($_SERVER['SCRIPT_NAME'] ?? '');
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title) ?> · <?= e(APP_NAME) ?></title>
  <meta name="description" content="<?= e($page_desc) ?>">
  <link rel="icon" href="<?= asset('images/favicon.svg') ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>">
  <link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body class="<?= e($body_class) ?>">
<div class="topbar py-2 d-none d-md-block">
  <div class="container d-flex justify-content-between align-items-center">
    <div class="d-flex gap-4">
      <span><i class="bi bi-truck me-1"></i> Livraison à Kinshasa et Lubumbashi</span>
      <span><i class="bi bi-shield-check me-1"></i> Paiement à la livraison (simulation)</span>
    </div>
    <div class="d-flex gap-4">
      <a href="tel:+243810000001"><i class="bi bi-telephone me-1"></i> +243 810 000 001</a>
      <a href="mailto:contact@benito-sport.cd"><i class="bi bi-envelope me-1"></i> contact@benito-sport.cd</a>
    </div>
  </div>
</div>

<nav class="navbar navbar-expand-lg navbar-benito sticky-top">
  <div class="container">
    <a class="navbar-brand" href="<?= url('index.php') ?>">
      <span class="brand-mark">BS</span>
      <span class="d-flex flex-column">
        <span class="brand-name">BENITO <span>SPORT</span></span>
        <span class="brand-sub">KINSHASA · RDC</span>
      </span>
    </a>
    <button class="navbar-toggler border-0 text-white" type="button" data-bs-toggle="collapse" data-bs-target="#navPrincipale" aria-controls="navPrincipale" aria-expanded="false" aria-label="Menu">
      <i class="bi bi-list fs-1 text-benito"></i>
    </button>
    <div class="collapse navbar-collapse" id="navPrincipale">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
        <li class="nav-item"><a class="nav-link <?= $script_courant === 'index.php' ? 'active' : '' ?>" href="<?= url('index.php') ?>">Accueil</a></li>
        <li class="nav-item"><a class="nav-link <?= $script_courant === 'produits.php' && $categorie_active === '' ? 'active' : '' ?>" href="<?= url('produits.php') ?>">Catalogue</a></li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Catégories</a>
          <ul class="dropdown-menu">
            <?php
            try {
                $nav_cats = db()->query("SELECT nom, slug FROM categories WHERE statut = 'actif' ORDER BY nom")->fetchAll();
            } catch (Throwable $e) {
                $nav_cats = [];
            }
            foreach ($nav_cats as $cat): ?>
              <li><a class="dropdown-item" href="<?= url('produits.php?categorie=' . urlencode($cat['slug'])) ?>"><?= e($cat['nom']) ?></a></li>
            <?php endforeach; ?>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?= url('produits.php?tri=nouveautes') ?>">Nouveautés</a></li>
          </ul>
        </li>
        <li class="nav-item"><a class="nav-link" href="<?= url('produits.php?tri=promo') ?>">Promotions</a></li>
      </ul>

      <form class="nav-search d-flex my-2 my-lg-0 me-lg-3" action="<?= url('produits.php') ?>" method="get" role="search">
        <input class="form-control" type="search" name="q" placeholder="Rechercher un article…" aria-label="Rechercher" value="<?= e($_GET['q'] ?? '') ?>">
        <button class="btn btn-benito" type="submit" aria-label="Rechercher"><i class="bi bi-search"></i></button>
      </form>

      <div class="d-flex align-items-center gap-2">
        <a href="<?= url('panier.php') ?>" class="btn btn-outline-benito cart-link position-relative" aria-label="Voir le panier">
          <i class="bi bi-bag"></i><span class="d-none d-sm-inline">Panier</span>
          <span class="cart-badge" id="cartBadge"><?= (int) $nb_panier ?></span>
        </a>
        <?php if ($utilisateur): ?>
          <div class="dropdown">
            <button class="btn btn-dark-benito dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-person-circle me-1"></i><?= e($utilisateur['prenom']) ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="<?= url('utilisateurs/profil.php') ?>"><i class="bi bi-person me-2"></i>Mon profil</a></li>
              <li><a class="dropdown-item" href="<?= url('utilisateurs/historique.php') ?>"><i class="bi bi-receipt me-2"></i>Mes commandes</a></li>
              <?php if (is_admin()): ?>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?= url('admin/dashboard.php') ?>"><i class="bi bi-speedometer2 me-2"></i>Administration</a></li>
              <?php endif; ?>
              <li><hr class="dropdown-divider"></li>
              <li>
                <form action="<?= url('utilisateurs/deconnexion.php') ?>" method="post" class="px-3 py-1">
                  <?= csrf_field() ?>
                  <button type="submit" class="dropdown-item text-danger w-auto p-0"><i class="bi bi-box-arrow-right me-2"></i>Déconnexion</button>
                </form>
              </li>
            </ul>
          </div>
        <?php else: ?>
          <a class="btn btn-dark-benito" href="<?= url('utilisateurs/connexion.php') ?>"><i class="bi bi-person me-1"></i>Connexion</a>
          <a class="btn btn-benito d-none d-md-inline-flex" href="<?= url('utilisateurs/inscription.php') ?>">S'inscrire</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<?php $messages_flash = recuperer_flash(); ?>
<?php if (!empty($messages_flash)): ?>
  <div class="container mt-3">
    <?php foreach ($messages_flash as $msg): ?>
      <div class="alert alert-<?= e($msg['type']) ?> alert-dismissible fade show alert-auto" role="alert">
        <?= e($msg['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<main>
