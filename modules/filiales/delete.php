<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('filiales.manage');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('list.php');
}
csrfVerify();

$pdo = getPDO();
$id = (int)($_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT nom FROM filiales WHERE id = ?');
$stmt->execute([$id]);
$filiale = $stmt->fetch();

if ($filiale) {
    $del = $pdo->prepare('DELETE FROM filiales WHERE id = ?');
    $del->execute([$id]);
    flash('success', 'Filiale « ' . $filiale['nom'] . ' » supprimée (ainsi que toutes ses données liées).');
} else {
    flash('danger', 'Filiale introuvable.');
}

redirect('list.php');
