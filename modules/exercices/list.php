<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('exercices.view');

$pdo = getPDO();
$exercices = $pdo->query('SELECT * FROM exercices ORDER BY annee DESC')->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h2 class="page-title mb-1">Exercices comptables</h2>
      <p class="text-muted mb-0">Gestion des périodes de consolidation.</p>
    </div>
    <?php if (userCan('exercices.manage')): ?>
      <a href="add.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nouvel exercice</a>
    <?php endif; ?>
  </div>
  <div class="card-module p-3">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Libellé</th><th>Année</th><th>Début</th><th>Fin</th><th>Devise conso.</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($exercices as $ex): ?>
          <tr>
            <td class="fw-semibold"><?= e($ex['libelle']) ?></td>
            <td><?= (int)$ex['annee'] ?></td>
            <td><?= formatDate($ex['date_debut']) ?></td>
            <td><?= formatDate($ex['date_fin']) ?></td>
            <td><?= e($ex['devise_consolidation']) ?></td>
            <td>
              <?php $badges = ['ouvert'=>'bg-warning text-dark','cloture'=>'bg-secondary','consolide'=>'bg-success']; ?>
              <span class="badge <?= $badges[$ex['statut']] ?? 'bg-light' ?>"><?= e(ucfirst($ex['statut'])) ?></span>
            </td>
            <td class="text-end">
              <?php if (userCan('exercices.manage')): ?>
                <a href="edit.php?id=<?= (int)$ex['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                <form method="post" action="delete.php" class="d-inline" data-confirm-delete="Supprimer l'exercice « <?= e($ex['libelle']) ?> » et toutes les données associées ?">
                  <?= csrfField() ?>
                  <input type="hidden" name="id" value="<?= (int)$ex['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
              <?php endif; ?>
              <a href="../consolidation/run.php?exercice=<?= (int)$ex['id'] ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-calculator"></i> Consolider</a>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$exercices): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Aucun exercice créé.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
