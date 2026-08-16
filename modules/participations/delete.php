<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('participations.manage');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('list.php');
csrfVerify();

$pdo = getPDO();
$id = (int)($_POST['id'] ?? 0);
$pdo->prepare('DELETE FROM participations WHERE id = ?')->execute([$id]);
flash('success', 'Taux de participation supprimé.');
redirect('list.php');
