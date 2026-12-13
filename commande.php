<?php
/**
 * BENITO SPORT - Tunnel de commande (simulation)
 * ---------------------------------------------------------------
 * Affiche le récapitulatif du panier et collecte les informations de
 * livraison. La validation enregistre la commande, ses lignes et la
 * décrémentation du stock dans UNE SEULE transaction SQL.
 */

declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

$page_title = 'Passer la commande';

/* ---------------------------------------------------------------
 * 1. Chargement du panier (lecture affichage)
 * --------------------------------------------------------------- */
$lignes = [];
$sousTotal = 0.0;
$panierValide = true;

try {
    if (isset($_SESSION['cart_token'])) {
        $stmt = db()->prepare(
            'SELECT pa.id, pa.quantite, pa.taille, pa.couleur, p.id AS produit_id, p.nom, p.slug,
                    p.image, p.prix, p.prix_promo, p.stock, p.statut
             FROM panier pa JOIN produits p ON p.id = pa.produit_id
             WHERE pa.cart_token = ? ORDER BY pa.id'
        );
        $stmt->execute([$_SESSION['cart_token']]);
        $lignes = $stmt->fetchAll();
    }
} catch (Throwable $e) {
    error_log('commande chargement : ' . $e->getMessage());
}

foreach ($lignes as &$ligne) {
    $prixBrut = (float) $ligne['prix'];
    $promo = ((float) $ligne['prix_promo'] > 0 && (float) $ligne['prix_promo'] < $prixBrut) ? (float) $ligne['prix_promo'] : null;
    $ligne['prix_unitaire'] = $promo ?? $prixBrut;
    $ligne['sous_total'] = $ligne['prix_unitaire'] * (int) $ligne['quantite'];
    $sousTotal += $ligne['sous_total'];
    if ($ligne['statut'] !== 'actif' || (int) $ligne['stock'] < (int) $ligne['quantite']) {
        $panierValide = false;
    }
}
unset($ligne);

$frais = $sousTotal > 0 ? (float) FRAIS_LIVRAISON : 0.0;
$total = $sousTotal + $frais;

if (empty($lignes)) {
    flash('warning', 'Votre panier est vide : ajoutez des articles avant de commander.');
    redirect('panier.php');
}

/* ---------------------------------------------------------------
 * 2. Traitement du formulaire
 * --------------------------------------------------------------- */
$erreurs = [];
$utilisateur = current_user();

