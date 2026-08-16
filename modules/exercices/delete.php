<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('exercices.manage');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('list.php');
csrfVerify();

$pdo = getPDO();
$id = (int)($_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT libelle FROM exercices WHERE id = ?');
$stmt->execute([$id]);
$ex = $stmt->fetch();

if ($ex) {
    $pdo->prepare('DELETE FROM exercices WHERE id = ?')->execute([$id]);
    flash('success', 'Exercice « ' . $ex['libelle'] . ' » supprimé.');
} else {
    flash('danger', 'Exercice introuvable.');
}
redirect('list.php');
