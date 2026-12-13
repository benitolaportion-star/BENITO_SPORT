<?php
/**
 * BENITO SPORT - Supprimer un produit (admin)
 * Action destructive : méthode POST + CSRF obligatoires.
 */

declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    redirect('admin/produits.php');
}

csrf_verifier();
$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    flash('danger', 'Produit invalide.');
    redirect('admin/produits.php');
}

try {
    $stmt = db()->prepare('SELECT id, nom, image FROM produits WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $produit = $stmt->fetch();

    if (!$produit) {
        flash('danger', 'Produit introuvable.');
        redirect('admin/produits.php');
    }

    $stmt = db()->prepare('DELETE FROM produits WHERE id = ?');
    $stmt->execute([$id]);

    supprimer_image_produit($produit['image']);
    flash('success', 'Le produit « ' . $produit['nom'] . ' » a été supprimé.');
} catch (Throwable $e) {
    error_log('supprimer produit : ' . $e->getMessage());
    flash('danger', 'Impossible de supprimer ce produit (il est peut-être référencé).');
}

redirect('admin/produits.php');