$donnees = [
    'nom_complet' => trim((string) ($_POST['nom_complet'] ?? ($utilisateur ? $utilisateur['prenom'] . ' ' . $utilisateur['nom'] : ''))),
    'email'       => trim((string) ($_POST['email'] ?? ($utilisateur['email'] ?? ''))),
    'telephone'   => trim((string) ($_POST['telephone'] ?? ($utilisateur['telephone'] ?? ''))),
    'adresse'     => trim((string) ($_POST['adresse'] ?? ($utilisateur['adresse'] ?? ''))),
    'ville'       => trim((string) ($_POST['ville'] ?? ($utilisateur['ville'] ?? ''))),
    'code_postal' => trim((string) ($_POST['code_postal'] ?? ($utilisateur['code_postal'] ?? ''))),
    'pays'        => trim((string) ($_POST['pays'] ?? 'RD Congo')),
    'notes'       => trim((string) ($_POST['notes'] ?? '')),
    'methode_paiement' => (string) ($_POST['methode_paiement'] ?? 'paiement_livraison'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();

    if (!$panierValide) {
        $erreurs[] = 'Certains articles ne sont plus disponibles en quantité suffisante. Ajustez votre panier.';
    }

    if (!texte_valide($donnees['nom_complet'], 3, 160)) {
        $erreurs[] = 'Le nom complet doit contenir entre 3 et 160 caractères.';
    }
    if (!valider_email($donnees['email'])) {
        $erreurs[] = 'Veuillez saisir une adresse e-mail valide.';
    }
    if (!texte_valide($donnees['telephone'], 6, 30)) {
        $erreurs[] = 'Le numéro de téléphone est invalide.';
    }
    if (!texte_valide($donnees['adresse'], 5, 255)) {
        $erreurs[] = 'L\'adresse de livraison est invalide.';
    }
    if (!texte_valide($donnees['ville'], 2, 100)) {
        $erreurs[] = 'La ville est invalide.';
    }
    if ($donnees['code_postal'] !== '' && !texte_valide($donnees['code_postal'], 2, 20)) {
        $erreurs[] = 'Le code postal est invalide.';
    }
    if (!texte_valide($donnees['pays'], 2, 100)) {
        $erreurs[] = 'Le pays est invalide.';
    }
    if (mb_strlen($donnees['notes']) > 1000) {
        $erreurs[] = 'Les notes ne doivent pas dépasser 1000 caractères.';
    }
    if (!in_array($donnees['methode_paiement'], ['paiement_livraison'], true)) {
        $donnees['methode_paiement'] = 'paiement_livraison';
    }

    if (empty($erreurs)) {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            // Verrouille les lignes du panier et relit le stock réel.
            $stmt = $pdo->prepare(
                'SELECT pa.id AS ligne_id, pa.produit_id, pa.quantite, pa.taille, pa.couleur,
                        p.nom, p.prix, p.prix_promo, p.stock, p.statut
                 FROM panier pa JOIN produits p ON p.id = pa.produit_id
                 WHERE pa.cart_token = ? FOR UPDATE'
            );
            $stmt->execute([cart_token()]);
            $lignesTx = $stmt->fetchAll();

            if (empty($lignesTx)) {
                throw new RuntimeException('Panier vide.');
            }

            $sousTotalTx = 0.0;
            $lignesPrep = [];
            foreach ($lignesTx as $l) {
                if ($l['statut'] !== 'actif') {
                    throw new RuntimeException('Produit indisponible : ' . $l['nom']);
                }
                $stock = (int) $l['stock'];
                $qte = (int) $l['quantite'];
                if ($qte <= 0) {
                    throw new RuntimeException('Quantité invalide pour : ' . $l['nom']);
                }
                if ($qte > $stock) {
                    throw new RuntimeException('Stock insuffisant pour : ' . $l['nom']);
                }
                $prixBrut = (float) $l['prix'];
                $promo = ((float) $l['prix_promo'] > 0 && (float) $l['prix_promo'] < $prixBrut) ? (float) $l['prix_promo'] : null;
                $prixU = $promo ?? $prixBrut;
                $sousLigne = round($prixU * $qte, 2);
                $sousTotalTx += $sousLigne;
                $lignesPrep[] = [
                    'produit_id' => (int) $l['produit_id'],
                    'nom'        => $l['nom'],
                    'prix'       => $prixU,
                    'quantite'   => $qte,
                    'taille'     => $l['taille'],
                    'couleur'    => $l['couleur'],
                    'sous_total' => $sousLigne,
                ];
            }

            $sousTotalTx = round($sousTotalTx, 2);
            $fraisTx = $sousTotalTx > 0 ? (float) FRAIS_LIVRAISON : 0.0;
            $totalTx = round($sousTotalTx + $fraisTx, 2);

            // Numéro de commande unique.
            do {
                $numero = generer_numero_commande();
                $check = $pdo->prepare('SELECT 1 FROM commandes WHERE numero_commande = ? LIMIT 1');
                $check->execute([$numero]);
            } while ($check->fetchColumn());

            $stmt = $pdo->prepare(
                'INSERT INTO commandes
                    (numero_commande, utilisateur_id, nom_complet, email, telephone, adresse, ville,
                     code_postal, pays, sous_total, frais_livraison, total, statut, methode_paiement, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $numero,
                $utilisateur ? (int) $utilisateur['id'] : null,
                $donnees['nom_complet'],
                $donnees['email'],
                $donnees['telephone'],
                $donnees['adresse'],
                $donnees['ville'],
                $donnees['code_postal'] !== '' ? $donnees['code_postal'] : null,
                $donnees['pays'],
                $sousTotalTx,
                $fraisTx,
                $totalTx,
                'en_attente',
                $donnees['methode_paiement'],
                $donnees['notes'] !== '' ? $donnees['notes'] : null,
            ]);
            $commandeId = (int) $pdo->lastInsertId();

            $insDetail = $pdo->prepare(
                'INSERT INTO details_commande
                    (commande_id, produit_id, nom_produit, prix_unitaire, quantite, taille, couleur, sous_total)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $majStock = $pdo->prepare('UPDATE produits SET stock = stock - ? WHERE id = ? AND stock >= ?');

            foreach ($lignesPrep as $l) {
                $insDetail->execute([
                    $commandeId, $l['produit_id'], $l['nom'], $l['prix'], $l['quantite'],
                    $l['taille'] !== '' ? $l['taille'] : null,
                    $l['couleur'] !== '' ? $l['couleur'] : null,
                    $l['sous_total'],
                ]);
                $majStock->execute([$l['quantite'], $l['produit_id'], $l['quantite']]);
                if ($majStock->rowCount() !== 1) {
                    throw new RuntimeException('Stock insuffisant détecté au moment de valider : ' . $l['nom']);
                }
            }

            $pdo->prepare('DELETE FROM panier WHERE cart_token = ?')->execute([cart_token()]);
            $pdo->commit();

            $_SESSION['derniere_commande_id'] = $commandeId;
            flash('success', 'Votre commande a bien été enregistrée. Merci pour votre confiance !');
            redirect('confirmation.php?numero=' . urlencode($numero));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('commande validation : ' . $e->getMessage());
            $erreurs[] = 'La commande n\'a pas pu être enregistrée. Vérifiez la disponibilité des articles et réessayez.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-head py-5">
  <div class="container">
    <nav class="breadcrumb-benito mb-2" aria-label="Fil d'Ariane">
      <a href="<?= url('index.php') ?>">Accueil</a><span class="sep">/</span>
      <a href="<?= url('panier.php') ?>">Panier</a><span class="sep">/</span>
      <span>Commande</span>
    </nav>
    <h1 class="mb-0">Finaliser ma commande</h1>
  </div>
</section>

<section class="section">
  <div class="container">
    <?php if (!empty($erreurs)): ?>
      <div class="alert alert-danger">
        <h6 class="fw-bold mb-2"><i class="bi bi-exclamation-triangle me-2"></i>Veuillez corriger les points suivants :</h6>
        <ul class="mb-0"><?php foreach ($erreurs as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>

    <?php if (!$panierValide): ?>
      <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>Votre panier contient un article indisponible. <a href="<?= url('panier.php') ?>">Corriger le panier</a>.</div>
    <?php endif; ?>

    <form method="post" action="<?= url('commande.php') ?>" novalidate>
      <?= csrf_field() ?>
      <div class="row g-4">
        <div class="col-lg-7">
          <div class="card-soft p-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-truck me-2 text-benito"></i>Informations de livraison</h5>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label" for="nom_complet">Nom complet *</label>
                <input type="text" class="form-control" id="nom_complet" name="nom_complet" value="<?= e($donnees['nom_complet']) ?>" required maxlength="160">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="email">E-mail *</label>
                <input type="email" class="form-control" id="email" name="email" value="<?= e($donnees['email']) ?>" required maxlength="190">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="telephone">Téléphone *</label>
                <input type="tel" class="form-control" id="telephone" name="telephone" value="<?= e($donnees['telephone']) ?>" required maxlength="30" placeholder="+243 …">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="ville">Ville *</label>
                <input type="text" class="form-control" id="ville" name="ville" value="<?= e($donnees['ville']) ?>" required maxlength="100">
              </div>
              <div class="col-12">
                <label class="form-label" for="adresse">Adresse de livraison *</label>
                <input type="text" class="form-control" id="adresse" name="adresse" value="<?= e($donnees['adresse']) ?>" required maxlength="255">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="code_postal">Code postal</label>
                <input type="text" class="form-control" id="code_postal" name="code_postal" value="<?= e($donnees['code_postal']) ?>" maxlength="20">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="pays">Pays *</label>
                <input type="text" class="form-control" id="pays" name="pays" value="<?= e($donnees['pays']) ?>" required maxlength="100">
              </div>
              <div class="col-12">
                <label class="form-label" for="notes">Notes de livraison</label>
                <textarea class="form-control" id="notes" name="notes" rows="3" maxlength="1000" placeholder="Instructions éventuelles (étage, repère, horaire…)"><?= e($donnees['notes']) ?></textarea>
              </div>
            </div>

            <hr class="my-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-cash-coin me-2 text-benito"></i>Paiement</h5>
            <div class="form-check card-soft p-3">
              <input class="form-check-input" type="radio" name="methode_paiement" id="paiement_livraison" value="paiement_livraison" checked>
              <label class="form-check-label w-100" for="paiement_livraison">
                <strong>Paiement à la livraison (simulation)</strong>
                <span class="d-block small text-muted">Aucun paiement bancaire réel. La commande est simulée dans le cadre académique du projet.</span>
              </label>
            </div>
          </div>
        </div>

        <div class="col-lg-5">
          <div class="card-soft p-4 sticky-summary">
            <h5 class="fw-bold mb-3">Votre commande</h5>
            <?php foreach ($lignes as $ligne): ?>
              <div class="d-flex justify-content-between align-items-start gap-2 py-2 border-bottom">
                <div class="small">
                  <span class="fw-semibold"><?= e($ligne['nom']) ?></span>
                  <span class="text-muted d-block"><?= (int) $ligne['quantite'] ?> × <?= e(format_prix($ligne['prix_unitaire'])) ?>
                    <?php if ($ligne['taille'] !== ''): ?> · Taille <?= e($ligne['taille']) ?><?php endif; ?>
                    <?php if ($ligne['couleur'] !== ''): ?> · <?= e($ligne['couleur']) ?><?php endif; ?>
                  </span>
                </div>
                <span class="fw-semibold small text-nowrap"><?= e(format_prix($ligne['sous_total'])) ?></span>
              </div>
            <?php endforeach; ?>
            <div class="summary-row mt-3"><span>Sous-total</span><span><?= e(format_prix($sousTotal)) ?></span></div>
            <div class="summary-row"><span>Livraison</span><span><?= e(format_prix($frais)) ?></span></div>
            <hr>
            <div class="summary-row align-items-center"><span class="fw-bold">Total</span><span class="summary-total"><?= e(format_prix($total)) ?></span></div>
            <button type="submit" class="btn btn-benito btn-lg w-100 mt-3" <?= $panierValide ? '' : 'disabled' ?>>
              <i class="bi bi-check2-circle me-2"></i>Confirmer la commande
            </button>
            <a href="<?= url('panier.php') ?>" class="btn btn-outline-benito w-100 mt-2">Retour au panier</a>
            <p class="small text-muted mt-3 mb-0"><i class="bi bi-shield-lock me-1"></i>Le total et le stock sont vérifiés une dernière fois sur le serveur au moment de la validation.</p>
          </div>
        </div>
      </div>
    </form>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
