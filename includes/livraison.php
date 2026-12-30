<?php
/**
 * BENITO SPORT - Livraison RDC, suivi et paiements simulés.
 */

declare(strict_types=1);

function provinces_rdc(): array
{
    return [
        'Bas-Uele', 'Équateur', 'Haut-Katanga', 'Haut-Lomami', 'Haut-Uele', 'Ituri',
        'Kasaï', 'Kasaï-Central', 'Kasaï-Oriental', 'Kinshasa', 'Kongo-Central',
        'Kwango', 'Kwilu', 'Lomami', 'Lualaba', 'Mai-Ndombe', 'Maniema', 'Mongala',
        'Nord-Kivu', 'Nord-Ubangi', 'Sankuru', 'Sud-Kivu', 'Sud-Ubangi', 'Tanganyika',
        'Tshopo', 'Tshuapa',
    ];
}

function statuts_commande(): array
{
    return [
        'en_attente', 'confirmee', 'en_preparation', 'prete_expedition',
        'expediee', 'en_transit', 'en_cours_livraison', 'livree',
        'echec_livraison', 'annulee',
    ];
}

function libelle_statut_commande(string $statut): string
{
    return match ($statut) {
        'en_attente' => 'En attente',
        'confirmee' => 'Confirmée',
        'en_preparation' => 'En préparation',
        'prete_expedition' => 'Prête à expédier',
        'expediee' => 'Expédiée',
        'en_transit' => 'En transit',
        'en_cours_livraison' => 'En cours de livraison',
        'livree' => 'Livrée',
        'echec_livraison' => 'Échec de livraison',
        'annulee' => 'Annulée',
        default => ucfirst(str_replace('_', ' ', $statut)),
    };
}

function badge_statut_commande(string $statut): string
{
    return match ($statut) {
        'en_attente' => 'warning text-dark',
        'confirmee', 'en_preparation', 'prete_expedition' => 'info text-dark',
        'expediee', 'en_transit', 'en_cours_livraison' => 'primary',
        'livree' => 'success',
        'echec_livraison', 'annulee' => 'danger',
        default => 'secondary',
    };
}

function statut_paiement_libelle(string $statut): string
{
    return match ($statut) {
        'simule' => 'Simulé',
        'en_attente' => 'En attente',
        'confirme' => 'Confirmé',
        'echoue' => 'Échoué',
        default => ucfirst($statut),
    };
}

function methode_paiement_libelle(string $methode): string
{
    return match ($methode) {
        'paiement_livraison', 'paiement_livraison_simule' => 'Paiement à la livraison (simulation)',
        'mpesa_simule' => 'M-Pesa (simulation)',
        'airtel_money_simule' => 'Airtel Money (simulation)',
        'orange_money_simule' => 'Orange Money (simulation)',
        default => ucfirst(str_replace('_', ' ', $methode)),
    };
}

function normaliser_texte_destination(string $valeur): string
{
    $valeur = trim(mb_strtolower($valeur, 'UTF-8'));
    $remplacements = [
        'à'=>'a','â'=>'a','ä'=>'a','á'=>'a','ã'=>'a','ç'=>'c','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
        'î'=>'i','ï'=>'i','í'=>'i','ô'=>'o','ö'=>'o','ó'=>'o','ù'=>'u','û'=>'u','ü'=>'u','ú'=>'u',
        '’'=>"'",'`'=>"'",'´'=>"'",'\''=>""
    ];
    $valeur = strtr($valeur, $remplacements);
    $valeur = preg_replace('/\s+/', ' ', $valeur) ?? $valeur;
    return trim($valeur);
}

