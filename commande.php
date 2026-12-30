<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

$page_title = 'Finaliser la commande';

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

$utilisateur = current_user();
if ($utilisateur === null) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        http_response_code(403);
    }
    $_SESSION['redirect_after_login'] = 'commande.php';
    $page_title = 'Connexion requise pour commander';
    require_once __DIR__ . '/includes/header.php';
    ?>
    <section class="section">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-lg-8">
            <div class="card-soft p-4 p-lg-5 text-center">
              <div class="feature-icon mx-auto mb-3" style="width:68px;height:68px;font-size:1.9rem;"><i class="bi bi-person-lock"></i></div>
              <div class="section-kicker">Étape obligatoire</div>
              <h1 class="h2 fw-bold mb-3">Un compte est nécessaire pour valider votre commande</h1>
              <p class="text-muted mx-auto mb-4" style="max-width:560px;">
                Votre panier est conservé intact. Connectez-vous ou créez un compte pour renseigner votre adresse de livraison en RDC,
                consulter les frais et recevoir votre numéro de commande. Vous n'aurez pas à refaire vos achats.
              </p>
              <?php if (!empty($lignes)): ?>
                <div class="card-soft bg-light text-start p-3 mb-4">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold small">Votre panier en attente</span>
                    <a href="<?= url('panier.php') ?>" class="small">Modifier le panier</a>
                  </div>
                  <ul class="list-unstyled small mb-0 d-grid gap-1">
                    <?php foreach ($lignes as $ligne): ?>
                      <li class="d-flex justify-content-between">
                        <span><?= e($ligne['nom']) ?> <?php if ($ligne['taille'] !== ''): ?>· <?= e($ligne['taille']) ?><?php endif; ?> × <?= (int) $ligne['quantite'] ?></span>
                        <span class="fw-semibold"><?= e(format_prix($ligne['sous_total'])) ?></span>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                  <div class="summary-row mt-2 pt-2 border-top"><span class="fw-bold">Sous-total</span><span class="fw-bold"><?= e(format_prix($sousTotal)) ?></span></div>
                </div>
              <?php endif; ?>
              <div class="d-flex flex-wrap justify-content-center gap-3">
                <a href="<?= url('utilisateurs/connexion.php?retour=commande') ?>" class="btn btn-benito btn-lg"><i class="bi bi-box-arrow-in-right me-2"></i>Se connecter</a>
                <a href="<?= url('utilisateurs/inscription.php?retour=commande') ?>" class="btn btn-outline-benito btn-lg"><i class="bi bi-person-plus me-2"></i>Créer un compte</a>
              </div>
              <p class="small text-muted mt-4 mb-0"><a href="<?= url('panier.php') ?>"><i class="bi bi-arrow-left me-1"></i>Retour à mon panier</a></p>
            </div>
          </div>
        </div>
      </div>
    </section>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $nonce = (string) ($_POST['commande_nonce'] ?? '');
    if ($nonce === '' || empty($_SESSION['commande_nonce']) || !hash_equals($_SESSION['commande_nonce'], $nonce)) {
        if (!empty($_SESSION['derniere_commande_id'])) {
            $stmt = db()->prepare('SELECT numero_commande FROM commandes WHERE id = ? AND utilisateur_id = ? LIMIT 1');
            $stmt->execute([(int) $_SESSION['derniere_commande_id'], (int) $utilisateur['id']]);
            $numeroExistant = $stmt->fetchColumn();
            if ($numeroExistant) {
                redirect('confirmation.php?numero=' . urlencode((string) $numeroExistant));
            }
        }
        flash('warning', 'Cette demande de commande a déjà été traitée. Vérifiez votre panier avant de réessayer.');
        redirect('panier.php');
    }
}

