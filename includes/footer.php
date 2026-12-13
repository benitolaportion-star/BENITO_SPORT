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
        <p class="small mb-3">Votre destination pour l'équipement sportif à Kinshasa : chaussures, maillots, ballons, fitness, accessoires et basketball. Qualité, conseil et livraison.</p>
        <div class="d-flex gap-2">
          <a href="#" class="btn btn-outline-light btn-sm rounded-circle" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
          <a href="#" class="btn btn-outline-light btn-sm rounded-circle" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
          <a href="#" class="btn btn-outline-light btn-sm rounded-circle" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
        </div>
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
          <li><a href="<?= url('utilisateurs/inscription.php') ?>">Inscription</a></li>
          <li><a href="<?= url('utilisateurs/historique.php') ?>">Mes commandes</a></li>
          <li><a href="<?= url('utilisateurs/profil.php') ?>">Mon profil</a></li>
        </ul>
      </div>
      <div class="col-lg-4">
        <h6 class="mb-3">Contact</h6>
        <ul class="list-unstyled small d-grid gap-2">
          <li><i class="bi bi-geo-alt me-2 text-benito"></i>Avenue du Sport 1, Kinshasa, RDC</li>
          <li><i class="bi bi-telephone me-2 text-benito"></i><a href="tel:+243810000001">+243 810 000 001</a></li>
          <li><i class="bi bi-envelope me-2 text-benito"></i><a href="mailto:contact@benito-sport.cd">contact@benito-sport.cd</a></li>
          <li><i class="bi bi-clock me-2 text-benito"></i>Lun – Sam : 08h00 – 18h00</li>
        </ul>
      </div>
    </div>
  </div>
  <div class="footer-bottom">
    <div class="container py-3 d-flex flex-column flex-md-row justify-content-between gap-2 align-items-center">
      <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> — Projet académique. Paiement simulé, aucun débit réel.</span>
      <span class="footer-pay"><i class="bi bi-cash-coin text-benito"></i> Paiement à la livraison</span>
    </div>
  </div>
</footer>

<script src="<?= asset('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>
