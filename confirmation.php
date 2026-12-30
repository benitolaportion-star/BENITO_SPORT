<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

require_login();

$numero = trim((string) ($_GET['numero'] ?? ''));
$commande = null;
$details = [];
$historique = [];

if ($numero !== '') {
    try {
        $stmt = db()->prepare('SELECT * FROM commandes WHERE numero_commande = ? LIMIT 1');
        $stmt->execute([$numero]);
        $commande = $stmt->fetch() ?: null;

        if ($commande) {
            $utilisateur = current_user();
            $autorise = is_admin()
                || (!empty($_SESSION['derniere_commande_id']) && (int) $_SESSION['derniere_commande_id'] === (int) $commande['id'])
                || ($utilisateur !== null && $commande['utilisateur_id'] !== null && (int) $commande['utilisateur_id'] === (int) $utilisateur['id']);

            if (!$autorise) {
                $commande = null;
                http_response_code(403);
            } else {
                $stmt = db()->prepare('SELECT * FROM details_commande WHERE commande_id = ? ORDER BY id');
                $stmt->execute([(int) $commande['id']]);
                $details = $stmt->fetchAll();
                $stmt = db()->prepare('SELECT * FROM commande_statuts_historique WHERE commande_id = ? ORDER BY created_at ASC, id ASC');
                $stmt->execute([(int) $commande['id']]);
                $historique = $stmt->fetchAll();
            }
        } else {
            http_response_code(404);
        }
    } catch (Throwable $e) {
        error_log('confirmation : ' . $e->getMessage());
    }
}

