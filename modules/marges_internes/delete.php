<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('marges_internes.manage');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('list.php');
csrfVerify();

$pdo = getPDO();
$id = (int)($_POST['id'] ?? 0);
$exercice = (int)($_POST['exercice'] ?? 0);
$pdo->prepare('DELETE FROM marges_internes WHERE id = ?')->execute([$id]);
flash('success', 'Marge interne supprimée.');
redirect('list.php?exercice=' . $exercice);
