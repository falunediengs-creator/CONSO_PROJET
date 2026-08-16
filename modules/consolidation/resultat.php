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
    WHERE rc.exercice_id = ? AND pc.poste_etat = "resultat"
    ORDER BY pc.code
');
$stmt->execute([$exerciceId]);
$lignes = $stmt->fetchAll();

if (!$lignes) {
    flash('warning', 'La consolidation n\'a pas encore été calculée pour cet exercice.');
    redirect('run.php?exercice=' . $exerciceId);
}

$produits = array_filter($lignes, fn($l) => $l['categorie'] === 'produit');
$charges = array_filter($lignes, fn($l) => $l['categorie'] === 'charge');

$totalProduits = array_sum(array_column($produits, 'montant_consolide'));
$totalCharges = array_sum(array_column($charges, 'montant_consolide'));
$resultatNet = $totalProduits - $totalCharges;

$stmtIm = $pdo->prepare('SELECT SUM(interets_minoritaires_resultat) AS total FROM interets_minoritaires WHERE exercice_id = ?');
$stmtIm->execute([$exerciceId]);
$imResultat = (float)($stmtIm->fetch()['total'] ?? 0);
$resultatPartGroupe = $resultatNet - $imResultat;

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h2 class="page-title mb-1">Compte de résultat consolidé — <?= e($exercice['libelle']) ?></h2>
      <p class="text-muted mb-0">Devise de consolidation : <?= e($exercice['devise_consolidation']) ?></p>
    </div>
    <div class="d-flex gap-2">
      <a href="run.php?exercice=<?= (int)$exerciceId ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
      <?php if (userCan('consolidation.export')): ?>
        <a href="export_pdf.php?exercice=<?= (int)$exerciceId ?>" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="card-module p-4" style="max-width:760px">
    <table class="table table-sm align-middle mb-0">
      <tbody>
        <tr><td colspan="2" class="fw-semibold text-muted small pt-2">Produits</td></tr>
        <?php foreach ($produits as $l): ?>
          <tr><td><?= e($l['code']) ?> — <?= e($l['libelle']) ?></td><td class="text-end"><?= formatMontant($l['montant_consolide'], $exercice['devise_consolidation']) ?></td></tr>
        <?php endforeach; ?>
        <tr class="border-top"><td class="fw-semibold">Total produits</td><td class="text-end fw-semibold"><?= formatMontant($totalProduits, $exercice['devise_consolidation']) ?></td></tr>

        <tr><td colspan="2" class="fw-semibold text-muted small pt-3">Charges</td></tr>
        <?php foreach ($charges as $l): ?>
          <tr><td><?= e($l['code']) ?> — <?= e($l['libelle']) ?></td><td class="text-end"><?= formatMontant($l['montant_consolide'], $exercice['devise_consolidation']) ?></td></tr>
        <?php endforeach; ?>
        <tr class="border-top"><td class="fw-semibold">Total charges</td><td class="text-end fw-semibold"><?= formatMontant($totalCharges, $exercice['devise_consolidation']) ?></td></tr>
      </tbody>
      <tfoot>
        <tr class="border-top border-2"><td class="fw-bold">RÉSULTAT NET CONSOLIDÉ</td><td class="text-end fw-bold <?= $resultatNet>=0?'text-success':'text-danger' ?>"><?= formatMontant($resultatNet, $exercice['devise_consolidation']) ?></td></tr>
        <tr><td>dont Intérêts minoritaires</td><td class="text-end"><?= formatMontant($imResultat, $exercice['devise_consolidation']) ?></td></tr>
        <tr class="fw-bold"><td>dont Résultat net — part du groupe</td><td class="text-end"><?= formatMontant($resultatPartGroupe, $exercice['devise_consolidation']) ?></td></tr>
      </tfoot>
    </table>
  </div>
</div>
<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
