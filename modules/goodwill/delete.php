<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('goodwill.manage');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('list.php');
csrfVerify();

$pdo = getPDO();
$id = (int)($_POST['id'] ?? 0);
$pdo->prepare('DELETE FROM goodwill WHERE id = ?')->execute([$id]);
flash('success', 'Goodwill supprimé.');
redirect('list.php');
