<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('operations_reciproques.manage');

$pdo = getPDO();
$exercices = $pdo->query('SELECT * FROM exercices ORDER BY annee DESC')->fetchAll();
$filiales = $pdo->query('SELECT * FROM filiales WHERE statut = "active" ORDER BY nom')->fetchAll();

$errors = [];
$data = [
    'exercice_id' => (int)($_GET['exercice'] ?? ($exercices[0]['id'] ?? 0)),
    'filiale_source_id' => '', 'filiale_cible_id' => '', 'type_operation' => 'creance_dette',
    'montant' => '', 'description' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $data = [
        'exercice_id' => (int)($_POST['exercice_id'] ?? 0),
        'filiale_source_id' => (int)($_POST['filiale_source_id'] ?? 0),
        'filiale_cible_id' => (int)($_POST['filiale_cible_id'] ?? 0),
        'type_operation' => $_POST['type_operation'] ?? 'creance_dette',
        'montant' => $_POST['montant'] ?? '',
        'description' => trim($_POST['description'] ?? ''),
    ];

    if (!$data['exercice_id']) $errors[] = 'Veuillez choisir un exercice.';
    if (!$data['filiale_source_id']) $errors[] = 'Veuillez choisir la filiale source.';
    if (!$data['filiale_cible_id']) $errors[] = 'Veuillez choisir la filiale cible.';
    if ($data['filiale_source_id'] === $data['filiale_cible_id'] && $data['filiale_source_id']) $errors[] = 'Les filiales source et cible doivent être différentes.';
    if (!is_numeric($data['montant']) || $data['montant'] <= 0) $errors[] = 'Le montant doit être un nombre positif.';

    if (!$errors) {
        $stmt = $pdo->prepare('
            INSERT INTO operations_reciproques (exercice_id, filiale_source_id, filiale_cible_id, type_operation, montant, description, statut)
            VALUES (?,?,?,?,?,?,"a_eliminer")
        ');
        $stmt->execute([$data['exercice_id'], $data['filiale_source_id'], $data['filiale_cible_id'], $data['type_operation'], $data['montant'], $data['description']]);
        flash('success', 'Opération réciproque enregistrée. Elle sera éliminée lors du prochain calcul de consolidation.');
        redirect('list.php?exercice=' . $data['exercice_id']);
    }
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <h2 class="page-title mb-4">Nouvelle opération réciproque</h2>
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <div class="card-module p-4" style="max-width:640px">
    <form method="post">
      <?= csrfField() ?>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Exercice <span class="text-danger">*</span></label>
          <select name="exercice_id" class="form-select" required>
            <?php foreach ($exercices as $ex): ?>
              <option value="<?= $ex['id'] ?>" <?= (string)$data['exercice_id']===(string)$ex['id']?'selected':'' ?>><?= e($ex['libelle']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Type d'opération <span class="text-danger">*</span></label>
          <select name="type_operation" class="form-select" required>
            <option value="creance_dette" <?= $data['type_operation']==='creance_dette'?'selected':'' ?>>Créance / Dette</option>
            <option value="vente_achat" <?= $data['type_operation']==='vente_achat'?'selected':'' ?>>Vente / Achat</option>
            <option value="dividende" <?= $data['type_operation']==='dividende'?'selected':'' ?>>Dividende</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Filiale source (émettrice / venderesse) <span class="text-danger">*</span></label>
          <select name="filiale_source_id" class="form-select" required>
            <option value="">-- Choisir --</option>
            <?php foreach ($filiales as $f): ?>
              <option value="<?= $f['id'] ?>" <?= (string)$data['filiale_source_id']===(string)$f['id']?'selected':'' ?>><?= e($f['nom']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Filiale cible (bénéficiaire / acheteuse) <span class="text-danger">*</span></label>
          <select name="filiale_cible_id" class="form-select" required>
            <option value="">-- Choisir --</option>
            <?php foreach ($filiales as $f): ?>
              <option value="<?= $f['id'] ?>" <?= (string)$data['filiale_cible_id']===(string)$f['id']?'selected':'' ?>><?= e($f['nom']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Montant <span class="text-danger">*</span></label>
          <input type="number" step="0.01" name="montant" class="form-control" required value="<?= e((string)$data['montant']) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Description</label>
          <input type="text" name="description" class="form-control" maxlength="255" value="<?= e($data['description']) ?>">
        </div>
      </div>
      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Enregistrer</button>
        <a href="list.php" class="btn btn-outline-secondary">Annuler</a>
      </div>
    </form>
  </div>
</div>
<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
