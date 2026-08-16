<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('marges_internes.view');

$pdo = getPDO();
$exerciceId = (int)($_GET['exercice'] ?? 0);
$exercices = $pdo->query('SELECT * FROM exercices ORDER BY annee DESC')->fetchAll();
if (!$exerciceId && $exercices) $exerciceId = $exercices[0]['id'];

$stmt = $pdo->prepare('
    SELECT m.*, fv.nom AS vendeuse_nom, fa.nom AS acheteuse_nom
    FROM marges_internes m
    JOIN filiales fv ON fv.id = m.filiale_vendeuse_id
    JOIN filiales fa ON fa.id = m.filiale_acheteuse_id
    WHERE m.exercice_id = ? ORDER BY m.created_at DESC
');
$stmt->execute([$exerciceId]);
$marges = $stmt->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
      <h2 class="page-title mb-1">Marges internes sur stocks</h2>
      <p class="text-muted mb-0">Élimination de la marge non réalisée contenue dans les stocks achetés en intra-groupe.</p>
    </div>
    <div class="d-flex gap-2">
      <form method="get"><select name="exercice" class="form-select form-select-sm" onchange="this.form.submit()">
        <?php foreach ($exercices as $ex): ?><option value="<?= $ex['id'] ?>" <?= (int)$ex['id']===(int)$exerciceId?'selected':'' ?>><?= e($ex['libelle']) ?></option><?php endforeach; ?>
      </select></form>
      <?php if (userCan('marges_internes.manage')): ?>
        <a href="add.php?exercice=<?= (int)$exerciceId ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nouvelle marge</a>
      <?php endif; ?>
    </div>
  </div>
  <div class="card-module p-3">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Vendeuse</th><th>Acheteuse</th><th class="text-end">Stock final</th><th class="text-end">Taux marge</th><th class="text-end">Marge à éliminer</th><th class="text-end">Taux IS</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($marges as $m): ?>
          <tr>
            <td><?= e($m['vendeuse_nom']) ?></td>
            <td><?= e($m['acheteuse_nom']) ?></td>
            <td class="text-end"><?= formatMontant($m['stock_final_devise']) ?></td>
            <td class="text-end"><?= formatPourcentage($m['taux_marge']) ?></td>
            <td class="text-end fw-semibold"><?= formatMontant($m['marge_a_eliminer']) ?></td>
            <td class="text-end"><?= formatPourcentage($m['taux_imposition']) ?></td>
            <td class="text-end">
              <?php if (userCan('marges_internes.manage')): ?>
                <a href="edit.php?id=<?= (int)$m['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                <form method="post" action="delete.php" class="d-inline" data-confirm-delete="Supprimer cette marge interne ?">
                  <?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="exercice" value="<?= (int)$exerciceId ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$marges): ?><tr><td colspan="7" class="text-center text-muted py-4">Aucune marge interne enregistrée.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
