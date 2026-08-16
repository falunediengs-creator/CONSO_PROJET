<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('exercices.manage');

$pdo = getPDO();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM exercices WHERE id = ?');
$stmt->execute([$id]);
$exercice = $stmt->fetch();
if (!$exercice) { flash('danger', 'Exercice introuvable.'); redirect('list.php'); }

$errors = [];
$data = $exercice;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $data = [
        'libelle' => trim($_POST['libelle'] ?? ''),
        'annee' => (int)($_POST['annee'] ?? 0),
        'date_debut' => $_POST['date_debut'] ?? '',
        'date_fin' => $_POST['date_fin'] ?? '',
        'devise_consolidation' => trim($_POST['devise_consolidation'] ?? 'XOF'),
        'statut' => $_POST['statut'] ?? 'ouvert',
    ];
    if ($data['libelle'] === '') $errors[] = 'Le libellé est obligatoire.';
    if ($data['date_debut'] > $data['date_fin']) $errors[] = 'La date de début doit précéder la date de fin.';

    if (!$errors) {
        $chk = $pdo->prepare('SELECT COUNT(*) AS c FROM exercices WHERE annee = ? AND id != ?');
        $chk->execute([$data['annee'], $id]);
        if ((int)$chk->fetch()['c'] > 0) $errors[] = 'Une autre exercice existe déjà pour cette année.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('UPDATE exercices SET libelle=?, annee=?, date_debut=?, date_fin=?, devise_consolidation=?, statut=? WHERE id=?');
        $stmt->execute([$data['libelle'], $data['annee'], $data['date_debut'], $data['date_fin'], $data['devise_consolidation'], $data['statut'], $id]);
        flash('success', 'Exercice mis à jour.');
        redirect('list.php');
    }
    $data['id'] = $id;
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <h2 class="page-title mb-4">Modifier l'exercice — <?= e($exercice['libelle']) ?></h2>
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <div class="card-module p-4" style="max-width:640px">
    <form method="post">
      <?= csrfField() ?>
      <input type="hidden" name="id" value="<?= (int)$id ?>">
      <div class="row g-3">
        <div class="col-md-8"><label class="form-label">Libellé</label><input type="text" name="libelle" class="form-control" required value="<?= e($data['libelle']) ?>"></div>
        <div class="col-md-4"><label class="form-label">Année</label><input type="number" name="annee" class="form-control" required value="<?= e((string)$data['annee']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Date début</label><input type="date" name="date_debut" class="form-control" required value="<?= e($data['date_debut']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Date fin</label><input type="date" name="date_fin" class="form-control" required value="<?= e($data['date_fin']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Devise de consolidation</label><input type="text" name="devise_consolidation" class="form-control" value="<?= e($data['devise_consolidation']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Statut</label>
          <select name="statut" class="form-select">
            <option value="ouvert" <?= $data['statut']==='ouvert'?'selected':'' ?>>Ouvert</option>
            <option value="cloture" <?= $data['statut']==='cloture'?'selected':'' ?>>Clôturé</option>
            <option value="consolide" <?= $data['statut']==='consolide'?'selected':'' ?>>Consolidé</option>
          </select>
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
