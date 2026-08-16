<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('marges_internes.manage');

$pdo = getPDO();
$exercices = $pdo->query('SELECT * FROM exercices ORDER BY annee DESC')->fetchAll();
$filiales = $pdo->query('SELECT * FROM filiales WHERE statut = "active" ORDER BY nom')->fetchAll();

$errors = [];
$data = [
    'exercice_id' => (int)($_GET['exercice'] ?? ($exercices[0]['id'] ?? 0)),
    'filiale_vendeuse_id' => '', 'filiale_acheteuse_id' => '',
    'stock_final_devise' => '', 'taux_marge' => '', 'taux_imposition' => '25',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $data = [
        'exercice_id' => (int)($_POST['exercice_id'] ?? 0),
        'filiale_vendeuse_id' => (int)($_POST['filiale_vendeuse_id'] ?? 0),
        'filiale_acheteuse_id' => (int)($_POST['filiale_acheteuse_id'] ?? 0),
        'stock_final_devise' => $_POST['stock_final_devise'] ?? '',
        'taux_marge' => $_POST['taux_marge'] ?? '',
        'taux_imposition' => $_POST['taux_imposition'] ?? '0',
    ];

    if (!$data['exercice_id']) $errors[] = 'Veuillez choisir un exercice.';
    if (!$data['filiale_vendeuse_id']) $errors[] = 'Veuillez choisir la filiale vendeuse.';
    if (!$data['filiale_acheteuse_id']) $errors[] = 'Veuillez choisir la filiale acheteuse.';
    if ($data['filiale_vendeuse_id'] === $data['filiale_acheteuse_id'] && $data['filiale_vendeuse_id']) $errors[] = 'Les filiales vendeuse et acheteuse doivent être différentes.';
    if (!is_numeric($data['stock_final_devise']) || $data['stock_final_devise'] < 0) $errors[] = 'Le stock final doit être un nombre positif.';
    if (!is_numeric($data['taux_marge']) || $data['taux_marge'] < 0 || $data['taux_marge'] > 100) $errors[] = 'Le taux de marge doit être compris entre 0 et 100.';

    if (!$errors) {
        // Marge à éliminer = stock final x taux de marge (marge incluse dans le prix de vente interne)
        $margeAEliminer = (float)$data['stock_final_devise'] * ((float)$data['taux_marge'] / 100);

        $stmt = $pdo->prepare('
            INSERT INTO marges_internes (exercice_id, filiale_vendeuse_id, filiale_acheteuse_id, stock_final_devise, taux_marge, marge_a_eliminer, taux_imposition)
            VALUES (?,?,?,?,?,?,?)
        ');
        $stmt->execute([$data['exercice_id'], $data['filiale_vendeuse_id'], $data['filiale_acheteuse_id'], $data['stock_final_devise'], $data['taux_marge'], $margeAEliminer, $data['taux_imposition']]);
        flash('success', 'Marge interne enregistrée. Montant à éliminer calculé : ' . formatMontant($margeAEliminer) . '.');
        redirect('list.php?exercice=' . $data['exercice_id']);
    }
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <h2 class="page-title mb-4">Nouvelle marge interne sur stock</h2>
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <div class="card-module p-4" style="max-width:640px">
    <form method="post">
      <?= csrfField() ?>
      <div class="row g-3">
        <div class="col-md-12">
          <label class="form-label">Exercice <span class="text-danger">*</span></label>
          <select name="exercice_id" class="form-select" required>
            <?php foreach ($exercices as $ex): ?><option value="<?= $ex['id'] ?>" <?= (string)$data['exercice_id']===(string)$ex['id']?'selected':'' ?>><?= e($ex['libelle']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Filiale vendeuse <span class="text-danger">*</span></label>
          <select name="filiale_vendeuse_id" class="form-select" required>
            <option value="">-- Choisir --</option>
            <?php foreach ($filiales as $f): ?><option value="<?= $f['id'] ?>" <?= (string)$data['filiale_vendeuse_id']===(string)$f['id']?'selected':'' ?>><?= e($f['nom']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Filiale acheteuse <span class="text-danger">*</span></label>
          <select name="filiale_acheteuse_id" class="form-select" required>
            <option value="">-- Choisir --</option>
            <?php foreach ($filiales as $f): ?><option value="<?= $f['id'] ?>" <?= (string)$data['filiale_acheteuse_id']===(string)$f['id']?'selected':'' ?>><?= e($f['nom']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Stock final <span class="text-danger">*</span></label>
          <input type="number" step="0.01" name="stock_final_devise" class="form-control" required value="<?= e((string)$data['stock_final_devise']) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Taux de marge (%) <span class="text-danger">*</span></label>
          <input type="number" step="0.01" min="0" max="100" name="taux_marge" class="form-control" required value="<?= e((string)$data['taux_marge']) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Taux d'imposition (%)</label>
          <input type="number" step="0.01" min="0" max="100" name="taux_imposition" class="form-control" value="<?= e((string)$data['taux_imposition']) ?>">
        </div>
      </div>
      <div class="form-text mt-2">La marge à éliminer est calculée automatiquement : Stock final × Taux de marge.</div>
      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Enregistrer</button>
        <a href="list.php" class="btn btn-outline-secondary">Annuler</a>
      </div>
    </form>
  </div>
</div>
<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
