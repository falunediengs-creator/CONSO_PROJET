<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('operations_reciproques.view');

$pdo = getPDO();
$exerciceId = (int)($_GET['exercice'] ?? 0);
$typeFiltre = $_GET['type'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));

$exercices = $pdo->query('SELECT * FROM exercices ORDER BY annee DESC')->fetchAll();
if (!$exerciceId && $exercices) $exerciceId = $exercices[0]['id'];

$where = ['o.exercice_id = ?'];
$params = [$exerciceId];
if ($typeFiltre !== '') { $where[] = 'o.type_operation = ?'; $params[] = $typeFiltre; }
$whereSql = 'WHERE ' . implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) AS c FROM operations_reciproques o $whereSql");
$countStmt->execute($params);
$pg = paginate((int)$countStmt->fetch()['c'], $page);

$stmt = $pdo->prepare("
    SELECT o.*, fs.nom AS source_nom, fc.nom AS cible_nom
    FROM operations_reciproques o
    JOIN filiales fs ON fs.id = o.filiale_source_id
    JOIN filiales fc ON fc.id = o.filiale_cible_id
    $whereSql ORDER BY o.created_at DESC
    LIMIT {$pg['limit']} OFFSET {$pg['offset']}
");
$stmt->execute($params);
$operations = $stmt->fetchAll();

$labelsType = ['creance_dette' => 'Créance / Dette', 'vente_achat' => 'Vente / Achat', 'dividende' => 'Dividende'];

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
      <h2 class="page-title mb-1">Opérations réciproques intra-groupe</h2>
      <p class="text-muted mb-0">Créances/dettes, ventes/achats et dividendes à éliminer lors de la consolidation.</p>
    </div>
    <?php if (userCan('operations_reciproques.manage')): ?>
      <a href="add.php?exercice=<?= (int)$exerciceId ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nouvelle opération</a>
    <?php endif; ?>
  </div>

  <div class="card-module p-3 mb-3">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-md-4">
        <label class="form-label small text-muted">Exercice</label>
        <select name="exercice" class="form-select" onchange="this.form.submit()">
          <?php foreach ($exercices as $ex): ?>
            <option value="<?= $ex['id'] ?>" <?= (int)$ex['id']===(int)$exerciceId?'selected':'' ?>><?= e($ex['libelle']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label small text-muted">Type d'opération</label>
        <select name="type" class="form-select">
          <option value="">Tous</option>
          <?php foreach ($labelsType as $k => $v): ?>
            <option value="<?= $k ?>" <?= $typeFiltre===$k?'selected':'' ?>><?= $v ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2"><button class="btn btn-outline-primary w-100"><i class="bi bi-search"></i> Filtrer</button></div>
      <div class="col-md-2"><a href="list.php?exercice=<?= (int)$exerciceId ?>" class="btn btn-outline-secondary w-100">Réinitialiser</a></div>
    </form>
  </div>

  <div class="card-module p-3">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Type</th><th>Filiale source</th><th>Filiale cible</th><th class="text-end">Montant</th><th>Description</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($operations as $op): ?>
          <tr>
            <td><?= e($labelsType[$op['type_operation']] ?? $op['type_operation']) ?></td>
            <td><?= e($op['source_nom']) ?></td>
            <td><?= e($op['cible_nom']) ?></td>
            <td class="text-end fw-semibold"><?= formatMontant($op['montant']) ?></td>
            <td class="small text-muted"><?= e($op['description']) ?></td>
            <td><span class="badge status-badge-<?= e($op['statut']) ?>"><?= $op['statut']==='eliminee' ? 'Éliminée' : 'À éliminer' ?></span></td>
            <td class="text-end">
              <?php if (userCan('operations_reciproques.manage')): ?>
                <a href="edit.php?id=<?= (int)$op['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                <form method="post" action="delete.php" class="d-inline" data-confirm-delete="Supprimer cette opération réciproque ?">
                  <?= csrfField() ?>
                  <input type="hidden" name="id" value="<?= (int)$op['id'] ?>">
                  <input type="hidden" name="exercice" value="<?= (int)$exerciceId ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$operations): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Aucune opération réciproque enregistrée.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php if ($pg['total_pages'] > 1): ?>
  <nav class="mt-3"><ul class="pagination justify-content-center">
    <?php for ($i = 1; $i <= $pg['total_pages']; $i++): ?>
      <li class="page-item <?= $i === $pg['current_page'] ? 'active' : '' ?>"><a class="page-link" href="?<?= e(buildQueryString(['page'=>$i])) ?>"><?= $i ?></a></li>
    <?php endfor; ?>
  </ul></nav>
  <?php endif; ?>
</div>
<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
