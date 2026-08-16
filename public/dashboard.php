<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/ConsolidationEngine.php';
exigerRole('dashboard.view');

$pdo = getPDO();

// Exercice sélectionné (par défaut le plus récent)
$exerciceId = isset($_GET['exercice']) ? (int)$_GET['exercice'] : null;
$exercices = $pdo->query('SELECT * FROM exercices ORDER BY annee DESC')->fetchAll();
if (!$exerciceId && $exercices) {
    $exerciceId = $exercices[0]['id'];
}
$exercice = null;
foreach ($exercices as $ex) {
    if ((int)$ex['id'] === (int)$exerciceId) { $exercice = $ex; break; }
}

// Périmètre
$stmtPerim = $pdo->prepare('
    SELECT p.*, f.nom AS filiale_nom, f.pays, f.devise_fonctionnelle
    FROM participations p JOIN filiales f ON f.id = p.filiale_id
    WHERE p.exercice_id = ? AND f.statut = "active" ORDER BY f.nom
');
$stmtPerim->execute([$exerciceId]);
$perimetre = $stmtPerim->fetchAll();

$nbFiliales = count($perimetre);
$nbParMethode = ['integration_globale' => 0, 'integration_proportionnelle' => 0, 'mise_en_equivalence' => 0];
foreach ($perimetre as $p) {
    $nbParMethode[$p['methode_consolidation']] = ($nbParMethode[$p['methode_consolidation']] ?? 0) + 1;
}

// Résultats consolidés (si la consolidation a déjà été lancée pour cet exercice)
$stmtRes = $pdo->prepare('
    SELECT rc.montant_consolide, pc.code, pc.libelle, pc.categorie
    FROM resultats_consolides rc JOIN plan_comptable pc ON pc.id = rc.compte_id
    WHERE rc.exercice_id = ?
');
$stmtRes->execute([$exerciceId]);
$resultats = $stmtRes->fetchAll();

$parCode = [];
foreach ($resultats as $r) {
    $parCode[$r['code']] = (float)$r['montant_consolide'];
}
$consolidationLancee = !empty($resultats);

$get = fn($code) => $parCode[$code] ?? 0.0;

$totalActif = $get('21') + $get('26') + $get('31') + $get('41') + $get('52');
$capitauxPropres = $get('10') + $get('11') + $get('12');
$totalDettes = $get('16') + $get('40');
$ventes = $get('70');
$resultatNet = $ventes - ($get('60') + $get('61') + $get('66') + $get('68') + $get('87')) + $get('77');

// Goodwill net total
$goodwillNet = 0.0;
$stmtGw = $pdo->query('SELECT SUM(goodwill_calcule - amortissement_cumule) AS total FROM goodwill');
$goodwillNet = (float)($stmtGw->fetch()['total'] ?? 0);

// Intérêts minoritaires totaux (exercice courant)
$stmtIm = $pdo->prepare('SELECT SUM(interets_minoritaires_bilan) AS total FROM interets_minoritaires WHERE exercice_id = ?');
$stmtIm->execute([$exerciceId]);
$interetsMinoritairesTotal = (float)($stmtIm->fetch()['total'] ?? 0);

// Total des éliminations intra-groupe de l'exercice
$stmtElim = $pdo->prepare("SELECT COUNT(*) AS nb, COALESCE(SUM(montant),0) AS total FROM operations_reciproques WHERE exercice_id = ?");
$stmtElim->execute([$exerciceId]);
$eliminations = $stmtElim->fetch();

// Historique du résultat net consolidé (tous exercices consolidés)
$histo = $pdo->query('
    SELECT e.annee, e.id, rc.montant_consolide, pc.code
    FROM resultats_consolides rc
    JOIN exercices e ON e.id = rc.exercice_id
    JOIN plan_comptable pc ON pc.id = rc.compte_id
    WHERE pc.code IN ("70","60","61","66","68","77","87")
    ORDER BY e.annee
')->fetchAll();
$parExerciceCode = [];
foreach ($histo as $h) {
    $parExerciceCode[$h['annee']][$h['code']] = (float)$h['montant_consolide'];
}
$labelsAnnees = [];
$dataResultat = [];
foreach ($parExerciceCode as $annee => $codes) {
    $labelsAnnees[] = $annee;
    $r = ($codes['70'] ?? 0) - (($codes['60'] ?? 0) + ($codes['61'] ?? 0) + ($codes['66'] ?? 0) + ($codes['68'] ?? 0) + ($codes['87'] ?? 0)) + ($codes['77'] ?? 0);
    $dataResultat[] = round($r, 0);
}

// Diagnostics automatiques
$diagnostics = [];
if ($consolidationLancee) {
    $comptesTotaux = [];
    $stmtIds = $pdo->prepare('SELECT compte_id, montant_consolide FROM resultats_consolides WHERE exercice_id = ?');
    $stmtIds->execute([$exerciceId]);
    foreach ($stmtIds->fetchAll() as $row) {
        $comptesTotaux[$row['compte_id']] = (float)$row['montant_consolide'];
    }
    $engine = new ConsolidationEngine($pdo, $exerciceId);
    $diagnostics = $engine->diagnostics($comptesTotaux);
}

include dirname(__DIR__) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
      <h2 class="page-title mb-1">Tableau de bord consolidé</h2>
      <p class="text-muted mb-0">Vue d'ensemble du périmètre et des indicateurs clés du groupe.</p>
    </div>
    <form method="get" class="d-flex align-items-center gap-2">
      <label class="form-label mb-0 small text-muted">Exercice</label>
      <select name="exercice" class="form-select form-select-sm" onchange="this.form.submit()" style="width:auto">
        <?php foreach ($exercices as $ex): ?>
          <option value="<?= $ex['id'] ?>" <?= (int)$ex['id'] === (int)$exerciceId ? 'selected' : '' ?>><?= e($ex['libelle']) ?> (<?= e($ex['statut']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>

  <?php if (!$consolidationLancee): ?>
    <div class="alert alert-warning shadow-sm">
      <i class="bi bi-exclamation-triangle"></i>
      La consolidation n'a pas encore été calculée pour cet exercice.
      <a href="<?= BASE_URL ?>/modules/consolidation/run.php?exercice=<?= (int)$exerciceId ?>" class="alert-link">Lancer la consolidation</a> pour alimenter les indicateurs ci-dessous.
    </div>
  <?php endif; ?>

  <!-- KPI -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-lg-2">
      <div class="kpi-card">
        <div class="kpi-icon bg-primary-subtle text-primary"><i class="bi bi-diagram-3"></i></div>
        <div class="kpi-value"><?= $nbFiliales ?></div>
        <div class="kpi-label">Filiales dans le périmètre</div>
      </div>
    </div>
    <div class="col-6 col-lg-2">
      <div class="kpi-card">
        <div class="kpi-icon bg-success-subtle text-success"><i class="bi bi-bank"></i></div>
        <div class="kpi-value"><?= formatMontant($totalActif) ?></div>
        <div class="kpi-label">Total actif consolidé</div>
      </div>
    </div>
    <div class="col-6 col-lg-2">
      <div class="kpi-card">
        <div class="kpi-icon bg-<?= $resultatNet >= 0 ? 'success' : 'danger' ?>-subtle text-<?= $resultatNet >= 0 ? 'success' : 'danger' ?>"><i class="bi bi-graph-up-arrow"></i></div>
        <div class="kpi-value"><?= formatMontant($resultatNet) ?></div>
        <div class="kpi-label">Résultat net consolidé</div>
      </div>
    </div>
    <div class="col-6 col-lg-2">
      <div class="kpi-card">
        <div class="kpi-icon bg-warning-subtle text-warning"><i class="bi bi-arrow-left-right"></i></div>
        <div class="kpi-value"><?= formatMontant($eliminations['total'] ?? 0) ?></div>
        <div class="kpi-label"><?= (int)($eliminations['nb'] ?? 0) ?> éliminations intra-groupe</div>
      </div>
    </div>
    <div class="col-6 col-lg-2">
      <div class="kpi-card">
        <div class="kpi-icon bg-info-subtle text-info"><i class="bi bi-award"></i></div>
        <div class="kpi-value"><?= formatMontant($goodwillNet) ?></div>
        <div class="kpi-label">Goodwill net (groupe)</div>
      </div>
    </div>
    <div class="col-6 col-lg-2">
      <div class="kpi-card">
        <div class="kpi-icon bg-secondary-subtle text-secondary"><i class="bi bi-people"></i></div>
        <div class="kpi-value"><?= formatMontant($interetsMinoritairesTotal) ?></div>
        <div class="kpi-label">Intérêts minoritaires</div>
      </div>
    </div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-lg-4">
      <div class="chart-card">
        <h6 class="chart-title">Répartition des filiales par méthode</h6>
        <canvas id="chartMethodes" height="220"></canvas>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="chart-card">
        <h6 class="chart-title">Évolution du résultat net consolidé</h6>
        <canvas id="chartResultat" height="220"></canvas>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="chart-card">
        <h6 class="chart-title">Structure du bilan consolidé (<?= e($exercice['libelle'] ?? '') ?>)</h6>
        <canvas id="chartBilan" height="220"></canvas>
      </div>
    </div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-lg-7">
      <div class="table-card">
        <h6 class="chart-title">Périmètre de consolidation</h6>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Filiale</th><th>Pays</th><th>% Intérêt</th><th>% Contrôle</th><th>Méthode</th></tr></thead>
            <tbody>
            <?php foreach ($perimetre as $p): ?>
              <tr>
                <td><?= e($p['filiale_nom']) ?></td>
                <td><?= e($p['pays']) ?></td>
                <td><?= formatPourcentage($p['taux_interet']) ?></td>
                <td><?= formatPourcentage($p['taux_controle']) ?></td>
                <td><?= badgeMethode($p['methode_consolidation']) ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$perimetre): ?>
              <tr><td colspan="5" class="text-center text-muted py-3">Aucune filiale dans le périmètre pour cet exercice.</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="table-card">
        <h6 class="chart-title">Diagnostic automatique</h6>
        <?php if (!$diagnostics): ?>
          <p class="text-muted small mb-0">Le diagnostic sera disponible après le calcul de la consolidation.</p>
        <?php endif; ?>
        <?php foreach ($diagnostics as $d):
          $niveauClass = ['positive' => 'success', 'attention' => 'warning', 'alerte' => 'danger'][$d['niveau']];
          $niveauLabel = ['positive' => 'Situation positive', 'attention' => 'Attention', 'alerte' => 'Alerte'][$d['niveau']];
        ?>
          <div class="diagnostic-item border-start border-<?= $niveauClass ?> border-3 mb-2 ps-3 py-1">
            <div class="d-flex justify-content-between">
              <strong><?= e($d['indicateur']) ?></strong>
              <span class="badge bg-<?= $niveauClass ?>"><?= $niveauLabel ?></span>
            </div>
            <div class="small text-muted"><?= number_format($d['valeur'], 1, ',', ' ') ?>% — <?= e($d['commentaire']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
const chartMethodes = new Chart(document.getElementById('chartMethodes'), {
  type: 'doughnut',
  data: {
    labels: ['Intégration globale', 'Intégration proportionnelle', 'Mise en équivalence'],
    datasets: [{
      data: [<?= $nbParMethode['integration_globale'] ?>, <?= $nbParMethode['integration_proportionnelle'] ?>, <?= $nbParMethode['mise_en_equivalence'] ?>],
      backgroundColor: ['#2563eb', '#0ea5e9', '#94a3b8']
    }]
  },
  options: { plugins: { legend: { position: 'bottom' } } }
});

const chartResultat = new Chart(document.getElementById('chartResultat'), {
  type: 'line',
  data: {
    labels: <?= json_encode($labelsAnnees) ?>,
    datasets: [{
      label: 'Résultat net consolidé',
      data: <?= json_encode($dataResultat) ?>,
      borderColor: '#2563eb',
      backgroundColor: 'rgba(37,99,235,0.12)',
      fill: true,
      tension: 0.3
    }]
  },
  options: { plugins: { legend: { display: false } }, scales: { y: { ticks: { callback: v => (v/1e6)+'M' } } } }
});

const chartBilan = new Chart(document.getElementById('chartBilan'), {
  type: 'bar',
  data: {
    labels: ['Immobilisations', 'Stocks', 'Clients', 'Trésorerie', 'Capitaux propres', 'Dettes'],
    datasets: [{
      label: 'Montant',
      data: [
        <?= $get('21') + $get('26') ?>, <?= $get('31') ?>, <?= $get('41') ?>, <?= $get('52') ?>,
        <?= $capitauxPropres ?>, <?= $totalDettes ?>
      ],
      backgroundColor: ['#2563eb','#0ea5e9','#38bdf8','#93c5fd','#16a34a','#f59e0b']
    }]
  },
  options: { plugins: { legend: { display: false } }, scales: { y: { ticks: { callback: v => (v/1e6)+'M' } } } }
});
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
