<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('plan_comptable.manage');

$pdo = getPDO();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM plan_comptable WHERE id = ?');
$stmt->execute([$id]);
$compte = $stmt->fetch();
if (!$compte) { flash('danger', 'Compte introuvable.'); redirect('list.php'); }

$errors = [];
$data = $compte;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $data = [
        'code' => trim($_POST['code'] ?? ''),
        'libelle' => trim($_POST['libelle'] ?? ''),
        'categorie' => $_POST['categorie'] ?? 'actif',
        'poste_etat' => $_POST['poste_etat'] ?? 'bilan',
    ];
    if ($data['code'] === '') $errors[] = 'Le code est obligatoire.';
    if ($data['libelle'] === '') $errors[] = 'Le libellé est obligatoire.';

    if (!$errors) {
        $chk = $pdo->prepare('SELECT COUNT(*) AS c FROM plan_comptable WHERE code = ? AND id != ?');
        $chk->execute([$data['code'], $id]);
        if ((int)$chk->fetch()['c'] > 0) $errors[] = 'Ce code est déjà utilisé.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('UPDATE plan_comptable SET code=?, libelle=?, categorie=?, poste_etat=? WHERE id=?');
        $stmt->execute([$data['code'], $data['libelle'], $data['categorie'], $data['poste_etat'], $id]);
        flash('success', 'Compte mis à jour.');
        redirect('list.php');
    }
    $data['id'] = $id;
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <h2 class="page-title mb-4">Modifier le compte — <?= e($compte['code']) ?></h2>
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <div class="card-module p-4" style="max-width:560px">
    <form method="post">
      <?= csrfField() ?>
      <input type="hidden" name="id" value="<?= (int)$id ?>">
      <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Code</label><input type="text" name="code" class="form-control" required maxlength="10" value="<?= e($data['code']) ?>"></div>
        <div class="col-md-8"><label class="form-label">Libellé</label><input type="text" name="libelle" class="form-control" required value="<?= e($data['libelle']) ?>"></div>
        <div class="col-md-6">
          <label class="form-label">Catégorie</label>
          <select name="categorie" class="form-select">
            <?php foreach (['actif'=>'Actif','passif'=>'Passif','charge'=>'Charge','produit'=>'Produit','capitaux_propres'=>'Capitaux propres'] as $k=>$v): ?>
              <option value="<?= $k ?>" <?= $data['categorie']===$k?'selected':'' ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">État financier</label>
          <select name="poste_etat" class="form-select">
            <option value="bilan" <?= $data['poste_etat']==='bilan'?'selected':'' ?>>Bilan</option>
            <option value="resultat" <?= $data['poste_etat']==='resultat'?'selected':'' ?>>Compte de résultat</option>
            <option value="cp" <?= $data['poste_etat']==='cp'?'selected':'' ?>>Variation des capitaux propres</option>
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
