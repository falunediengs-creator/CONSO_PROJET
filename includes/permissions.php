<?php
/**
 * Gestion des permissions par rôle
 *
 * Rôles :
 *  - administrateur      : accès total (utilisateurs, périmètre, paramétrage, consolidation, exports)
 *  - controleur_gestion  : saisie des comptes, opérations réciproques, retraitements, lancement de la
 *                          consolidation, consultation des états et exports (pas de gestion des utilisateurs)
 *  - consultant          : lecture seule (dashboard, états consolidés, exports)
 */

const PERMISSIONS = [
    'administrateur' => ['*'],
    'controleur_gestion' => [
        'dashboard.view', 'filiales.view', 'filiales.manage',
        'exercices.view', 'exercices.manage',
        'participations.view', 'participations.manage',
        'plan_comptable.view', 'plan_comptable.manage',
        'saisie_comptes.view', 'saisie_comptes.manage',
        'operations_reciproques.view', 'operations_reciproques.manage',
        'marges_internes.view', 'marges_internes.manage',
        'goodwill.view', 'goodwill.manage',
        'consolidation.view', 'consolidation.run', 'consolidation.export',
    ],
    'consultant' => [
        'dashboard.view', 'filiales.view', 'exercices.view', 'participations.view',
        'plan_comptable.view', 'saisie_comptes.view', 'operations_reciproques.view',
        'marges_internes.view', 'goodwill.view', 'consolidation.view', 'consolidation.export',
    ],
];

function userCan(string $permission): bool
{
    $user = currentUser();
    if (!$user) {
        return false;
    }
    $role = $user['role'];
    $perms = PERMISSIONS[$role] ?? [];
    return in_array('*', $perms, true) || in_array($permission, $perms, true);
}

/**
 * exigerRole() - Restreint l'accès à une page selon la permission requise.
 * Utilisation : exigerRole('filiales.manage');
 */
function exigerRole(string $permission): void
{
    requireLogin();
    if (!userCan($permission)) {
        http_response_code(403);
        include dirname(__DIR__) . '/includes/header.php';
        echo '<div class="container py-5"><div class="alert alert-danger shadow-sm"><h4 class="alert-heading">Accès refusé</h4><p class="mb-0">Vous ne disposez pas des permissions nécessaires pour accéder à cette page.</p></div></div>';
        include dirname(__DIR__) . '/includes/footer.php';
        exit;
    }
}
