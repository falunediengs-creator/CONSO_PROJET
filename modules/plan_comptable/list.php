<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('plan_comptable.view');

$pdo = getPDO();
$comptes = $pdo->query('SELECT * FROM plan_comptable ORDER BY code')->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h2 class="page-title mb-1">Plan comptable</h2>
      <p class="text-muted mb-0">Référentiel des comptes SYSCOHADA utilisés pour la saisie et la consolidation.</p>
    </div>
    <?php if (userCan('plan_comptable.manage')): ?>
      <a href="add.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nouveau compte</a>
    <?php endif; ?>
  </div>
  <div class="card-module p-3">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Code</th><th>Libellé</th><th>Catégorie</th><th>État</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($comptes as $c): ?>
          <tr>
            <td><span class="badge bg-light text-dark border"><?= e($c['code']) ?></span></td>
            <td><?= e($c['libelle']) ?></td>
            <td><span class="text-capitalize"><?= e(str_replace('_', ' ', $c['categorie'])) ?></span></td>
            <td><span class="text-capitalize"><?= e($c['poste_etat']) ?></span></td>
            <td class="text-end">
              <?php if (userCan('plan_comptable.manage')): ?>
                <a href="edit.php?id=<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                <form method="post" action="delete.php" class="d-inline" data-confirm-delete="Supprimer ce compte ? Toute donnée liée sera également supprimée.">
                  <?= csrfField() ?>
                  <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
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
