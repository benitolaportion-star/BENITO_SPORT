<?php declare(strict_types=1); ?>
</main>

<footer class="site-footer mt-5">
  <div class="container py-5">
    <div class="row g-4">
      <div class="col-lg-4">
        <div class="d-flex align-items-center gap-2 mb-3">
          <span class="brand-mark">BS</span>
          <span class="d-flex flex-column">
            <span class="brand-name">BENITO <span>SPORT</span></span>
            <span class="brand-sub">KINSHASA · RDC</span>
          </span>
        </div>
        <p class="small mb-3">Catalogue en ligne d'équipements pour le football, le basketball, la course et le fitness. Les commandes, les frais de livraison et les paiements sont gérés dans le cadre de ce projet académique.</p>
        <a href="<?= url('suivi.php') ?>" class="btn btn-outline-light btn-sm"><i class="bi bi-geo-alt me-1"></i>Suivre ma commande</a>
      </div>
      <div class="col-6 col-lg-2">
        <h6 class="mb-3">Boutique</h6>
        <ul class="list-unstyled small d-grid gap-2">
          <li><a href="<?= url('produits.php') ?>">Tous les produits</a></li>
          <li><a href="<?= url('produits.php?tri=nouveautes') ?>">Nouveautés</a></li>
          <li><a href="<?= url('produits.php?tri=promo') ?>">Promotions</a></li>
          <li><a href="<?= url('panier.php') ?>">Mon panier</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-2">
        <h6 class="mb-3">Mon compte</h6>
        <ul class="list-unstyled small d-grid gap-2">
          <li><a href="<?= url('utilisateurs/connexion.php') ?>">Connexion</a></li>
          <li><a href="<?= url('utilisateurs/inscription.php') ?>">Créer un compte</a></li>
          <li><a href="<?= url('utilisateurs/historique.php') ?>">Mes commandes</a></li>
          <li><a href="<?= url('utilisateurs/profil.php') ?>">Mon profil</a></li>
        </ul>
      </div>
      <div class="col-lg-4">
        <h6 class="mb-3">Livraison en RDC</h6>
        <ul class="list-unstyled small d-grid gap-2">
          <li><i class="bi bi-map me-2 text-benito"></i>Choix de la province, de la ville et de l'adresse précise</li>
          <li><i class="bi bi-calculator me-2 text-benito"></i>Frais affichés selon la zone configurée, sinon à confirmer</li>
          <li><i class="bi bi-cash-coin me-2 text-benito"></i>Paiement simulé : aucun débit bancaire réel</li>
        </ul>
      </div>
    </div>
  </div>
  <div class="footer-bottom">
    <div class="container py-3 d-flex flex-column flex-md-row justify-content-between gap-2 align-items-center">
      <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> — Boutique académique, paiement simulé.</span>
      <span class="footer-pay"><i class="bi bi-shield-lock text-benito"></i> Commande sécurisée par session</span>
    </div>
  </div>
</footer>

<script src="<?= asset('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>
