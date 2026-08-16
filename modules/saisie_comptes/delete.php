<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('saisie_comptes.manage');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('list.php');
csrfVerify();

$pdo = getPDO();
$id = (int)($_POST['id'] ?? 0);
$exercice = (int)($_POST['exercice'] ?? 0);
$filiale = (int)($_POST['filiale'] ?? 0);

$pdo->prepare('DELETE FROM etats_financiers_filiale WHERE id = ?')->execute([$id]);
flash('success', 'Ligne supprimée.');
redirect('list.php?exercice=' . $exercice . '&filiale=' . $filiale);
