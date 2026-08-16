<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/includes/ConsolidationEngine.php';
exigerRole('consolidation.view');

$pdo = getPDO();
$exercices = $pdo->query('SELECT * FROM exercices ORDER BY annee DESC')->fetchAll();
$exerciceId = (int)($_GET['exercice'] ?? ($exercices[0]['id'] ?? 0));

$resultatRun = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'lancer') {
    exigerRole('consolidation.run');
    csrfVerify();
    $exerciceId = (int)$_POST['exercice_id'];

    try {
        $engine = new ConsolidationEngine($pdo, $exerciceId);
        $resultatRun = $engine->run();
        $pdo->prepare('UPDATE exercices SET statut = "consolide" WHERE id = ?')->execute([$exerciceId]);
        flash('success', 'Consolidation calculée avec succès pour l\'exercice sélectionné. ' . count($resultatRun['log']) . ' écritures générées.');
        redirect('run.php?exercice=' . $exerciceId);
    } catch (Throwable $e) {
        flash('danger', 'Erreur lors de la consolidation : ' . $e->getMessage());
    }
}

// Journal des écritures existantes pour cet exercice
$stmt = $pdo->prepare('
    SELECT ec.*, f.nom AS filiale_nom
    FROM ecritures_consolidation ec
    LEFT JOIN filiales f ON f.id = ec.filiale_id
    WHERE ec.exercice_id = ?
    ORDER BY ec.id
');
$stmt->execute([$exerciceId]);
$ecritures = $stmt->fetchAll();

$typeLabels = [
    'homogeneisation' => 'Homogénéisation / cumul',
    'elimination_creance_dette' => 'Élim. créances/dettes',
    'elimination_ca_intragroupe' => 'Élim. CA intra-groupe',
    'elimination_marge_stock' => 'Élim. marge sur stock',
    'elimination_dividende' => 'Élim. dividende',
    'constatation_goodwill' => 'Constatation goodwill',
    'amortissement_goodwill' => 'Amortissement goodwill',
    'interets_minoritaires' => 'Intérêts minoritaires',
    'ecart_conversion' => 'Écart de conversion',
];

$stmtCheck = $pdo->prepare('SELECT COUNT(*) AS c FROM resultats_consolides WHERE exercice_id = ?');
$stmtCheck->execute([$exerciceId]);
$dejaConsolide = (int)$stmtCheck->fetch()['c'] > 0;

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
      <h2 class="page-title mb-1">Moteur de consolidation</h2>
      <p class="text-muted mb-0">Exécute l'ensemble des étapes de consolidation (SYSCOHADA Révisé) pour l'exercice sélectionné.</p>
    </div>
    <form method="get" class="d-flex align-items-center gap-2">
      <select name="exercice" class="form-select form-select-sm" onchange="this.form.submit()">
        <?php foreach ($exercices as $ex): ?>
          <option value="<?= $ex['id'] ?>" <?= (int)$ex['id']===(int)$exerciceId?'selected':'' ?>><?= e($ex['libelle']) ?> (<?= e($ex['statut']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>

  <div class="card-module p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
      <div>
        <h6 class="mb-1">Étapes appliquées par le moteur :</h6>
        <ol class="small text-muted mb-0 ps-3">
          <li>Homogénéisation et conversion des comptes filiales (cours clôture / cours moyen)</li>
          <li>Cumul selon la méthode (intégration globale, proportionnelle, mise en équivalence)</li>
          <li>Élimination des créances/dettes réciproques</li>
          <li>Élimination des ventes/achats intra-groupe</li>
          <li>Élimination des marges internes sur stocks (avec impôt différé)</li>
          <li>Élimination des dividendes intra-groupe</li>
          <li>Constatation et amortissement du goodwill</li>
          <li>Calcul des intérêts minoritaires</li>
          <li>Intégration des écarts de conversion en capitaux propres</li>
        </ol>
      </div>
      <?php if (userCan('consolidation.run')): ?>
      <form method="post" class="text-center">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="lancer">
        <input type="hidden" name="exercice_id" value="<?= (int)$exerciceId ?>">
        <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-calculator"></i> Lancer la consolidation</button>
        <div class="form-text mt-1">Recalcule l'intégralité du journal pour cet exercice.</div>
      </form>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($dejaConsolide): ?>
  <div class="d-flex gap-2 mb-4">
    <a href="bilan.php?exercice=<?= (int)$exerciceId ?>" class="btn btn-outline-primary"><i class="bi bi-file-earmark-bar-graph"></i> Bilan consolidé</a>
    <a href="resultat.php?exercice=<?= (int)$exerciceId ?>" class="btn btn-outline-primary"><i class="bi bi-graph-up"></i> Compte de résultat consolidé</a>
    <?php if (userCan('consolidation.export')): ?>
      <a href="export_pdf.php?exercice=<?= (int)$exerciceId ?>" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf"></i> Export PDF</a>
      <a href="export_excel.php?exercice=<?= (int)$exerciceId ?>" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel"></i> Export Excel</a>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <div class="card-module p-3">
    <h6 class="chart-title">Journal des écritures de consolidation (<?= count($ecritures) ?>)</h6>
    <div class="table-responsive" style="max-height:520px; overflow-y:auto;">
      <table class="table table-sm align-middle mb-0">
        <thead class="sticky-top bg-white"><tr><th>Type</th><th>Filiale</th><th>Débit</th><th>Crédit</th><th class="text-end">Montant</th><th>Justification</th></tr></thead>
        <tbody>
        <?php foreach ($ecritures as $ec): ?>
          <tr>
            <td><span class="badge bg-light text-dark border"><?= e($typeLabels[$ec['type_ecriture']] ?? $ec['type_ecriture']) ?></span></td>
            <td><?= e($ec['filiale_nom'] ?? '—') ?></td>
            <td class="small"><?= e($ec['compte_debit']) ?></td>
            <td class="small"><?= e($ec['compte_credit']) ?></td>
            <td class="text-end fw-semibold"><?= formatMontant($ec['montant']) ?></td>
            <td class="small text-muted"><?= e($ec['justification']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$ecritures): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Aucune écriture — lancez la consolidation pour cet exercice.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
