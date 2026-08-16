<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('saisie_comptes.view');

$pdo = getPDO();
$exerciceId = (int)($_GET['exercice'] ?? 0);
$filialeId = (int)($_GET['filiale'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1));

$exercices = $pdo->query('SELECT * FROM exercices ORDER BY annee DESC')->fetchAll();
$filiales = $pdo->query('SELECT * FROM filiales WHERE statut = "active" ORDER BY nom')->fetchAll();
if (!$exerciceId && $exercices) $exerciceId = $exercices[0]['id'];
if (!$filialeId && $filiales) $filialeId = $filiales[0]['id'];

$where = ['ef.exercice_id = ?', 'ef.filiale_id = ?'];
$params = [$exerciceId, $filialeId];
$whereSql = 'WHERE ' . implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) AS c FROM etats_financiers_filiale ef $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetch()['c'];
$pg = paginate($total, $page);

$stmt = $pdo->prepare("
    SELECT ef.*, pc.code, pc.libelle, pc.categorie, pc.poste_etat
    FROM etats_financiers_filiale ef
    JOIN plan_comptable pc ON pc.id = ef.compte_id
    $whereSql
    ORDER BY pc.code
    LIMIT {$pg['limit']} OFFSET {$pg['offset']}
");
$stmt->execute($params);
$lignes = $stmt->fetchAll();

$stmtFiliale = $pdo->prepare('SELECT * FROM filiales WHERE id = ?');
$stmtFiliale->execute([$filialeId]);
$filiale = $stmtFiliale->fetch();

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
      <h2 class="page-title mb-1">États financiers des filiales</h2>
      <p class="text-muted mb-0">Saisie des comptes individuels pour homogénéisation et consolidation.</p>
    </div>
    <?php if (userCan('saisie_comptes.manage')): ?>
      <a href="add.php?exercice=<?= (int)$exerciceId ?>&filiale=<?= (int)$filialeId ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Saisir un compte</a>
    <?php endif; ?>
  </div>

  <div class="card-module p-3 mb-3">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-md-5">
        <label class="form-label small text-muted">Filiale</label>
        <select name="filiale" class="form-select" onchange="this.form.submit()">
          <?php foreach ($filiales as $f): ?>
            <option value="<?= $f['id'] ?>" <?= (int)$f['id']===(int)$filialeId?'selected':'' ?>><?= e($f['nom']) ?> (<?= e($f['code']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-5">
        <label class="form-label small text-muted">Exercice</label>
        <select name="exercice" class="form-select" onchange="this.form.submit()">
          <?php foreach ($exercices as $ex): ?>
            <option value="<?= $ex['id'] ?>" <?= (int)$ex['id']===(int)$exerciceId?'selected':'' ?>><?= e($ex['libelle']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </form>
  </div>

  <?php if ($filiale): ?>
  <div class="alert alert-light border small mb-3">
    Devise fonctionnelle de <strong><?= e($filiale['nom']) ?></strong> : <strong><?= e($filiale['devise_fonctionnelle']) ?></strong>.
    Les montants sont convertis automatiquement en devise de consolidation lors de la saisie, à partir des cours définis dans le module « Taux de participation ».
  </div>
  <?php endif; ?>

  <div class="card-module p-3">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Compte</th><th>Libellé</th><th>État</th><th class="text-end">Montant devise</th><th class="text-end">Montant converti</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($lignes as $l): ?>
          <tr>
            <td><span class="badge bg-light text-dark border"><?= e($l['code']) ?></span></td>
            <td><?= e($l['libelle']) ?></td>
            <td class="text-capitalize"><?= e($l['poste_etat']) ?></td>
            <td class="text-end"><?= formatMontant($l['montant_devise'], $filiale['devise_fonctionnelle'] ?? '') ?></td>
            <td class="text-end fw-semibold"><?= formatMontant($l['montant_converti']) ?></td>
            <td class="text-end">
              <?php if (userCan('saisie_comptes.manage')): ?>
                <a href="edit.php?id=<?= (int)$l['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                <form method="post" action="delete.php" class="d-inline" data-confirm-delete="Supprimer cette ligne ?">
                  <?= csrfField() ?>
                  <input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
                  <input type="hidden" name="exercice" value="<?= (int)$exerciceId ?>">
                  <input type="hidden" name="filiale" value="<?= (int)$filialeId ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$lignes): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Aucun compte saisi pour cette filiale sur cet exercice.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php if ($pg['total_pages'] > 1): ?>
  <nav class="mt-3">
    <ul class="pagination justify-content-center">
      <?php for ($i = 1; $i <= $pg['total_pages']; $i++): ?>
        <li class="page-item <?= $i === $pg['current_page'] ? 'active' : '' ?>"><a class="page-link" href="?<?= e(buildQueryString(['page'=>$i])) ?>"><?= $i ?></a></li>
      <?php endfor; ?>
    </ul>
  </nav>
  <?php endif; ?>
</div>
<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