function trouver_zone_livraison(PDO $pdo, string $province, string $ville, string $commune = ''): ?array
{
    $provinceN = normaliser_texte_destination($province);
    $villeN = normaliser_texte_destination($ville);
    $communeN = normaliser_texte_destination($commune);

    $stmt = $pdo->query("SELECT * FROM zones_livraison WHERE statut = 'actif' ORDER BY (commune <> '') DESC, (ville <> '') DESC, province, ville, commune");
    $zones = $stmt->fetchAll();
    $meilleur = null;
    $scoreMeilleur = -1;
    foreach ($zones as $zone) {
        $zp = normaliser_texte_destination((string) $zone['province']);
        $zv = normaliser_texte_destination((string) $zone['ville']);
        $zc = normaliser_texte_destination((string) $zone['commune']);
        if ($zp !== $provinceN) {
            continue;
        }
        $score = 1; // province match
        if ($zv !== '') {
            if ($villeN === '' || $zv !== $villeN) {
                continue;
            }
            $score = 2;
        }
        if ($zc !== '') {
            if ($communeN === '' || $zc !== $communeN) {
                continue;
            }
            $score = 3;
        }
        if ($score > $scoreMeilleur) {
            $meilleur = $zone;
            $scoreMeilleur = $score;
        }
    }
    return $meilleur;
}

function calculer_frais_livraison(PDO $pdo, string $province, string $ville, string $commune = ''): array
{
    $zone = trouver_zone_livraison($pdo, $province, $ville, $commune);
    if (!$zone) {
        return [
            'zone' => null,
            'zone_id' => null,
            'frais' => 0.0,
            'statut' => 'a_confirmer',
            'message' => 'Frais de livraison à confirmer par BENITO SPORT.',
            'confirmation_requise' => true,
        ];
    }
    if ($zone['frais'] === null || $zone['frais'] === '') {
        return [
            'zone' => $zone,
            'zone_id' => (int) $zone['id'],
            'frais' => 0.0,
            'statut' => 'a_confirmer',
            'message' => 'Frais de livraison à confirmer par BENITO SPORT pour cette destination.',
            'confirmation_requise' => true,
        ];
    }
    $frais = (float) $zone['frais'];
    $confirmation = (int) $zone['confirmation_requise'] === 1;
    return [
        'zone' => $zone,
        'zone_id' => (int) $zone['id'],
        'frais' => $frais,
        'statut' => $confirmation ? 'a_confirmer' : ($frais <= 0 ? 'offert' : 'fixe'),
        'message' => $confirmation
            ? 'Tarif indicatif trouvé ; confirmation finale par BENITO SPORT avant expédition.'
            : ($frais <= 0 ? 'Livraison offerte pour cette zone.' : 'Frais de livraison calculés selon votre destination.'),
        'confirmation_requise' => $confirmation,
    ];
}

function generer_numero_suivi(PDO $pdo): string
{
    do {
        $numero = 'BS-TRK-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $stmt = $pdo->prepare('SELECT 1 FROM commandes WHERE numero_suivi = ? LIMIT 1');
        $stmt->execute([$numero]);
    } while ($stmt->fetchColumn());
    return $numero;
}

function enregistrer_historique_statut(PDO $pdo, int $commandeId, ?string $ancien, string $nouveau, string $commentaire = '', ?int $auteurId = null): void
{
    $stmt = $pdo->prepare('INSERT INTO commande_statuts_historique (commande_id, ancien_statut, nouveau_statut, commentaire, auteur_id) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$commandeId, $ancien, $nouveau, $commentaire !== '' ? $commentaire : null, $auteurId]);
}

function changer_statut_commande(PDO $pdo, int $commandeId, string $nouveauStatut, string $commentaire = '', ?int $auteurId = null): bool
{
    if (!in_array($nouveauStatut, statuts_commande(), true)) {
        return false;
    }
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT statut FROM commandes WHERE id = ? FOR UPDATE');
    $stmt->execute([$commandeId]);
    $ancien = $stmt->fetchColumn();
    if ($ancien === false) {
        $pdo->rollBack();
        return false;
    }
    $ancien = (string) $ancien;
    if ($ancien !== $nouveauStatut) {
        $maj = $pdo->prepare('UPDATE commandes SET statut = ? WHERE id = ?');
        $maj->execute([$nouveauStatut, $commandeId]);
    }
    enregistrer_historique_statut($pdo, $commandeId, $ancien, $nouveauStatut, $commentaire, $auteurId);
    $pdo->commit();
    return true;
}
