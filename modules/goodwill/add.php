<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('goodwill.manage');

$pdo = getPDO();
// Filiales sans goodwill existant (contrainte UNIQUE sur filiale_id)
$filiales = $pdo->query('
    SELECT f.* FROM filiales f
    WHERE f.statut = "active" AND f.id NOT IN (SELECT filiale_id FROM goodwill)
    ORDER BY f.nom
')->fetchAll();

$errors = [];
$data = ['filiale_id'=>'', 'date_acquisition'=>date('Y-m-d'), 'cout_acquisition'=>'', 'quote_part_actif_net_acquis'=>'', 'duree_amortissement_annees'=>'10'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $data = [
        'filiale_id' => (int)($_POST['filiale_id'] ?? 0),
        'date_acquisition' => $_POST['date_acquisition'] ?? date('Y-m-d'),
        'cout_acquisition' => $_POST['cout_acquisition'] ?? '',
        'quote_part_actif_net_acquis' => $_POST['quote_part_actif_net_acquis'] ?? '',
        'duree_amortissement_annees' => (int)($_POST['duree_amortissement_annees'] ?? 10),
    ];

    if (!$data['filiale_id']) $errors[] = 'Veuillez choisir une filiale.';
    if (!is_numeric($data['cout_acquisition'])) $errors[] = 'Le coût d\'acquisition doit être numérique.';
    if (!is_numeric($data['quote_part_actif_net_acquis'])) $errors[] = 'La quote-part d\'actif net acquis doit être numérique.';
    if ($data['duree_amortissement_annees'] < 1) $errors[] = 'La durée d\'amortissement doit être d\'au moins 1 an.';

    if (!$errors) {
        // Goodwill = Coût d'acquisition - Quote-part de l'actif net réévalué acquis
        // (peut être négatif = badwill, comptabilisé immédiatement en résultat par le moteur)
        $goodwillCalcule = (float)$data['cout_acquisition'] - (float)$data['quote_part_actif_net_acquis'];

        $stmt = $pdo->prepare('
            INSERT INTO goodwill (filiale_id, date_acquisition, cout_acquisition, quote_part_actif_net_acquis, goodwill_calcule, duree_amortissement_annees, amortissement_cumule)
            VALUES (?,?,?,?,?,?,0)
        ');
        $stmt->execute([$data['filiale_id'], $data['date_acquisition'], $data['cout_acquisition'], $data['quote_part_actif_net_acquis'], $goodwillCalcule, $data['duree_amortissement_annees']]);
        flash('success', 'Goodwill calculé et enregistré : ' . formatMontant($goodwillCalcule) . ($goodwillCalcule < 0 ? ' (badwill)' : '') . '.');
        redirect('list.php');
    }
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <h2 class="page-title mb-4">Nouveau goodwill</h2>
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <div class="card-module p-4" style="max-width:640px">
    <form method="post">
      <?= csrfField() ?>
      <div class="row g-3">
        <div class="col-12">
          <label class="form-label">Filiale <span class="text-danger">*</span></label>
          <select name="filiale_id" class="form-select" required>
            <option value="">-- Choisir --</option>
            <?php foreach ($filiales as $f): ?><option value="<?= $f['id'] ?>" <?= (string)$data['filiale_id']===(string)$f['id']?'selected':'' ?>><?= e($f['nom']) ?></option><?php endforeach; ?>
          </select>
          <?php if (!$filiales): ?><div class="form-text text-warning">Toutes les filiales actives possèdent déjà un goodwill enregistré.</div><?php endif; ?>
        </div>
        <div class="col-md-6">
          <label class="form-label">Date d'acquisition <span class="text-danger">*</span></label>
          <input type="date" name="date_acquisition" class="form-control" required value="<?= e($data['date_acquisition']) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Durée d'amortissement (années) <span class="text-danger">*</span></label>
          <input type="number" min="1" name="duree_amortissement_annees" class="form-control" required value="<?= e((string)$data['duree_amortissement_annees']) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Coût d'acquisition des titres <span class="text-danger">*</span></label>
          <input type="number" step="0.01" name="cout_acquisition" class="form-control" required value="<?= e((string)$data['cout_acquisition']) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Quote-part d'actif net réévalué acquis <span class="text-danger">*</span></label>
          <input type="number" step="0.01" name="quote_part_actif_net_acquis" class="form-control" required value="<?= e((string)$data['quote_part_actif_net_acquis']) ?>">
        </div>
      </div>
      <div class="form-text mt-2">Le goodwill est calculé automatiquement : Coût d'acquisition − Quote-part d'actif net réévalué. Un résultat négatif (badwill) est comptabilisé immédiatement en produit lors de la consolidation.</div>
      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Enregistrer</button>
        <a href="list.php" class="btn btn-outline-secondary">Annuler</a>
      </div>
    </form>
  </div>
</div>
<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
