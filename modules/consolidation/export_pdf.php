<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('consolidation.export');

$autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
if (!file_exists($autoload)) {
    die('La bibliothèque Dompdf n\'est pas installée. Exécutez "composer install" à la racine du projet (voir README.md).');
}
require_once $autoload;

use Dompdf\Dompdf;
use Dompdf\Options;

$pdo = getPDO();
$exerciceId = (int)($_GET['exercice'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM exercices WHERE id = ?');
$stmt->execute([$exerciceId]);
$exercice = $stmt->fetch();
if (!$exercice) { flash('danger', 'Exercice introuvable.'); redirect('run.php'); }
$devise = $exercice['devise_consolidation'];

// Bilan
$stmt = $pdo->prepare('
    SELECT rc.montant_consolide, pc.code, pc.libelle, pc.categorie
    FROM resultats_consolides rc JOIN plan_comptable pc ON pc.id = rc.compte_id
    WHERE rc.exercice_id = ? AND pc.poste_etat = "bilan" ORDER BY pc.code
');
$stmt->execute([$exerciceId]);
$bilanLignes = $stmt->fetchAll();
if (!$bilanLignes) { flash('warning', 'Consolidation non calculée pour cet exercice.'); redirect('run.php?exercice=' . $exerciceId); }

$actif = array_filter($bilanLignes, fn($l) => $l['categorie'] === 'actif');
$passifDettes = array_filter($bilanLignes, fn($l) => $l['categorie'] === 'passif');
$capitauxPropres = array_filter($bilanLignes, fn($l) => $l['categorie'] === 'capitaux_propres');
$totalActif = array_sum(array_column($actif, 'montant_consolide'));
$totalDettes = array_sum(array_column($passifDettes, 'montant_consolide'));
$totalCP = array_sum(array_column($capitauxPropres, 'montant_consolide'));

$stmtIm = $pdo->prepare('SELECT SUM(interets_minoritaires_bilan) AS b, SUM(interets_minoritaires_resultat) AS r FROM interets_minoritaires WHERE exercice_id = ?');
$stmtIm->execute([$exerciceId]);
$im = $stmtIm->fetch();
$imBilan = (float)($im['b'] ?? 0);
$imResultat = (float)($im['r'] ?? 0);
$totalPassif = $totalDettes + $totalCP + $imBilan;

// Résultat
$stmt = $pdo->prepare('
    SELECT rc.montant_consolide, pc.code, pc.libelle, pc.categorie
    FROM resultats_consolides rc JOIN plan_comptable pc ON pc.id = rc.compte_id
    WHERE rc.exercice_id = ? AND pc.poste_etat = "resultat" ORDER BY pc.code
');
$stmt->execute([$exerciceId]);
$resLignes = $stmt->fetchAll();
$produits = array_filter($resLignes, fn($l) => $l['categorie'] === 'produit');
$charges = array_filter($resLignes, fn($l) => $l['categorie'] === 'charge');
$totalProduits = array_sum(array_column($produits, 'montant_consolide'));
$totalCharges = array_sum(array_column($charges, 'montant_consolide'));
$resultatNet = $totalProduits - $totalCharges;

// Périmètre
$stmt = $pdo->prepare('
    SELECT p.*, f.nom AS filiale_nom, f.pays FROM participations p JOIN filiales f ON f.id = p.filiale_id
    WHERE p.exercice_id = ? AND f.statut = "active" ORDER BY f.nom
');
$stmt->execute([$exerciceId]);
$perimetre = $stmt->fetchAll();

$row = fn($code, $lib, $montant) => '<tr><td>' . e($code) . '</td><td>' . e($lib) . '</td><td class="text-end">' . formatMontant($montant, $devise) . '</td></tr>';

ob_start();
?>
<html>
<head>
<meta charset="UTF-8">
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
  h1 { font-size: 18px; color: #1e3a8a; margin-bottom: 2px; }
  h2 { font-size: 14px; color: #2563eb; margin-top: 22px; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; }
  .subtitle { color: #64748b; margin-bottom: 18px; }
  table { width: 100%; border-collapse: collapse; margin-top: 6px; }
  td, th { padding: 4px 6px; border-bottom: 1px solid #e2e8f0; }
  th { text-align: left; background: #f1f5f9; }
  .text-end { text-align: right; }
  .fw-bold { font-weight: bold; }
  .total-row td { border-top: 2px solid #1e3a8a; font-weight: bold; }
</style>
</head>
<body>
  <h1>États financiers consolidés</h1>
  <div class="subtitle"><?= e($exercice['libelle']) ?> — Devise de consolidation : <?= e($devise) ?> — Édité le <?= date('d/m/Y') ?></div>

  <h2>Périmètre de consolidation</h2>
  <table>
    <tr><th>Filiale</th><th>Pays</th><th>% Intérêt</th><th>% Contrôle</th><th>Méthode</th></tr>
    <?php foreach ($perimetre as $p): ?>
      <tr>
        <td><?= e($p['filiale_nom']) ?></td><td><?= e($p['pays']) ?></td>
        <td><?= formatPourcentage($p['taux_interet']) ?></td><td><?= formatPourcentage($p['taux_controle']) ?></td>
        <td><?= e(libelleMethode($p['methode_consolidation'])) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>

  <h2>Bilan consolidé — Actif</h2>
  <table>
    <tr><th>Compte</th><th>Libellé</th><th class="text-end">Montant</th></tr>
    <?php foreach ($actif as $l) echo $row($l['code'], $l['libelle'], $l['montant_consolide']); ?>
    <tr class="total-row"><td colspan="2">TOTAL ACTIF</td><td class="text-end"><?= formatMontant($totalActif, $devise) ?></td></tr>
  </table>

  <h2>Bilan consolidé — Passif</h2>
  <table>
    <tr><th>Compte</th><th>Libellé</th><th class="text-end">Montant</th></tr>
    <?php foreach ($capitauxPropres as $l) echo $row($l['code'], $l['libelle'], $l['montant_consolide']); ?>
    <tr class="fw-bold"><td colspan="2">Total capitaux propres — part du groupe</td><td class="text-end"><?= formatMontant($totalCP, $devise) ?></td></tr>
    <tr><td colspan="2">Intérêts minoritaires</td><td class="text-end"><?= formatMontant($imBilan, $devise) ?></td></tr>
    <?php foreach ($passifDettes as $l) echo $row($l['code'], $l['libelle'], $l['montant_consolide']); ?>
    <tr class="total-row"><td colspan="2">TOTAL PASSIF</td><td class="text-end"><?= formatMontant($totalPassif, $devise) ?></td></tr>
  </table>

  <h2>Compte de résultat consolidé</h2>
  <table>
    <tr><th>Compte</th><th>Libellé</th><th class="text-end">Montant</th></tr>
    <?php foreach ($produits as $l) echo $row($l['code'], $l['libelle'], $l['montant_consolide']); ?>
    <tr class="fw-bold"><td colspan="2">Total produits</td><td class="text-end"><?= formatMontant($totalProduits, $devise) ?></td></tr>
    <?php foreach ($charges as $l) echo $row($l['code'], $l['libelle'], $l['montant_consolide']); ?>
    <tr class="fw-bold"><td colspan="2">Total charges</td><td class="text-end"><?= formatMontant($totalCharges, $devise) ?></td></tr>
    <tr class="total-row"><td colspan="2">RÉSULTAT NET CONSOLIDÉ</td><td class="text-end"><?= formatMontant($resultatNet, $devise) ?></td></tr>
    <tr><td colspan="2">dont Intérêts minoritaires</td><td class="text-end"><?= formatMontant($imResultat, $devise) ?></td></tr>
    <tr class="fw-bold"><td colspan="2">dont Résultat net — part du groupe</td><td class="text-end"><?= formatMontant($resultatNet - $imResultat, $devise) ?></td></tr>
  </table>

  <p style="margin-top:24px; color:#94a3b8; font-size:9px;">Document généré automatiquement par la plateforme ConsoGroupe — à valider par un professionnel comptable habilité avant diffusion officielle.</p>
</body>
</html>
<?php
$html = ob_get_clean();

$options = new Options();
$options->set('isRemoteEnabled', false);
$options->set('defaultFont', 'DejaVu Sans');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$filename = 'etats_consolides_' . $exercice['annee'] . '.pdf';
$dompdf->stream($filename, ['Attachment' => true]);
exit;
