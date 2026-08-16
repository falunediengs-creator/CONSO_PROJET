<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('saisie_comptes.manage');

$pdo = getPDO();
$exercices = $pdo->query('SELECT * FROM exercices ORDER BY annee DESC')->fetchAll();
$filiales = $pdo->query('SELECT * FROM filiales WHERE statut = "active" ORDER BY nom')->fetchAll();
$comptes = $pdo->query('SELECT * FROM plan_comptable ORDER BY code')->fetchAll();

$errors = [];
$data = [
    'filiale_id' => (int)($_GET['filiale'] ?? 0),
    'exercice_id' => (int)($_GET['exercice'] ?? 0),
    'compte_id' => '',
    'montant_devise' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $data = [
        'filiale_id' => (int)($_POST['filiale_id'] ?? 0),
        'exercice_id' => (int)($_POST['exercice_id'] ?? 0),
        'compte_id' => (int)($_POST['compte_id'] ?? 0),
        'montant_devise' => $_POST['montant_devise'] ?? '',
    ];

    if (!$data['filiale_id']) $errors[] = 'Veuillez choisir une filiale.';
    if (!$data['exercice_id']) $errors[] = 'Veuillez choisir un exercice.';
    if (!$data['compte_id']) $errors[] = 'Veuillez choisir un compte.';
    if (!is_numeric($data['montant_devise'])) $errors[] = 'Le montant doit être numérique.';

    $coursCloture = 1.0;
    $coursMoyen = 1.0;
    $compte = null;

    if (!$errors) {
        $chk = $pdo->prepare('SELECT COUNT(*) AS c FROM etats_financiers_filiale WHERE filiale_id=? AND exercice_id=? AND compte_id=?');
        $chk->execute([$data['filiale_id'], $data['exercice_id'], $data['compte_id']]);
        if ((int)$chk->fetch()['c'] > 0) {
            $errors[] = 'Ce compte a déjà été saisi pour cette filiale sur cet exercice. Modifiez-le plutôt.';
        }

        $stmtP = $pdo->prepare('SELECT * FROM participations WHERE filiale_id=? AND exercice_id=?');
        $stmtP->execute([$data['filiale_id'], $data['exercice_id']]);
        $participation = $stmtP->fetch();
        if (!$participation) {
            $errors[] = 'Aucun taux de participation n\'est défini pour cette filiale sur cet exercice. Renseignez-le d\'abord dans le module « Taux de participation ».';
        } else {
            $coursCloture = (float)$participation['cours_cloture'];
            $coursMoyen = (float)$participation['cours_moyen'];
        }

        $stmtC = $pdo->prepare('SELECT * FROM plan_comptable WHERE id = ?');
        $stmtC->execute([$data['compte_id']]);
        $compte = $stmtC->fetch();
    }

    if (!$errors) {
        // Conversion : cours de clôture pour les postes de bilan, cours moyen pour le résultat
        $cours = ($compte['poste_etat'] === 'resultat') ? $coursMoyen : $coursCloture;
        $montantConverti = (float)$data['montant_devise'] * $cours;

        $stmt = $pdo->prepare('
            INSERT INTO etats_financiers_filiale (filiale_id, exercice_id, compte_id, montant_devise, montant_converti)
            VALUES (?,?,?,?,?)
        ');
        $stmt->execute([$data['filiale_id'], $data['exercice_id'], $data['compte_id'], $data['montant_devise'], $montantConverti]);
        flash('success', 'Compte saisi et converti automatiquement (' . formatMontant($montantConverti) . ').');
        redirect('list.php?exercice=' . $data['exercice_id'] . '&filiale=' . $data['filiale_id']);
    }
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <h2 class="page-title mb-4">Saisir un compte de filiale</h2>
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
              <option value="<?= $f['id'] ?>" <?= (string)$data['filiale_id']===(string)$f['id']?'selected':'' ?>><?= e($f['nom']) ?> (<?= e($f['devise_fonctionnelle']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Exercice <span class="text-danger">*</span></label>
          <select name="exercice_id" class="form-select" required>
            <option value="">-- Choisir --</option>
            <?php foreach ($exercices as $ex): ?>
              <option value="<?= $ex['id'] ?>" <?= (string)$data['exercice_id']===(string)$ex['id']?'selected':'' ?>><?= e($ex['libelle']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-8">
          <label class="form-label">Compte <span class="text-danger">*</span></label>
          <select name="compte_id" class="form-select" required>
            <option value="">-- Choisir --</option>
            <?php foreach ($comptes as $c): ?>
              <option value="<?= $c['id'] ?>" <?= (string)$data['compte_id']===(string)$c['id']?'selected':'' ?>><?= e($c['code']) ?> — <?= e($c['libelle']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Montant (devise filiale) <span class="text-danger">*</span></label>
          <input type="number" step="0.01" name="montant_devise" class="form-control" required value="<?= e((string)$data['montant_devise']) ?>">
        </div>
      </div>
      <div class="form-text mt-2">La conversion en devise de consolidation est calculée automatiquement à partir du cours de clôture (postes de bilan) ou du cours moyen (postes de résultat) défini dans le module « Taux de participation ».</div>
      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Enregistrer</button>
        <a href="list.php" class="btn btn-outline-secondary">Annuler</a>
      </div>
    </form>
  </div>
</div>
<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
