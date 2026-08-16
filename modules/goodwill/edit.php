<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('goodwill.manage');

$pdo = getPDO();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT g.*, f.nom AS filiale_nom FROM goodwill g JOIN filiales f ON f.id = g.filiale_id WHERE g.id = ?');
$stmt->execute([$id]);
$gw = $stmt->fetch();
if (!$gw) { flash('danger', 'Goodwill introuvable.'); redirect('list.php'); }

$errors = [];
$data = $gw;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $data['date_acquisition'] = $_POST['date_acquisition'] ?? $gw['date_acquisition'];
    $data['cout_acquisition'] = $_POST['cout_acquisition'] ?? '';
    $data['quote_part_actif_net_acquis'] = $_POST['quote_part_actif_net_acquis'] ?? '';
    $data['duree_amortissement_annees'] = (int)($_POST['duree_amortissement_annees'] ?? 10);
    $data['amortissement_cumule'] = $_POST['amortissement_cumule'] ?? '0';

    if (!is_numeric($data['cout_acquisition'])) $errors[] = 'Coût d\'acquisition invalide.';
    if (!is_numeric($data['quote_part_actif_net_acquis'])) $errors[] = 'Quote-part d\'actif net invalide.';
    if (!is_numeric($data['amortissement_cumule'])) $errors[] = 'Amortissement cumulé invalide.';

    if (!$errors) {
        $goodwillCalcule = (float)$data['cout_acquisition'] - (float)$data['quote_part_actif_net_acquis'];
        $stmt = $pdo->prepare('
            UPDATE goodwill SET date_acquisition=?, cout_acquisition=?, quote_part_actif_net_acquis=?, goodwill_calcule=?, duree_amortissement_annees=?, amortissement_cumule=?
            WHERE id=?
        ');
        $stmt->execute([$data['date_acquisition'], $data['cout_acquisition'], $data['quote_part_actif_net_acquis'], $goodwillCalcule, $data['duree_amortissement_annees'], $data['amortissement_cumule'], $id]);
        flash('success', 'Goodwill mis à jour : ' . formatMontant($goodwillCalcule) . '.');
        redirect('list.php');
    }
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <h2 class="page-title mb-4">Modifier le goodwill — <?= e($gw['filiale_nom']) ?></h2>
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <div class="card-module p-4" style="max-width:640px">
    <form method="post">
      <?= csrfField() ?>
      <input type="hidden" name="id" value="<?= (int)$id ?>">
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Date d'acquisition</label><input type="date" name="date_acquisition" class="form-control" required value="<?= e($data['date_acquisition']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Durée d'amortissement (années)</label><input type="number" min="1" name="duree_amortissement_annees" class="form-control" required value="<?= e((string)$data['duree_amortissement_annees']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Coût d'acquisition</label><input type="number" step="0.01" name="cout_acquisition" class="form-control" required value="<?= e((string)$data['cout_acquisition']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Quote-part actif net acquis</label><input type="number" step="0.01" name="quote_part_actif_net_acquis" class="form-control" required value="<?= e((string)$data['quote_part_actif_net_acquis']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Amortissement cumulé</label><input type="number" step="0.01" name="amortissement_cumule" class="form-control" value="<?= e((string)$data['amortissement_cumule']) ?>"></div>
      </div>
      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Enregistrer</button>
        <a href="list.php" class="btn btn-outline-secondary">Annuler</a>
      </div>
    </form>
  </div>
</div>
<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
