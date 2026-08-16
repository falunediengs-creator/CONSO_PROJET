<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('consolidation.export');

$autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
if (!file_exists($autoload)) {
    die('La bibliothèque PhpSpreadsheet n\'est pas installée. Exécutez "composer install" à la racine du projet (voir README.md).');
}
require_once $autoload;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

$pdo = getPDO();
$exerciceId = (int)($_GET['exercice'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM exercices WHERE id = ?');
$stmt->execute([$exerciceId]);
$exercice = $stmt->fetch();
if (!$exercice) { flash('danger', 'Exercice introuvable.'); redirect('run.php'); }

$stmt = $pdo->prepare('
    SELECT rc.montant_consolide, pc.code, pc.libelle, pc.categorie, pc.poste_etat
    FROM resultats_consolides rc JOIN plan_comptable pc ON pc.id = rc.compte_id
    WHERE rc.exercice_id = ? ORDER BY pc.poste_etat, pc.code
');
$stmt->execute([$exerciceId]);
$lignes = $stmt->fetchAll();
if (!$lignes) { flash('warning', 'Consolidation non calculée pour cet exercice.'); redirect('run.php?exercice=' . $exerciceId); }

$stmtPerim = $pdo->prepare('
    SELECT p.*, f.nom AS filiale_nom, f.code AS filiale_code, f.pays FROM participations p
    JOIN filiales f ON f.id = p.filiale_id WHERE p.exercice_id = ? AND f.statut = "active" ORDER BY f.nom
');
$stmtPerim->execute([$exerciceId]);
$perimetre = $stmtPerim->fetchAll();

$spreadsheet = new Spreadsheet();
$spreadsheet->getProperties()->setTitle('États consolidés ' . $exercice['libelle'])->setCreator('ConsoGroupe');

$headerStyle = [
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
];

// --- Feuille 1 : Périmètre ---
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Périmètre');
$sheet->fromArray(['Filiale', 'Code', 'Pays', '% Intérêt', '% Contrôle', 'Méthode'], null, 'A1');
$sheet->getStyle('A1:F1')->applyFromArray($headerStyle);
$r = 2;
foreach ($perimetre as $p) {
    $sheet->fromArray([
        $p['filiale_nom'], $p['filiale_code'], $p['pays'],
        (float)$p['taux_interet'], (float)$p['taux_controle'], libelleMethode($p['methode_consolidation']),
    ], null, 'A' . $r);
    $r++;
}
foreach (range('A', 'F') as $col) { $sheet->getColumnDimension($col)->setAutoSize(true); }

// --- Feuille 2 : Bilan consolidé ---
$sheetBilan = $spreadsheet->createSheet();
$sheetBilan->setTitle('Bilan consolidé');
$sheetBilan->fromArray(['Code', 'Libellé', 'Catégorie', 'Montant (' . $exercice['devise_consolidation'] . ')'], null, 'A1');
$sheetBilan->getStyle('A1:D1')->applyFromArray($headerStyle);
$r = 2;
foreach ($lignes as $l) {
    if ($l['poste_etat'] !== 'bilan') continue;
    $sheetBilan->fromArray([$l['code'], $l['libelle'], $l['categorie'], (float)$l['montant_consolide']], null, 'A' . $r);
    $r++;
}
foreach (range('A', 'D') as $col) { $sheetBilan->getColumnDimension($col)->setAutoSize(true); }

// --- Feuille 3 : Compte de résultat ---
$sheetRes = $spreadsheet->createSheet();
$sheetRes->setTitle('Résultat consolidé');
$sheetRes->fromArray(['Code', 'Libellé', 'Catégorie', 'Montant (' . $exercice['devise_consolidation'] . ')'], null, 'A1');
$sheetRes->getStyle('A1:D1')->applyFromArray($headerStyle);
$r = 2;
$totalProduits = 0; $totalCharges = 0;
foreach ($lignes as $l) {
    if ($l['poste_etat'] !== 'resultat') continue;
    $sheetRes->fromArray([$l['code'], $l['libelle'], $l['categorie'], (float)$l['montant_consolide']], null, 'A' . $r);
    if ($l['categorie'] === 'produit') $totalProduits += (float)$l['montant_consolide'];
    if ($l['categorie'] === 'charge') $totalCharges += (float)$l['montant_consolide'];
    $r++;
}
$sheetRes->fromArray(['', 'RÉSULTAT NET CONSOLIDÉ', '', $totalProduits - $totalCharges], null, 'A' . ($r + 1));
$sheetRes->getStyle('A' . ($r + 1) . ':D' . ($r + 1))->getFont()->setBold(true);
foreach (range('A', 'D') as $col) { $sheetRes->getColumnDimension($col)->setAutoSize(true); }

// --- Feuille 4 : Journal des écritures de consolidation ---
$stmtEc = $pdo->prepare('
    SELECT ec.type_ecriture, f.nom AS filiale_nom, ec.compte_debit, ec.compte_credit, ec.montant, ec.justification
    FROM ecritures_consolidation ec LEFT JOIN filiales f ON f.id = ec.filiale_id
    WHERE ec.exercice_id = ? ORDER BY ec.id
');
$stmtEc->execute([$exerciceId]);
$ecritures = $stmtEc->fetchAll();

$sheetJournal = $spreadsheet->createSheet();
$sheetJournal->setTitle('Journal consolidation');
$sheetJournal->fromArray(['Type', 'Filiale', 'Débit', 'Crédit', 'Montant', 'Justification'], null, 'A1');
$sheetJournal->getStyle('A1:F1')->applyFromArray($headerStyle);
$r = 2;
foreach ($ecritures as $ec) {
    $sheetJournal->fromArray([
        $ec['type_ecriture'], $ec['filiale_nom'] ?? '—', $ec['compte_debit'], $ec['compte_credit'],
        (float)$ec['montant'], $ec['justification'],
    ], null, 'A' . $r);
    $r++;
}
foreach (range('A', 'F') as $col) { $sheetJournal->getColumnDimension($col)->setAutoSize(true); }

$spreadsheet->setActiveSheetIndex(0);

$filename = 'etats_consolides_' . $exercice['annee'] . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
