<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('participations.view');

$pdo = getPDO();
$exerciceId = (int)($_GET['exercice'] ?? 0);
$exercices = $pdo->query('SELECT * FROM exercices ORDER BY annee DESC')->fetchAll();
if (!$exerciceId && $exercices) $exerciceId = $exercices[0]['id'];

$stmt = $pdo->prepare('
    SELECT p.*, f.nom AS filiale_nom, f.code AS filiale_code, f.pays
    FROM participations p JOIN filiales f ON f.id = p.filiale_id
    WHERE p.exercice_id = ? ORDER BY f.nom
');
$stmt->execute([$exerciceId]);
$participations = $stmt->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
      <h2 class="page-title mb-1">Taux d'intérêt et de contrôle</h2>
      <p class="text-muted mb-0">La méthode de consolidation est déterminée automatiquement selon le taux de contrôle (SYSCOHADA).</p>
    </div>
    <div class="d-flex gap-2">
      <form method="get" class="d-flex align-items-center gap-2">
        <select name="exercice" class="form-select form-select-sm" onchange="this.form.submit()">
          <?php foreach ($exercices as $ex): ?>
            <option value="<?= $ex['id'] ?>" <?= (int)$ex['id']===(int)$exerciceId?'selected':'' ?>><?= e($ex['libelle']) ?></option>
          <?php endforeach; ?>
        </select>
      </form>
      <?php if (userCan('participations.manage')): ?>
        <a href="add.php?exercice=<?= (int)$exerciceId ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nouveau taux</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="alert alert-light border small">
    <strong>Règle SYSCOHADA appliquée :</strong>
    Contrôle exclusif (&gt; 50%) → Intégration globale &nbsp;|&nbsp;
    Contrôle conjoint (accord contractuel) → Intégration proportionnelle &nbsp;|&nbsp;
    Influence notable (20% à 50%, sans contrôle) → Mise en équivalence.
  </div>

  <div class="card-module p-3">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Filiale</th><th>Pays</th><th>% Intérêt</th><th>% Contrôle</th><th>Méthode</th><th>Cours clôture</th><th>Cours moyen</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($participations as $p): ?>
          <tr>
            <td class="fw-semibold"><?= e($p['filiale_nom']) ?> <span class="text-muted small">(<?= e($p['filiale_code']) ?>)</span></td>
            <td><?= e($p['pays']) ?></td>
            <td><?= formatPourcentage($p['taux_interet']) ?></td>
            <td><?= formatPourcentage($p['taux_controle']) ?></td>
            <td><?= badgeMethode($p['methode_consolidation']) ?></td>
            <td><?= number_format($p['cours_cloture'], 4, ',', ' ') ?></td>
            <td><?= number_format($p['cours_moyen'], 4, ',', ' ') ?></td>
            <td class="text-end">
              <?php if (userCan('participations.manage')): ?>
                <a href="edit.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                <form method="post" action="delete.php" class="d-inline" data-confirm-delete="Supprimer ce taux de participation ?">
                  <?= csrfField() ?>
                  <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$participations): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">Aucun taux de participation renseigné pour cet exercice.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
