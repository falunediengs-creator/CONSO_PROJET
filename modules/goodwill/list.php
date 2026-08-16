<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('goodwill.view');

$pdo = getPDO();
$stmt = $pdo->query('
    SELECT g.*, f.nom AS filiale_nom, f.code AS filiale_code
    FROM goodwill g JOIN filiales f ON f.id = g.filiale_id
    ORDER BY g.date_acquisition DESC
');
$goodwills = $stmt->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h2 class="page-title mb-1">Goodwill (écarts d'acquisition)</h2>
      <p class="text-muted mb-0">Constatation et amortissement des écarts d'acquisition par filiale.</p>
    </div>
    <?php if (userCan('goodwill.manage')): ?>
      <a href="add.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nouveau goodwill</a>
    <?php endif; ?>
  </div>
  <div class="card-module p-3">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Filiale</th><th>Acquisition</th><th class="text-end">Coût</th><th class="text-end">Q-P actif net</th><th class="text-end">Goodwill</th><th>Durée</th><th class="text-end">Amort. cumulé</th><th class="text-end">VNC</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($goodwills as $g):
          $vnc = (float)$g['goodwill_calcule'] - (float)$g['amortissement_cumule'];
        ?>
          <tr>
            <td class="fw-semibold"><?= e($g['filiale_nom']) ?> <span class="text-muted small">(<?= e($g['filiale_code']) ?>)</span></td>
            <td><?= formatDate($g['date_acquisition']) ?></td>
            <td class="text-end"><?= formatMontant($g['cout_acquisition']) ?></td>
            <td class="text-end"><?= formatMontant($g['quote_part_actif_net_acquis']) ?></td>
            <td class="text-end fw-semibold <?= $g['goodwill_calcule'] < 0 ? 'text-danger' : '' ?>"><?= formatMontant($g['goodwill_calcule']) ?><?= $g['goodwill_calcule'] < 0 ? ' (badwill)' : '' ?></td>
            <td><?= (int)$g['duree_amortissement_annees'] ?> ans</td>
            <td class="text-end"><?= formatMontant($g['amortissement_cumule']) ?></td>
            <td class="text-end"><?= formatMontant($vnc) ?></td>
            <td class="text-end">
              <?php if (userCan('goodwill.manage')): ?>
                <a href="edit.php?id=<?= (int)$g['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                <form method="post" action="delete.php" class="d-inline" data-confirm-delete="Supprimer ce goodwill ?">
                  <?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$goodwills): ?><tr><td colspan="9" class="text-center text-muted py-4">Aucun goodwill enregistré.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