if (empty($lignes)) {
    flash('warning', 'Votre panier est vide : ajoutez des articles avant de commander.');
    redirect('panier.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['commande_nonce'])) {
    $_SESSION['commande_nonce'] = bin2hex(random_bytes(16));
}

$erreurs = [];
$provinces = provinces_rdc();

$villesParProvince = [];
foreach (db()->query("SELECT province, ville FROM zones_livraison WHERE statut = 'actif' AND ville <> '' ORDER BY province, ville")->fetchAll() as $zone) {
    $villesParProvince[$zone['province']][] = $zone['ville'];
}
$villesJson = e(json_encode($villesParProvince, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG));

$donnees = [
    'nom_complet' => trim((string) ($_POST['nom_complet'] ?? ($utilisateur ? $utilisateur['prenom'] . ' ' . $utilisateur['nom'] : ''))),
    'email'       => trim((string) ($_POST['email'] ?? ($utilisateur['email'] ?? ''))),
    'telephone'   => trim((string) ($_POST['telephone'] ?? ($utilisateur['telephone'] ?? ''))),
    'province'    => trim((string) ($_POST['province'] ?? '')),
    'ville'       => trim((string) ($_POST['ville'] ?? ($utilisateur['ville'] ?? ''))),
    'commune_quartier' => trim((string) ($_POST['commune_quartier'] ?? '')),
    'adresse'     => trim((string) ($_POST['adresse'] ?? ($utilisateur['adresse'] ?? ''))),
    'reference_adresse' => trim((string) ($_POST['reference_adresse'] ?? '')),
    'notes'       => trim((string) ($_POST['notes'] ?? '')),
    'methode_paiement' => (string) ($_POST['methode_paiement'] ?? 'paiement_livraison_simule'),
];

$livraison = [
    'zone_id' => null,
    'frais' => 0.0,
    'statut' => 'a_confirmer',
    'message' => 'Sélectionnez une province et une ville pour estimer les frais de livraison.',
    'confirmation_requise' => true,
    'zone' => null,
];

if ($donnees['province'] !== '' && $donnees['ville'] !== '') {
    try {
        $livraison = calculer_frais_livraison(db(), $donnees['province'], $donnees['ville'], $donnees['commune_quartier']);
    } catch (Throwable $e) {
        error_log('commande devis livraison : ' . $e->getMessage());
        $livraison['message'] = 'Frais de livraison à confirmer par BENITO SPORT.';
    }
}

$frais = $sousTotal > 0 ? (float) $livraison['frais'] : 0.0;
$total = $sousTotal + $frais;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$panierValide) {
        $erreurs[] = 'Certains articles ne sont plus disponibles en quantité suffisante. Ajustez votre panier.';
    }
    if (!texte_valide($donnees['nom_complet'], 3, 160)) {
        $erreurs[] = 'Le nom du destinataire doit contenir entre 3 et 160 caractères.';
    }
    if (!valider_email($donnees['email'])) {
        $erreurs[] = 'Veuillez saisir une adresse e-mail valide.';
    }
    if (!texte_valide($donnees['telephone'], 6, 30)) {
        $erreurs[] = 'Le numéro de téléphone est invalide.';
    }
    if (!in_array($donnees['province'], $provinces, true)) {
        $erreurs[] = 'Veuillez sélectionner une province de la RDC.';
    }
    if (!texte_valide($donnees['ville'], 2, 120)) {
        $erreurs[] = 'La ville ou le territoire est invalide.';
    }
    if ($donnees['commune_quartier'] !== '' && !texte_valide($donnees['commune_quartier'], 2, 120)) {
        $erreurs[] = 'La commune ou le quartier est invalide.';
    }
    if (!texte_valide($donnees['adresse'], 5, 255)) {
        $erreurs[] = 'L\'adresse précise est invalide.';
    }
    if ($donnees['reference_adresse'] !== '' && !texte_valide($donnees['reference_adresse'], 3, 255)) {
        $erreurs[] = 'Le point de repère est invalide.';
    }
    if (mb_strlen($donnees['notes']) > 1000) {
        $erreurs[] = 'Les notes ne doivent pas dépasser 1000 caractères.';
    }
    $methodesAutorisees = ['paiement_livraison_simule', 'mpesa_simule', 'airtel_money_simule', 'orange_money_simule'];
    if (!in_array($donnees['methode_paiement'], $methodesAutorisees, true)) {
        $donnees['methode_paiement'] = 'paiement_livraison_simule';
    }

    // recalcul livraison côté serveur avant insertion
    try {
        $livraison = calculer_frais_livraison(db(), $donnees['province'], $donnees['ville'], $donnees['commune_quartier']);
        $frais = $sousTotal > 0 ? (float) $livraison['frais'] : 0.0;
        $total = $sousTotal + $frais;
    } catch (Throwable $e) {
        $erreurs[] = 'Impossible de calculer les frais de livraison pour le moment. Veuillez réessayer.';
    }

    if (empty($erreurs)) {
        unset($_SESSION['commande_nonce']);
        $pdo = db();
        try {
            $pdo->beginTransaction();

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
                if ($qte <= 0 || $qte > $stock) {
                    throw new RuntimeException('Stock insuffisant pour : ' . $l['nom']);
                }
                $prixBrut = (float) $l['prix'];
                $promo = ((float) $l['prix_promo'] > 0 && (float) $l['prix_promo'] < $prixBrut) ? (float) $l['prix_promo'] : null;
                $prixU = $promo ?? $prixBrut;
                $sousLigne = round($prixU * $qte, 2);
                $sousTotalTx += $sousLigne;
                $lignesPrep[] = [
                    'produit_id' => (int) $l['produit_id'],
                    'nom' => $l['nom'],
                    'prix' => $prixU,
                    'quantite' => $qte,
                    'taille' => $l['taille'],
                    'couleur' => $l['couleur'],
                    'sous_total' => $sousLigne,
                ];
            }

            $sousTotalTx = round($sousTotalTx, 2);
            $fraisTx = $sousTotalTx > 0 ? (float) $livraison['frais'] : 0.0;
            $totalTx = round($sousTotalTx + $fraisTx, 2);
            $fraisStatut = (string) $livraison['statut'];
            $zoneId = $livraison['zone_id'] !== null ? (int) $livraison['zone_id'] : null;

            do {
                $numero = generer_numero_commande();
                $check = $pdo->prepare('SELECT 1 FROM commandes WHERE numero_commande = ? LIMIT 1');
                $check->execute([$numero]);
            } while ($check->fetchColumn());

            $numeroSuivi = generer_numero_suivi($pdo);

            $stmt = $pdo->prepare(
                'INSERT INTO commandes
                    (numero_commande, numero_suivi, utilisateur_id, destinataire_nom, destinataire_telephone, nom_complet, email, telephone, adresse, reference_adresse, ville, commune_quartier, code_postal, pays, province, zone_livraison_id, sous_total, frais_livraison, frais_livraison_statut, total, statut, methode_paiement, paiement_statut, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $numero,
                $numeroSuivi,
                $utilisateur ? (int) $utilisateur['id'] : null,
                $donnees['nom_complet'],
                $donnees['telephone'],
                $donnees['nom_complet'],
                $donnees['email'],
                $donnees['telephone'],
                $donnees['adresse'],
                $donnees['reference_adresse'] !== '' ? $donnees['reference_adresse'] : null,
                $donnees['ville'],
                $donnees['commune_quartier'] !== '' ? $donnees['commune_quartier'] : null,
                null,
                'RD Congo',
                $donnees['province'],
                $zoneId,
                $sousTotalTx,
                $fraisTx,
                $fraisStatut,
                $totalTx,
                'en_attente',
                $donnees['methode_paiement'],
                'simule',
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

            $stmtPaiement = $pdo->prepare('INSERT INTO paiements (commande_id, methode, statut, reference, montant, notes) VALUES (?, ?, ?, ?, ?, ?)');
            $stmtPaiement->execute([
                $commandeId,
                $donnees['methode_paiement'],
                'simule',
                'SIM-' . $numero,
                $totalTx,
                'Paiement simulé (projet académique) - aucune transaction réelle.',
            ]);

            enregistrer_historique_statut($pdo, $commandeId, null, 'en_attente', 'Commande enregistrée. Paiement simulé.', $utilisateur ? (int) $utilisateur['id'] : null);
            if ($fraisStatut === 'a_confirmer') {
                enregistrer_historique_statut($pdo, $commandeId, 'en_attente', 'en_attente', 'Frais de livraison à confirmer par BENITO SPORT.', $utilisateur ? (int) $utilisateur['id'] : null);
            }

            $pdo->prepare('DELETE FROM panier WHERE cart_token = ?')->execute([cart_token()]);
            $pdo->commit();

            $_SESSION['derniere_commande_id'] = $commandeId;
            flash('success', 'Votre commande a bien été enregistrée. Numéro de suivi : ' . $numeroSuivi);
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
      <input type="hidden" name="commande_nonce" value="<?= e($_SESSION['commande_nonce']) ?>">
      <div class="row g-4">
        <div class="col-lg-7">
          <div class="card-soft p-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-truck me-2 text-benito"></i>Livraison nationale (RDC)</h5>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label" for="nom_complet">Nom du destinataire *</label>
                <input type="text" class="form-control" id="nom_complet" name="nom_complet" value="<?= e($donnees['nom_complet']) ?>" required maxlength="160">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="telephone">Téléphone du destinataire *</label>
                <input type="tel" class="form-control" id="telephone" name="telephone" value="<?= e($donnees['telephone']) ?>" required maxlength="30" placeholder="+243 …">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="email">E-mail *</label>
                <input type="email" class="form-control" id="email" name="email" value="<?= e($donnees['email']) ?>" required maxlength="190">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="province">Province *</label>
                <select class="form-select" id="province" name="province" required>
                  <option value="">Sélectionner une province</option>
                  <?php foreach ($provinces as $province): ?>
                    <option value="<?= e($province) ?>" <?= $donnees['province'] === $province ? 'selected' : '' ?>><?= e($province) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="ville">Ville / territoire *</label>
                <input type="text" class="form-control" id="ville" name="ville" value="<?= e($donnees['ville']) ?>" required maxlength="120" list="villes-suggestions" data-villes="<?= $villesJson ?>" placeholder="Ex. Kinshasa, Butembo, Goma, Lubumbashi">
                <datalist id="villes-suggestions">
                  <option value="Kinshasa"><option value="Butembo"><option value="Goma"><option value="Lubumbashi"><option value="Matadi"><option value="Mbuji-Mayi"><option value="Kisangani"><option value="Bukavu"><option value="Kananga"><option value="Kolwezi">
                </datalist>
                <div class="form-text">Suggestions issues des zones configurées. Vous pouvez saisir une autre ville : les frais resteront à confirmer.</div>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="commune_quartier">Commune / quartier</label>
                <input type="text" class="form-control" id="commune_quartier" name="commune_quartier" value="<?= e($donnees['commune_quartier']) ?>" maxlength="120" placeholder="Ex. Gombe, Vulamba, Himbi…">
              </div>
              <div class="col-12">
                <label class="form-label" for="adresse">Adresse précise *</label>
                <input type="text" class="form-control" id="adresse" name="adresse" value="<?= e($donnees['adresse']) ?>" required maxlength="255" placeholder="Avenue, numéro, quartier…">
              </div>
              <div class="col-12">
                <label class="form-label" for="reference_adresse">Point de repère</label>
                <input type="text" class="form-control" id="reference_adresse" name="reference_adresse" value="<?= e($donnees['reference_adresse']) ?>" maxlength="255" placeholder="Près de…, bâtiment…, école…">
              </div>
              <div class="col-12">
                <label class="form-label" for="notes">Notes de livraison</label>
                <textarea class="form-control" id="notes" name="notes" rows="3" maxlength="1000" placeholder="Instructions éventuelles (horaire, personne à contacter…)"><?= e($donnees['notes']) ?></textarea>
              </div>
            </div>

            <hr class="my-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-wallet2 me-2 text-benito"></i>Paiement (simulation)</h5>
            <div class="d-grid gap-2">
              <?php
              $methodes = [
                'paiement_livraison_simule' => ['Paiement à la livraison (simulation)', 'Aucun débit réel. Le paiement est confirmé à la livraison.'],
                'mpesa_simule' => ['M-Pesa (simulation)', 'Préparé pour intégration future. Aucune transaction réelle.'],
                'airtel_money_simule' => ['Airtel Money (simulation)', 'Préparé pour intégration future. Aucune transaction réelle.'],
                'orange_money_simule' => ['Orange Money (simulation)', 'Préparé pour intégration future. Aucune transaction réelle.'],
              ];
              foreach ($methodes as $val => $meta): ?>
                <label class="form-check card-soft p-3 m-0">
                  <input class="form-check-input" type="radio" name="methode_paiement" value="<?= e($val) ?>" <?= $donnees['methode_paiement'] === $val ? 'checked' : '' ?>>
                  <span class="form-check-label">
                    <strong><?= e($meta[0]) ?></strong>
                    <span class="d-block small text-muted"><?= e($meta[1]) ?></span>
                  </span>
                </label>
              <?php endforeach; ?>
            </div>
            <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>Projet académique : les paiements mobiles sont simulés (aucun prestataire connecté).</p>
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
            <div class="summary-row">
              <span>Livraison</span>
              <span>
                <?php if ($livraison['statut'] === 'a_confirmer'): ?>
                  <span class="text-warning fw-semibold">À confirmer</span>
                <?php else: ?>
                  <?= e(format_prix($frais)) ?>
                <?php endif; ?>
              </span>
            </div>
            <div class="small mt-1 <?= $livraison['statut'] === 'a_confirmer' ? 'text-warning' : 'text-muted' ?>">
              <i class="bi bi-geo-alt me-1"></i><?= e($livraison['message']) ?>
            </div>
            <hr>
            <div class="summary-row align-items-center">
              <span class="fw-bold">Total</span>
              <span class="summary-total"><?= e(format_prix($total)) ?></span>
            </div>
            <?php if ($livraison['statut'] === 'a_confirmer' && $sousTotal > 0): ?>
              <div class="alert alert-warning small mt-3 mb-0">Les frais de livraison seront confirmés par BENITO SPORT avant expédition. Le total affiché n'inclut pas de frais inconnus.</div>
            <?php endif; ?>

            <button type="submit" class="btn btn-benito btn-lg w-100 mt-3" <?= $panierValide ? '' : 'disabled' ?>>
              <i class="bi bi-check2-circle me-2"></i>Confirmer la commande
            </button>
            <a href="<?= url('panier.php') ?>" class="btn btn-outline-benito w-100 mt-2">Retour au panier</a>
            <p class="small text-muted mt-3 mb-0"><i class="bi bi-shield-lock me-1"></i>Total et stock vérifiés côté serveur. Un numéro de suivi sera généré après confirmation.</p>
          </div>
        </div>
      </div>
    </form>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
