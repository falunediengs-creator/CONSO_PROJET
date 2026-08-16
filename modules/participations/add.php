<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('participations.manage');

$pdo = getPDO();
$filiales = $pdo->query('SELECT * FROM filiales WHERE statut = "active" ORDER BY nom')->fetchAll();
$exercices = $pdo->query('SELECT * FROM exercices ORDER BY annee DESC')->fetchAll();

$errors = [];
$exerciceDefault = (int)($_GET['exercice'] ?? ($exercices[0]['id'] ?? 0));
$data = ['filiale_id'=>'', 'exercice_id'=>$exerciceDefault, 'taux_interet'=>'', 'taux_controle'=>'', 'controle_conjoint'=>'0', 'cours_cloture'=>'1', 'cours_moyen'=>'1'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $data = [
        'filiale_id' => (int)($_POST['filiale_id'] ?? 0),
        'exercice_id' => (int)($_POST['exercice_id'] ?? 0),
        'taux_interet' => $_POST['taux_interet'] ?? '',
        'taux_controle' => $_POST['taux_controle'] ?? '',
        'controle_conjoint' => $_POST['controle_conjoint'] ?? '0',
        'cours_cloture' => $_POST['cours_cloture'] ?? '1',
        'cours_moyen' => $_POST['cours_moyen'] ?? '1',
    ];

    if (!$data['filiale_id']) $errors[] = 'Veuillez sélectionner une filiale.';
    if (!$data['exercice_id']) $errors[] = 'Veuillez sélectionner un exercice.';
    if (!is_numeric($data['taux_interet']) || $data['taux_interet'] < 0 || $data['taux_interet'] > 100) $errors[] = 'Le taux d\'intérêt doit être compris entre 0 et 100.';
    if (!is_numeric($data['taux_controle']) || $data['taux_controle'] < 0 || $data['taux_controle'] > 100) $errors[] = 'Le taux de contrôle doit être compris entre 0 et 100.';

    $methode = null;
    if (!$errors) {
        $methode = determinerMethodeConsolidation((float)$data['taux_controle'], $data['controle_conjoint'] === '1');
        if (!$methode) {
            $errors[] = 'Avec un taux de contrôle inférieur à 20%, la filiale est hors périmètre de consolidation (simple titre de participation).';
        }
    }

    if (!$errors) {
        $chk = $pdo->prepare('SELECT COUNT(*) AS c FROM participations WHERE filiale_id = ? AND exercice_id = ?');
        $chk->execute([$data['filiale_id'], $data['exercice_id']]);
        if ((int)$chk->fetch()['c'] > 0) $errors[] = 'Un taux de participation existe déjà pour cette filiale sur cet exercice.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('
            INSERT INTO participations (filiale_id, exercice_id, taux_interet, taux_controle, methode_consolidation, cours_cloture, cours_moyen)
            VALUES (?,?,?,?,?,?,?)
        ');
        $stmt->execute([$data['filiale_id'], $data['exercice_id'], $data['taux_interet'], $data['taux_controle'], $methode, $data['cours_cloture'], $data['cours_moyen']]);
        flash('success', 'Taux de participation enregistré (méthode retenue : ' . libelleMethode($methode) . ').');
        redirect('list.php?exercice=' . $data['exercice_id']);
    }
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <h2 class="page-title mb-4">Nouveau taux de participation</h2>
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <div class="card-module p-4" style="max-width:640px">
    <form method="post">
      <?= csrfField() ?>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Filiale <span class="text-danger">*</span></label>
          <select name="filiale_id" class="form-select" required>
            <option value="">-- Choisir --</option>
            <?php foreach ($filiales as $f): ?>
              <option value="<?= $f['id'] ?>" <?= (string)$data['filiale_id']===(string)$f['id']?'selected':'' ?>><?= e($f['nom']) ?> (<?= e($f['code']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Exercice <span class="text-danger">*</span></label>
          <select name="exercice_id" class="form-select" required>
            <?php foreach ($exercices as $ex): ?>
              <option value="<?= $ex['id'] ?>" <?= (string)$data['exercice_id']===(string)$ex['id']?'selected':'' ?>><?= e($ex['libelle']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Taux d'intérêt (%) <span class="text-danger">*</span></label>
          <input type="number" step="0.01" min="0" max="100" name="taux_interet" class="form-control" required value="<?= e((string)$data['taux_interet']) ?>">
          <div class="form-text">Quote-part financière détenue par le groupe.</div>
        </div>
        <div class="col-md-6">
          <label class="form-label">Taux de contrôle (%) <span class="text-danger">*</span></label>
          <input type="number" step="0.01" min="0" max="100" name="taux_controle" class="form-control" required value="<?= e((string)$data['taux_controle']) ?>">
          <div class="form-text">Pourcentage de droits de vote détenus.</div>
        </div>
        <div class="col-md-6">
          <div class="form-check mt-4">
            <input class="form-check-input" type="checkbox" name="controle_conjoint" value="1" id="controleConjoint" <?= $data['controle_conjoint']==='1'?'checked':'' ?>>
            <label class="form-check-label" for="controleConjoint">Contrôle conjoint (accord contractuel entre actionnaires)</label>
          </div>
        </div>
        <div class="col-md-6"><label class="form-label">Cours de clôture</label><input type="number" step="0.000001" name="cours_cloture" class="form-control" value="<?= e((string)$data['cours_cloture']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Cours moyen de la période</label><input type="number" step="0.000001" name="cours_moyen" class="form-control" value="<?= e((string)$data['cours_moyen']) ?>"></div>
      </div>
      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Enregistrer</button>
        <a href="list.php" class="btn btn-outline-secondary">Annuler</a>
      </div>
    </form>
  </div>
</div>
<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
