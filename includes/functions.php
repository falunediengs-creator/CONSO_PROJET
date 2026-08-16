<?php
/**
 * Fonctions utilitaires globales
 */

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function formatMontant($montant, string $devise = 'XOF'): string
{
    if ($montant === null) {
        $montant = 0;
    }
    return number_format((float)$montant, 0, ',', ' ') . ' ' . $devise;
}

function formatPourcentage($valeur): string
{
    return number_format((float)$valeur, 2, ',', ' ') . ' %';
}

function formatDate(?string $date): string
{
    if (!$date) {
        return '-';
    }
    $d = DateTime::createFromFormat('Y-m-d', substr($date, 0, 10));
    return $d ? $d->format('d/m/Y') : $date;
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function getFlashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function libelleMethode(string $methode): string
{
    return match ($methode) {
        'integration_globale' => 'Intégration globale',
        'integration_proportionnelle' => 'Intégration proportionnelle',
        'mise_en_equivalence' => 'Mise en équivalence',
        default => $methode,
    };
}

function badgeMethode(string $methode): string
{
    $classes = [
        'integration_globale' => 'bg-primary',
        'integration_proportionnelle' => 'bg-info text-dark',
        'mise_en_equivalence' => 'bg-secondary',
    ];
    $class = $classes[$methode] ?? 'bg-light text-dark';
    return '<span class="badge ' . $class . '">' . e(libelleMethode($methode)) . '</span>';
}

function libelleRole(string $role): string
{
    return match ($role) {
        'administrateur' => 'Administrateur',
        'controleur_gestion' => 'Utilisateur avancé (Contrôle de gestion)',
        'consultant' => 'Utilisateur standard (Consultant)',
        default => $role,
    };
}

/**
 * Détermine automatiquement la méthode de consolidation selon le taux de contrôle,
 * conformément aux principes SYSCOHADA :
 * - Contrôle exclusif (> 50%) => Intégration globale
 * - Contrôle conjoint (accord contractuel, généralement 50%) => Intégration proportionnelle
 * - Influence notable (20% à 50% sans contrôle) => Mise en équivalence
 * - < 20% => Hors périmètre de consolidation (simple titre de participation)
 */
function determinerMethodeConsolidation(float $tauxControle, bool $controleConjoint = false): ?string
{
    if ($tauxControle > 50) {
        return 'integration_globale';
    }
    if ($controleConjoint && $tauxControle >= 20) {
        return 'integration_proportionnelle';
    }
    if ($tauxControle >= 20) {
        return 'mise_en_equivalence';
    }
    return null; // hors périmètre
}

function paginate(int $totalItems, int $currentPage, int $limit = PAGINATION_LIMIT): array
{
    $totalPages = max(1, (int)ceil($totalItems / $limit));
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $limit;

    return [
        'total_items' => $totalItems,
        'total_pages' => $totalPages,
        'current_page' => $currentPage,
        'limit' => $limit,
        'offset' => $offset,
    ];
}

function buildQueryString(array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    return http_build_query($params);
}

function jsonResponse($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
