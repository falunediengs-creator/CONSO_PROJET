<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('filiales.manage');

$pdo = getPDO();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM filiales WHERE id = ?');
$stmt->execute([$id]);
$filiale = $stmt->fetch();
if (!$filiale) {
    flash('danger', 'Filiale introuvable.');
    redirect('list.php');
}

$errors = [];
$data = $filiale;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $data = [
        'code' => trim($_POST['code'] ?? ''),
        'nom' => trim($_POST['nom'] ?? ''),
        'pays' => trim($_POST['pays'] ?? ''),
        'secteur_activite' => trim($_POST['secteur_activite'] ?? ''),
        'devise_fonctionnelle' => trim($_POST['devise_fonctionnelle'] ?? 'XOF'),
        'capital_social' => $_POST['capital_social'] ?? '0',
        'date_entree_perimetre' => $_POST['date_entree_perimetre'] ?? date('Y-m-d'),
        'date_sortie_perimetre' => $_POST['date_sortie_perimetre'] ?: null,
        'statut' => $_POST['statut'] ?? 'active',
        'notes' => trim($_POST['notes'] ?? ''),
    ];

    if ($data['code'] === '') $errors[] = 'Le code de la filiale est obligatoire.';
    if ($data['nom'] === '') $errors[] = 'Le nom de la filiale est obligatoire.';
    if (!is_numeric($data['capital_social'])) $errors[] = 'Le capital social doit être numérique.';

    if (!$errors) {
        $chk = $pdo->prepare('SELECT COUNT(*) AS c FROM filiales WHERE code = ? AND id != ?');
        $chk->execute([$data['code'], $id]);
        if ((int)$chk->fetch()['c'] > 0) {
            $errors[] = 'Ce code de filiale est déjà utilisé par une autre filiale.';
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare('
            UPDATE filiales SET code=?, nom=?, pays=?, secteur_activite=?, devise_fonctionnelle=?,
            capital_social=?, date_entree_perimetre=?, date_sortie_perimetre=?, statut=?, notes=?
            WHERE id=?
        ');
        $stmt->execute([
            $data['code'], $data['nom'], $data['pays'], $data['secteur_activite'], $data['devise_fonctionnelle'],
            $data['capital_social'], $data['date_entree_perimetre'], $data['date_sortie_perimetre'], $data['statut'], $data['notes'], $id,
        ]);
        flash('success', 'Filiale mise à jour avec succès.');
        redirect('list.php');
    }
    $data['id'] = $id;
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <h2 class="page-title mb-4">Modifier la filiale — <?= e($filiale['nom']) ?></h2>
  <?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>
  <div class="card-module p-4" style="max-width:760px">
    <form method="post" class="needs-validation" novalidate>
      <?= csrfField() ?>
      <input type="hidden" name="id" value="<?= (int)$id ?>">
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Code <span class="text-danger">*</span></label>
          <input type="text" name="code" class="form-control" required maxlength="20" value="<?= e($data['code']) ?>">
        </div>
        <div class="col-md-8">
          <label class="form-label">Nom de la filiale <span class="text-danger">*</span></label>
          <input type="text" name="nom" class="form-control" required maxlength="150" value="<?= e($data['nom']) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Pays <span class="text-danger">*</span></label>
          <input type="text" name="pays" class="form-control" required value="<?= e($data['pays']) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Secteur d'activité</label>
          <input type="text" name="secteur_activite" class="form-control" value="<?= e($data['secteur_activite']) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Devise fonctionnelle</label>
          <input type="text" name="devise_fonctionnelle" class="form-control" maxlength="10" value="<?= e($data['devise_fonctionnelle']) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Capital social</label>
          <input type="number" step="0.01" name="capital_social" class="form-control" value="<?= e((string)$data['capital_social']) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Entrée périmètre</label>
          <input type="date" name="date_entree_perimetre" class="form-control" value="<?= e($data['date_entree_perimetre']) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Sortie périmètre</label>
          <input type="date" name="date_sortie_perimetre" class="form-control" value="<?= e($data['date_sortie_perimetre'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Statut</label>
          <select name="statut" class="form-select">
            <option value="active" <?= $data['statut']==='active'?'selected':'' ?>>Active</option>
            <option value="sortie" <?= $data['statut']==='sortie'?'selected':'' ?>>Sortie du périmètre</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Notes</label>
          <textarea name="notes" class="form-control" rows="3"><?= e($data['notes']) ?></textarea>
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
