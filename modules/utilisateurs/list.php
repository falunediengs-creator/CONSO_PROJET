<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
requireLogin();
if (currentUser()['role'] !== 'administrateur') {
    flash('danger', 'Accès réservé aux administrateurs.');
    redirect('../../public/dashboard.php');
}

$pdo = getPDO();
$utilisateurs = $pdo->query('SELECT * FROM utilisateurs ORDER BY nom, prenom')->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h2 class="page-title mb-1">Utilisateurs</h2>
      <p class="text-muted mb-0">Gestion des comptes et des rôles d'accès à la plateforme.</p>
    </div>
    <a href="add.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nouvel utilisateur</a>
  </div>
  <div class="card-module p-3">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Statut</th><th>Dernière connexion</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($utilisateurs as $u): ?>
          <tr>
            <td class="fw-semibold"><?= e($u['prenom'] . ' ' . $u['nom']) ?></td>
            <td><?= e($u['email']) ?></td>
            <td><?= e(libelleRole($u['role'])) ?></td>
            <td><?= $u['statut'] === 'actif' ? '<span class="badge bg-success">Actif</span>' : '<span class="badge bg-secondary">Inactif</span>' ?></td>
            <td class="small text-muted"><?= $u['derniere_connexion'] ? formatDate($u['derniere_connexion']) : 'Jamais connecté' ?></td>
            <td class="text-end">
              <a href="edit.php?id=<?= (int)$u['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
              <?php if ((int)$u['id'] !== (int)currentUser()['id']): ?>
              <form method="post" action="delete.php" class="d-inline" data-confirm-delete="Supprimer l'utilisateur « <?= e($u['prenom'] . ' ' . $u['nom']) ?> » ?">
                <?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