$page_title = $commande ? 'Commande confirmée' : 'Commande introuvable';
require_once __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container">
    <?php if (!$commande): ?>
      <div class="empty-state card-soft">
        <i class="bi bi-receipt d-block mb-3"></i>
        <h4 class="fw-bold">Commande introuvable ou accès refusé</h4>
        <p>Vérifiez le numéro de commande ou connectez-vous avec le compte utilisé lors de l'achat.</p>
        <div class="d-flex gap-2 justify-content-center flex-wrap">
          <a href="<?= url('produits.php') ?>" class="btn btn-benito">Retour à la boutique</a>
          <a href="<?= url('utilisateurs/historique.php') ?>" class="btn btn-outline-benito">Mes commandes</a>
        </div>
      </div>
    <?php else: ?>
      <div class="card-soft p-4 p-lg-5 auth-wrap text-center mb-4">
        <div class="feature-icon mx-auto mb-3" style="width:64px;height:64px;font-size:1.8rem;"><i class="bi bi-check2-circle"></i></div>
        <h1 class="h3 fw-bold mb-2">Merci, votre commande est enregistrée !</h1>
        <p class="text-muted mb-1">Numéro de commande : <span class="fw-bold text-dark"><?= e($commande['numero_commande']) ?></span></p>
        <p class="text-muted mb-2">Numéro de suivi :</p>
        <p class="fs-4 fw-bold text-benito mb-3"><?= e($commande['numero_suivi'] ?? '—') ?></p>
        <span class="badge bg-<?= e(badge_statut_commande($commande['statut'])) ?> badge-status"><?= e(libelle_statut_commande($commande['statut'])) ?></span>
        <p class="mt-3 mb-1"><a href="<?= url('suivi.php') ?>" class="btn btn-sm btn-outline-benito"><i class="bi bi-geo-alt me-1"></i>Suivre cette commande</a></p>
        <p class="text-muted mt-2 mb-0">Paiement simulé (projet académique) : aucune transaction bancaire réelle n'a été effectuée.</p>
      </div>

      <div class="row g-4">
        <div class="col-lg-7">
          <div class="card-soft p-4">
            <h5 class="fw-bold mb-3">Articles commandés</h5>
            <div class="table-responsive">
              <table class="table align-middle mb-0">
                <thead><tr><th>Article</th><th class="text-center">Qté</th><th class="text-end">Sous-total</th></tr></thead>
                <tbody>
                  <?php foreach ($details as $d): ?>
                    <tr>
                      <td>
                        <span class="fw-semibold"><?= e($d['nom_produit']) ?></span>
                        <span class="d-block small text-muted"><?= e(format_prix($d['prix_unitaire'])) ?>
                          <?php if ($d['taille']): ?> · Taille <?= e($d['taille']) ?><?php endif; ?>
                          <?php if ($d['couleur']): ?> · <?= e($d['couleur']) ?><?php endif; ?>
                        </span>
                      </td>
                      <td class="text-center"><?= (int) $d['quantite'] ?></td>
                      <td class="text-end fw-semibold"><?= e(format_prix($d['sous_total'])) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <div class="summary-row mt-3"><span>Sous-total</span><span><?= e(format_prix($commande['sous_total'])) ?></span></div>
            <div class="summary-row"><span>Livraison</span><span><?= ($commande['frais_livraison_statut'] ?? 'fixe') === 'a_confirmer' && (float)$commande['frais_livraison'] <= 0 ? '<span class="text-warning">À confirmer</span>' : e(format_prix($commande['frais_livraison'])) ?></span></div>
            <?php if (($commande['frais_livraison_statut'] ?? '') === 'a_confirmer'): ?>
              <div class="small text-warning">Frais de livraison à confirmer par BENITO SPORT.</div>
            <?php endif; ?>
            <hr>
            <div class="summary-row align-items-center"><span class="fw-bold">Total</span><span class="summary-total"><?= e(format_prix($commande['total'])) ?></span></div>
          </div>

          <div class="card-soft p-4 mt-4">
            <h5 class="fw-bold mb-3">Suivi de la commande</h5>
            <?php if (empty($historique)): ?>
              <p class="text-muted mb-0">Aucun historique disponible.</p>
            <?php else: ?>
              <ul class="list-unstyled mb-0 d-grid gap-2">
                <?php foreach ($historique as $h): ?>
                  <li class="small border-start border-3 ps-3">
                    <span class="fw-semibold"><?= e(libelle_statut_commande($h['nouveau_statut'])) ?></span>
                    <span class="text-muted"> — <?= e(date('d/m/Y H:i', strtotime($h['created_at']))) ?></span>
                    <?php if (!empty($h['commentaire'])): ?><div class="text-muted"><?= e($h['commentaire']) ?></div><?php endif; ?>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>

        <div class="col-lg-5">
          <div class="card-soft p-4">
            <h5 class="fw-bold mb-3">Livraison</h5>
            <ul class="list-unstyled small mb-0 d-grid gap-2">
              <li><strong>Destinataire :</strong> <?= e($commande['destinataire_nom'] ?: $commande['nom_complet']) ?></li>
              <li><strong>Téléphone :</strong> <?= e($commande['destinataire_telephone'] ?: $commande['telephone']) ?></li>
              <li><strong>E-mail :</strong> <?= e($commande['email']) ?></li>
              <li><strong>Province :</strong> <?= e($commande['province'] ?: '—') ?></li>
              <li><strong>Ville / territoire :</strong> <?= e($commande['ville']) ?></li>
              <li><strong>Commune / quartier :</strong> <?= e($commande['commune_quartier'] ?: '—') ?></li>
              <li><strong>Adresse :</strong> <?= e($commande['adresse']) ?></li>
              <li><strong>Point de repère :</strong> <?= e($commande['reference_adresse'] ?: '—') ?></li>
              <li><strong>Pays :</strong> <?= e($commande['pays']) ?></li>
              <li><strong>Paiement :</strong> <?= e(methode_paiement_libelle((string)$commande['methode_paiement'])) ?> (<?= e(statut_paiement_libelle((string)($commande['paiement_statut'] ?? 'simule'))) ?>)</li>
              <li><strong>Date :</strong> <?= e(date('d/m/Y H:i', strtotime($commande['created_at']))) ?></li>
            </ul>
            <?php if (!empty($commande['notes'])): ?>
              <hr><p class="small mb-0"><strong>Notes :</strong> <?= nl2br(e($commande['notes'])) ?></p>
            <?php endif; ?>
          </div>
          <div class="d-grid gap-2 mt-3">
            <a href="<?= url('produits.php') ?>" class="btn btn-benito">Continuer mes achats</a>
            <?php if (is_logged_in()): ?>
              <a href="<?= url('utilisateurs/historique.php') ?>" class="btn btn-outline-benito">Voir mes commandes</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
