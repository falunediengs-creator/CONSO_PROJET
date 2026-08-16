<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('plan_comptable.manage');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('list.php');
csrfVerify();

$pdo = getPDO();
$id = (int)($_POST['id'] ?? 0);
$pdo->prepare('DELETE FROM plan_comptable WHERE id = ?')->execute([$id]);
flash('success', 'Compte supprimé.');
redirect('list.php');
