<?php
/**
 * BENITO SPORT - Modifier un produit (admin)
 */

declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_admin();

$page_title = 'Modifier un produit';
$admin_active = 'produits';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM produits WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$produit = $stmt->fetch();

if (!$produit) {
    flash('danger', 'Produit introuvable.');
    redirect('admin/produits.php');
}

$categories = db()->query('SELECT id, nom FROM categories ORDER BY nom')->fetchAll();
$form_erreurs = [];
$form_donnees = [
    'nom' => $produit['nom'], 'categorie_id' => (string) $produit['categorie_id'], 'description' => $produit['description'],
    'prix' => $produit['prix'], 'prix_promo' => $produit['prix_promo'] ?? '', 'stock' => (string) $produit['stock'],
    'marque' => $produit['marque'] ?? '', 'taille' => $produit['taille'] ?? '', 'couleur' => $produit['couleur'] ?? '',
    'statut' => $produit['statut'], 'vedette' => (string) $produit['vedette'],
];
$form_image_actuelle = $produit['image'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $form_donnees = [
        'nom' => trim((string) ($_POST['nom'] ?? '')),
        'categorie_id' => (string) ($_POST['categorie_id'] ?? ''),
        'description' => trim((string) ($_POST['description'] ?? '')),
        'prix' => trim((string) ($_POST['prix'] ?? '')),
        'prix_promo' => trim((string) ($_POST['prix_promo'] ?? '')),
        'stock' => trim((string) ($_POST['stock'] ?? '0')),
        'marque' => trim((string) ($_POST['marque'] ?? '')),
        'taille' => trim((string) ($_POST['taille'] ?? '')),
        'couleur' => trim((string) ($_POST['couleur'] ?? '')),
        'statut' => (string) ($_POST['statut'] ?? 'actif'),
        'vedette' => isset($_POST['vedette']) ? '1' : '0',
    ];

    if (!texte_valide($form_donnees['nom'], 2, 150)) $form_erreurs[] = 'Le nom doit contenir entre 2 et 150 caractères.';
    if (!entier_valide($form_donnees['categorie_id'], 1)) {
        $form_erreurs[] = 'Catégorie invalide.';
    } else {
        $c = db()->prepare('SELECT 1 FROM categories WHERE id = ?');
        $c->execute([(int) $form_donnees['categorie_id']]);
        if (!$c->fetchColumn()) $form_erreurs[] = 'La catégorie sélectionnée n\'existe pas.';
    }
    if (!texte_valide($form_donnees['description'], 10, 5000)) $form_erreurs[] = 'La description doit contenir au moins 10 caractères.';
    if (!prix_valide($form_donnees['prix'])) $form_erreurs[] = 'Prix de base invalide.';
    if ($form_donnees['prix_promo'] !== '' && !prix_valide($form_donnees['prix_promo'])) $form_erreurs[] = 'Prix promo invalide.';
    if ($form_donnees['prix_promo'] !== '' && (float) $form_donnees['prix_promo'] >= (float) $form_donnees['prix']) {
        $form_erreurs[] = 'Le prix promo doit être inférieur au prix de base.';
    }
    if (!entier_valide($form_donnees['stock'], 0)) $form_erreurs[] = 'Stock invalide.';
    if (!in_array($form_donnees['statut'], ['actif', 'inactif'], true)) $form_donnees['statut'] = 'actif';

    $nouvelleImage = null;
    if (empty($form_erreurs)) {
        try {
            $nouvelleImage = traiter_upload_image($_FILES['image'] ?? null);
        } catch (RuntimeException $e) {
            $form_erreurs[] = $e->getMessage();
        }
    }

    if (empty($form_erreurs)) {
        try {
            $imageFinale = $nouvelleImage ?? $produit['image'];

            $base = slugify($form_donnees['nom']);
            if ($base === '') $base = 'produit';
            $slug = $base;
            $i = 2;
            $chk = db()->prepare('SELECT 1 FROM produits WHERE slug = ? AND id <> ?');
            while (true) {
                $chk->execute([$slug, $id]);
                if (!$chk->fetchColumn()) break;
                $slug = $base . '-' . $i++;
                if ($i > 999) { $slug = $base . '-' . bin2hex(random_bytes(3)); break; }
            }

            $stmt = db()->prepare(
                'UPDATE produits SET categorie_id = ?, nom = ?, slug = ?, description = ?, prix = ?, prix_promo = ?,
                    image = ?, marque = ?, taille = ?, couleur = ?, stock = ?, statut = ?, vedette = ? WHERE id = ?'
            );
            $stmt->execute([
                (int) $form_donnees['categorie_id'],
                $form_donnees['nom'],
                $slug,
                $form_donnees['description'],
                (float) $form_donnees['prix'],
                $form_donnees['prix_promo'] !== '' ? (float) $form_donnees['prix_promo'] : null,
                $imageFinale,
                $form_donnees['marque'] !== '' ? $form_donnees['marque'] : null,
                $form_donnees['taille'] !== '' ? $form_donnees['taille'] : null,
                $form_donnees['couleur'] !== '' ? $form_donnees['couleur'] : null,
                (int) $form_donnees['stock'],
                $form_donnees['statut'],
                $form_donnees['vedette'] === '1' ? 1 : 0,
                $id,
            ]);

            if ($nouvelleImage && $produit['image'] !== $nouvelleImage) {
                supprimer_image_produit($produit['image']);
            }

            flash('success', 'Le produit a été mis à jour.');
            redirect('admin/produits.php');
        } catch (Throwable $e) {
            if ($nouvelleImage) supprimer_image_produit($nouvelleImage);
            error_log('modifier produit : ' . $e->getMessage());
            $form_erreurs[] = 'Impossible de mettre à jour le produit.';
        }
    }
}

$form_action = url('admin/modifier-produit.php?id=' . $id);
$form_bouton = 'Enregistrer les modifications';
require __DIR__ . '/includes/admin_header.php';
?>
<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
  <a href="<?= url('admin/produits.php') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Retour aux produits</a>
  <a href="<?= url('detail-produit.php?slug=' . urlencode($produit['slug'])) ?>" class="btn btn-sm btn-outline-benito">Voir sur le site <i class="bi bi-box-arrow-up-right ms-1"></i></a>
</div>
<?php require __DIR__ . '/includes/formulaire_produit.php'; ?>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>
