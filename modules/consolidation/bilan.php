<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('consolidation.view');

$pdo = getPDO();
$exerciceId = (int)($_GET['exercice'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM exercices WHERE id = ?');
$stmt->execute([$exerciceId]);
$exercice = $stmt->fetch();
if (!$exercice) { flash('danger', 'Exercice introuvable.'); redirect('run.php'); }

$stmt = $pdo->prepare('
    SELECT rc.montant_consolide, pc.code, pc.libelle, pc.categorie
    FROM resultats_consolides rc JOIN plan_comptable pc ON pc.id = rc.compte_id
    WHERE rc.exercice_id = ? AND pc.poste_etat = "bilan"
    ORDER BY pc.code
');
$stmt->execute([$exerciceId]);
$lignes = $stmt->fetchAll();

if (!$lignes) {
    flash('warning', 'La consolidation n\'a pas encore été calculée pour cet exercice.');
    redirect('run.php?exercice=' . $exerciceId);
}

$actif = array_filter($lignes, fn($l) => $l['categorie'] === 'actif');
$passifDettes = array_filter($lignes, fn($l) => $l['categorie'] === 'passif');
$capitauxPropres = array_filter($lignes, fn($l) => $l['categorie'] === 'capitaux_propres');

$totalActif = array_sum(array_column($actif, 'montant_consolide'));
$totalDettes = array_sum(array_column($passifDettes, 'montant_consolide'));
$totalCP = array_sum(array_column($capitauxPropres, 'montant_consolide'));

$stmtIm = $pdo->prepare('SELECT SUM(interets_minoritaires_bilan) AS total FROM interets_minoritaires WHERE exercice_id = ?');
$stmtIm->execute([$exerciceId]);
$interetsMinoritaires = (float)($stmtIm->fetch()['total'] ?? 0);

$totalPassif = $totalDettes + $totalCP + $interetsMinoritaires;

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h2 class="page-title mb-1">Bilan consolidé — <?= e($exercice['libelle']) ?></h2>
      <p class="text-muted mb-0">Devise de consolidation : <?= e($exercice['devise_consolidation']) ?></p>
    </div>
    <div class="d-flex gap-2">
      <a href="run.php?exercice=<?= (int)$exerciceId ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
      <?php if (userCan('consolidation.export')): ?>
        <a href="export_pdf.php?exercice=<?= (int)$exerciceId ?>" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-lg-6">
      <div class="card-module p-4">
        <h6 class="chart-title">ACTIF</h6>
        <table class="table table-sm align-middle mb-0">
          <tbody>
          <?php foreach ($actif as $l): ?>
            <tr><td><?= e($l['code']) ?> — <?= e($l['libelle']) ?></td><td class="text-end"><?= formatMontant($l['montant_consolide'], $exercice['devise_consolidation']) ?></td></tr>
          <?php endforeach; ?>
          </tbody>
          <tfoot><tr class="fw-bold border-top"><td>TOTAL ACTIF</td><td class="text-end"><?= formatMontant($totalActif, $exercice['devise_consolidation']) ?></td></tr></tfoot>
        </table>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card-module p-4">
        <h6 class="chart-title">PASSIF</h6>
        <table class="table table-sm align-middle mb-0">
          <tbody>
            <tr><td colspan="2" class="fw-semibold text-muted small pt-2">Capitaux propres (part du groupe)</td></tr>
            <?php foreach ($capitauxPropres as $l): ?>
              <tr><td><?= e($l['code']) ?> — <?= e($l['libelle']) ?></td><td class="text-end"><?= formatMontant($l['montant_consolide'], $exercice['devise_consolidation']) ?></td></tr>
            <?php endforeach; ?>
            <tr><td class="fw-semibold">Total capitaux propres — part du groupe</td><td class="text-end fw-semibold"><?= formatMontant($totalCP, $exercice['devise_consolidation']) ?></td></tr>
            <tr><td>Intérêts minoritaires</td><td class="text-end"><?= formatMontant($interetsMinoritaires, $exercice['devise_consolidation']) ?></td></tr>
            <tr><td colspan="2" class="fw-semibold text-muted small pt-3">Dettes</td></tr>
            <?php foreach ($passifDettes as $l): ?>
              <tr><td><?= e($l['code']) ?> — <?= e($l['libelle']) ?></td><td class="text-end"><?= formatMontant($l['montant_consolide'], $exercice['devise_consolidation']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot><tr class="fw-bold border-top"><td>TOTAL PASSIF</td><td class="text-end"><?= formatMontant($totalPassif, $exercice['devise_consolidation']) ?></td></tr></tfoot>
        </table>
      </div>
    </div>
  </div>

  <div class="mt-3">
    <?php $ecart = round($totalActif - $totalPassif, 0); ?>
    <?php if (abs($ecart) < 1): ?>
      <div class="alert alert-success py-2"><i class="bi bi-check-circle"></i> Le bilan consolidé est équilibré.</div>
    <?php else: ?>
      <div class="alert alert-warning py-2"><i class="bi bi-exclamation-triangle"></i> Écart Actif/Passif détecté : <?= formatMontant($ecart, $exercice['devise_consolidation']) ?>. Vérifiez la saisie et les retraitements.</div>
    <?php endif; ?>
  </div>
</div>
<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
