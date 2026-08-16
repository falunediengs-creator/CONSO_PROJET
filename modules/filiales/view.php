<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('filiales.view');

$pdo = getPDO();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM filiales WHERE id = ?');
$stmt->execute([$id]);
$filiale = $stmt->fetch();
if (!$filiale) {
    flash('danger', 'Filiale introuvable.');
    redirect('list.php');
}

$stmtPart = $pdo->prepare('
    SELECT p.*, e.libelle AS exercice_libelle FROM participations p
    JOIN exercices e ON e.id = p.exercice_id
    WHERE p.filiale_id = ? ORDER BY e.annee DESC
');
$stmtPart->execute([$id]);
$participations = $stmtPart->fetchAll();

$stmtGw = $pdo->prepare('SELECT * FROM goodwill WHERE filiale_id = ?');
$stmtGw->execute([$id]);
$goodwill = $stmtGw->fetch();

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="page-title mb-0"><?= e($filiale['nom']) ?> <span class="badge bg-light text-dark border"><?= e($filiale['code']) ?></span></h2>
    <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
  </div>

  <div class="row g-3">
    <div class="col-lg-4">
      <div class="card-module p-4">
        <h6 class="chart-title">Informations générales</h6>
        <table class="table table-borderless table-sm mb-0">
          <tr><th class="text-muted">Pays</th><td><?= e($filiale['pays']) ?></td></tr>
          <tr><th class="text-muted">Secteur</th><td><?= e($filiale['secteur_activite']) ?></td></tr>
          <tr><th class="text-muted">Devise</th><td><?= e($filiale['devise_fonctionnelle']) ?></td></tr>
          <tr><th class="text-muted">Capital social</th><td><?= formatMontant($filiale['capital_social'], $filiale['devise_fonctionnelle']) ?></td></tr>
          <tr><th class="text-muted">Entrée périmètre</th><td><?= formatDate($filiale['date_entree_perimetre']) ?></td></tr>
          <tr><th class="text-muted">Sortie périmètre</th><td><?= formatDate($filiale['date_sortie_perimetre']) ?></td></tr>
          <tr><th class="text-muted">Statut</th><td><?= $filiale['statut'] === 'active' ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Sortie</span>' ?></td></tr>
        </table>
        <?php if ($filiale['notes']): ?><hr><p class="small text-muted mb-0"><?= nl2br(e($filiale['notes'])) ?></p><?php endif; ?>
      </div>
    </div>
    <div class="col-lg-8">
      <div class="card-module p-4 mb-3">
        <h6 class="chart-title">Historique des taux de participation</h6>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Exercice</th><th>% Intérêt</th><th>% Contrôle</th><th>Méthode</th><th>Cours clôture</th><th>Cours moyen</th></tr></thead>
            <tbody>
            <?php foreach ($participations as $p): ?>
              <tr>
                <td><?= e($p['exercice_libelle']) ?></td>
                <td><?= formatPourcentage($p['taux_interet']) ?></td>
                <td><?= formatPourcentage($p['taux_controle']) ?></td>
                <td><?= badgeMethode($p['methode_consolidation']) ?></td>
                <td><?= number_format($p['cours_cloture'], 4, ',', ' ') ?></td>
                <td><?= number_format($p['cours_moyen'], 4, ',', ' ') ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$participations): ?>
              <tr><td colspan="6" class="text-center text-muted py-3">Aucun taux de participation renseigné.</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php if ($goodwill): ?>
      <div class="card-module p-4">
        <h6 class="chart-title">Goodwill</h6>
        <table class="table table-borderless table-sm mb-0">
          <tr><th class="text-muted">Date d'acquisition</th><td><?= formatDate($goodwill['date_acquisition']) ?></td></tr>
          <tr><th class="text-muted">Coût d'acquisition</th><td><?= formatMontant($goodwill['cout_acquisition']) ?></td></tr>
          <tr><th class="text-muted">Quote-part actif net acquis</th><td><?= formatMontant($goodwill['quote_part_actif_net_acquis']) ?></td></tr>
          <tr><th class="text-muted">Goodwill calculé</th><td class="fw-semibold"><?= formatMontant($goodwill['goodwill_calcule']) ?></td></tr>
          <tr><th class="text-muted">Durée d'amortissement</th><td><?= (int)$goodwill['duree_amortissement_annees'] ?> ans</td></tr>
          <tr><th class="text-muted">Amortissement cumulé</th><td><?= formatMontant($goodwill['amortissement_cumule']) ?></td></tr>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
