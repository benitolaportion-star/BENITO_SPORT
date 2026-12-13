<?php
/**
 * BENITO SPORT - Ajouter un produit (admin)
 */

declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_admin();

$page_title = 'Ajouter un produit';
$admin_active = 'produits';

$categories = db()->query('SELECT id, nom FROM categories ORDER BY nom')->fetchAll();
$form_erreurs = [];
$form_donnees = [
    'nom' => '', 'categorie_id' => '', 'description' => '', 'prix' => '', 'prix_promo' => '',
    'stock' => '0', 'marque' => '', 'taille' => '', 'couleur' => '', 'statut' => 'actif', 'vedette' => '0',
];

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
        $stmt = db()->prepare('SELECT 1 FROM categories WHERE id = ?');
        $stmt->execute([(int) $form_donnees['categorie_id']]);
        if (!$stmt->fetchColumn()) $form_erreurs[] = 'La catégorie sélectionnée n\'existe pas.';
    }
    if (!texte_valide($form_donnees['description'], 10, 5000)) $form_erreurs[] = 'La description doit contenir au moins 10 caractères.';
    if (!prix_valide($form_donnees['prix'])) $form_erreurs[] = 'Prix de base invalide.';
    if ($form_donnees['prix_promo'] !== '' && !prix_valide($form_donnees['prix_promo'])) $form_erreurs[] = 'Prix promo invalide.';
    if ($form_donnees['prix_promo'] !== '' && (float) $form_donnees['prix_promo'] >= (float) $form_donnees['prix']) {
        $form_erreurs[] = 'Le prix promo doit être inférieur au prix de base.';
    }
    if (!entier_valide($form_donnees['stock'], 0)) $form_erreurs[] = 'Stock invalide.';
    if (!in_array($form_donnees['statut'], ['actif', 'inactif'], true)) $form_donnees['statut'] = 'actif';

    $image = null;
    if (empty($form_erreurs)) {
        try {
            $image = traiter_upload_image($_FILES['image'] ?? null);
        } catch (RuntimeException $e) {
            $form_erreurs[] = $e->getMessage();
        }
    }

    if (empty($form_erreurs)) {
        try {
            $base = slugify($form_donnees['nom']);
            if ($base === '') $base = 'produit';
            $slug = $base;
            $i = 2;
            $stmt = db()->prepare('SELECT 1 FROM produits WHERE slug = ?');
            while (true) {
                $stmt->execute([$slug]);
                if (!$stmt->fetchColumn()) break;
                $slug = $base . '-' . $i++;
                if ($i > 999) { $slug = $base . '-' . bin2hex(random_bytes(3)); break; }
            }

            $stmt = db()->prepare(
                'INSERT INTO produits (categorie_id, nom, slug, description, prix, prix_promo, image, marque, taille, couleur, stock, statut, vedette)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                (int) $form_donnees['categorie_id'],
                $form_donnees['nom'],
                $slug,
                $form_donnees['description'],
                (float) $form_donnees['prix'],
                $form_donnees['prix_promo'] !== '' ? (float) $form_donnees['prix_promo'] : null,
                $image,
                $form_donnees['marque'] !== '' ? $form_donnees['marque'] : null,
                $form_donnees['taille'] !== '' ? $form_donnees['taille'] : null,
                $form_donnees['couleur'] !== '' ? $form_donnees['couleur'] : null,
                (int) $form_donnees['stock'],
                $form_donnees['statut'],
                $form_donnees['vedette'] === '1' ? 1 : 0,
            ]);
            flash('success', 'Le produit « ' . $form_donnees['nom'] . ' » a été ajouté.');
            redirect('admin/produits.php');
        } catch (Throwable $e) {
            if ($image) supprimer_image_produit($image);
            error_log('ajouter produit : ' . $e->getMessage());
            $form_erreurs[] = 'Impossible d\'enregistrer le produit.';
        }
    }
}

$form_action = url('admin/ajouter-produit.php');
$form_bouton = 'Ajouter le produit';
$form_image_actuelle = null;
require __DIR__ . '/includes/admin_header.php';
?>
<div class="mb-3">
  <a href="<?= url('admin/produits.php') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Retour aux produits</a>
</div>
<?php require __DIR__ . '/includes/formulaire_produit.php'; ?>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>
