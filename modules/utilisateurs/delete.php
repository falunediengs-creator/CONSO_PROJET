<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
requireLogin();
if (currentUser()['role'] !== 'administrateur') { flash('danger', 'Accès réservé aux administrateurs.'); redirect('../../public/dashboard.php'); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('list.php');
csrfVerify();

$pdo = getPDO();
$id = (int)($_POST['id'] ?? 0);

if ((int)$id === (int)currentUser()['id']) {
    flash('danger', 'Vous ne pouvez pas supprimer votre propre compte.');
    redirect('list.php');
}

$pdo->prepare('DELETE FROM utilisateurs WHERE id = ?')->execute([$id]);
flash('success', 'Utilisateur supprimé.');
redirect('list.php');
