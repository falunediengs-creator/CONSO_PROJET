<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('filiales.view');

$pdo = getPDO();

$search = trim($_GET['q'] ?? '');
$statutFiltre = $_GET['statut'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));

$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(nom LIKE ? OR code LIKE ? OR pays LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
if ($statutFiltre !== '') {
    $where[] = 'statut = ?';
    $params[] = $statutFiltre;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) AS c FROM filiales $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetch()['c'];

$pg = paginate($total, $page);

$stmt = $pdo->prepare("SELECT * FROM filiales $whereSql ORDER BY nom LIMIT {$pg['limit']} OFFSET {$pg['offset']}");
$stmt->execute($params);
$filiales = $stmt->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
      <h2 class="page-title mb-1">Filiales du groupe</h2>
      <p class="text-muted mb-0">Gestion du périmètre de consolidation — entrées et sorties de filiales.</p>
    </div>
    <?php if (userCan('filiales.manage')): ?>
      <a href="add.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nouvelle filiale</a>
    <?php endif; ?>
  </div>

  <div class="card-module p-3 mb-3">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-md-5">
        <label class="form-label small text-muted">Recherche</label>
        <input type="text" name="q" class="form-control" placeholder="Nom, code ou pays..." value="<?= e($search) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label small text-muted">Statut</label>
        <select name="statut" class="form-select">
          <option value="">Tous</option>
          <option value="active" <?= $statutFiltre === 'active' ? 'selected' : '' ?>>Active</option>
          <option value="sortie" <?= $statutFiltre === 'sortie' ? 'selected' : '' ?>>Sortie du périmètre</option>
        </select>
      </div>
      <div class="col-md-2">
        <button class="btn btn-outline-primary w-100"><i class="bi bi-search"></i> Filtrer</button>
      </div>
      <div class="col-md-2">
        <a href="list.php" class="btn btn-outline-secondary w-100">Réinitialiser</a>
      </div>
    </form>
  </div>

  <div class="card-module p-3">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>Code</th><th>Nom</th><th>Pays</th><th>Secteur</th><th>Devise</th>
            <th>Entrée périmètre</th><th>Statut</th><th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($filiales as $f): ?>
          <tr>
            <td><span class="badge bg-light text-dark border"><?= e($f['code']) ?></span></td>
            <td class="fw-semibold"><?= e($f['nom']) ?></td>
            <td><?= e($f['pays']) ?></td>
            <td><?= e($f['secteur_activite']) ?></td>
            <td><?= e($f['devise_fonctionnelle']) ?></td>
            <td><?= formatDate($f['date_entree_perimetre']) ?></td>
            <td>
              <?php if ($f['statut'] === 'active'): ?>
                <span class="badge bg-success">Active</span>
              <?php else: ?>
                <span class="badge bg-secondary">Sortie</span>
              <?php endif; ?>
            </td>
            <td class="text-end">
              <a href="view.php?id=<?= (int)$f['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Voir"><i class="bi bi-eye"></i></a>
              <?php if (userCan('filiales.manage')): ?>
                <a href="edit.php?id=<?= (int)$f['id'] ?>" class="btn btn-sm btn-outline-primary" title="Modifier"><i class="bi bi-pencil"></i></a>
                <form method="post" action="delete.php" class="d-inline" data-confirm-delete="Supprimer définitivement la filiale « <?= e($f['nom']) ?> » et toutes ses données liées ?">
                  <?= csrfField() ?>
                  <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$filiales): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">Aucune filiale trouvée.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php if ($pg['total_pages'] > 1): ?>
  <nav class="mt-3">
    <ul class="pagination justify-content-center">
      <?php for ($i = 1; $i <= $pg['total_pages']; $i++): ?>
        <li class="page-item <?= $i === $pg['current_page'] ? 'active' : '' ?>">
          <a class="page-link" href="?<?= e(buildQueryString(['page' => $i])) ?>"><?= $i ?></a>
        </li>
      <?php endfor; ?>
    </ul>
  </nav>
  <?php endif; ?>
</div>
<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
