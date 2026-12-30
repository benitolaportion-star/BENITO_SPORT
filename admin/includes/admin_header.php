<?php
declare(strict_types=1);
if (!defined('APP_NAME')) {
    require_once __DIR__ . '/../../includes/init.php';
}
require_admin();

$page_title = $page_title ?? 'Administration';
$admin_active = $admin_active ?? '';
$admin_user = current_user();
$messages_flash = recuperer_flash();
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title) ?> · Administration <?= e(APP_NAME) ?></title>
  <link rel="icon" href="<?= asset('images/favicon.svg') ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>">
  <link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body class="admin-body">
<div class="admin-overlay"></div>
<aside class="admin-sidebar">
  <a class="d-flex align-items-center gap-2 text-decoration-none mb-2" href="<?= url('admin/dashboard.php') ?>">
    <span class="brand-mark">BS</span>
    <span class="d-flex flex-column">
      <span class="brand-name">BENITO <span>SPORT</span></span>
      <span class="brand-sub">ADMINISTRATION</span>
    </span>
  </a>
  <ul class="admin-nav">
    <li class="nav-section">Pilotage</li>
    <li><a href="<?= url('admin/dashboard.php') ?>" class="<?= $admin_active === 'dashboard' ? 'active' : '' ?>"><i class="bi bi-speedometer2"></i>Tableau de bord</a></li>
    <li class="nav-section">Catalogue</li>
    <li><a href="<?= url('admin/produits.php') ?>" class="<?= $admin_active === 'produits' ? 'active' : '' ?>"><i class="bi bi-box-seam"></i>Produits</a></li>
    <li><a href="<?= url('admin/categories.php') ?>" class="<?= $admin_active === 'categories' ? 'active' : '' ?>"><i class="bi bi-tags"></i>Catégories</a></li>
    <li class="nav-section">Ventes</li>
    <li><a href="<?= url('admin/commandes.php') ?>" class="<?= $admin_active === 'commandes' ? 'active' : '' ?>"><i class="bi bi-receipt"></i>Commandes</a></li>
    <li><a href="<?= url('admin/livraison-zones.php') ?>" class="<?= $admin_active === 'livraison' ? 'active' : '' ?>"><i class="bi bi-geo-alt"></i>Zones de livraison</a></li>
    <li><a href="<?= url('admin/utilisateurs.php') ?>" class="<?= $admin_active === 'utilisateurs' ? 'active' : '' ?>"><i class="bi bi-people"></i>Utilisateurs</a></li>
    <li class="nav-section">Boutique</li>
    <li><a href="<?= url('index.php') ?>"><i class="bi bi-shop"></i>Voir le site</a></li>
  </ul>
  <hr class="border-secondary opacity-25">
  <div class="d-flex align-items-center gap-2 px-2 small">
    <i class="bi bi-person-circle fs-4 text-benito"></i>
    <div class="text-truncate">
      <div class="text-white fw-semibold text-truncate"><?= e($admin_user['prenom'] . ' ' . $admin_user['nom']) ?></div>
      <div class="text-secondary text-truncate"><?= e($admin_user['email']) ?></div>
    </div>
  </div>
  <form action="<?= url('utilisateurs/deconnexion.php') ?>" method="post" class="mt-3">
    <?= csrf_field() ?>
    <button type="submit" class="btn btn-outline-light btn-sm w-100"><i class="bi bi-box-arrow-right me-1"></i>Déconnexion</button>
  </form>
</aside>

<div class="admin-content">
  <div class="admin-topbar">
    <div class="d-flex align-items-center gap-2">
      <button class="btn btn-dark d-lg-none" type="button" data-admin-toggle aria-label="Menu"><i class="bi bi-list"></i></button>
      <div>
        <h1 class="h4 fw-bold mb-0"><?= e($page_title) ?></h1>
        <span class="text-muted small">Espace administrateur BENITO SPORT</span>
      </div>
    </div>
    <a href="<?= url('index.php') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-box-arrow-up-right me-1"></i>Voir la boutique</a>
  </div>

  <?php if (!empty($messages_flash)): ?>
    <?php foreach ($messages_flash as $msg): ?>
      <div class="alert alert-<?= e($msg['type']) ?> alert-dismissible fade show alert-auto" role="alert">
        <?= e($msg['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
