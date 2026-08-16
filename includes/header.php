<?php
$user = currentUser();
$currentPage = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/style.css">
</head>
<body>
<?php if ($user): ?>
<nav class="navbar navbar-expand-lg navbar-dark app-navbar sticky-top">
  <div class="container-fluid px-3">
    <a class="navbar-brand d-flex align-items-center gap-2" href="<?= APP_URL ?>/dashboard.php">
      <i class="bi bi-diagram-3-fill"></i>
      <span>ConsoGroupe</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMain">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>" href="<?= APP_URL ?>/dashboard.php"><i class="bi bi-speedometer2"></i> Tableau de bord</a></li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown"><i class="bi bi-diagram-2"></i> Périmètre</a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="<?= BASE_URL ?>/modules/filiales/list.php">Filiales</a></li>
            <li><a class="dropdown-item" href="<?= BASE_URL ?>/modules/participations/list.php">Taux de participation</a></li>
            <li><a class="dropdown-item" href="<?= BASE_URL ?>/modules/exercices/list.php">Exercices</a></li>
          </ul>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown"><i class="bi bi-journal-text"></i> Saisie</a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="<?= BASE_URL ?>/modules/plan_comptable/list.php">Plan comptable</a></li>
            <li><a class="dropdown-item" href="<?= BASE_URL ?>/modules/saisie_comptes/list.php">États financiers filiales</a></li>
            <li><a class="dropdown-item" href="<?= BASE_URL ?>/modules/operations_reciproques/list.php">Opérations réciproques</a></li>
            <li><a class="dropdown-item" href="<?= BASE_URL ?>/modules/marges_internes/list.php">Marges internes / stocks</a></li>
            <li><a class="dropdown-item" href="<?= BASE_URL ?>/modules/goodwill/list.php">Goodwill</a></li>
          </ul>
        </li>
        <li class="nav-item"><a class="nav-link <?= $currentPage === 'run.php' || strpos($_SERVER['REQUEST_URI'], 'consolidation') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/consolidation/run.php"><i class="bi bi-calculator"></i> Consolidation</a></li>
        <?php if (userCan('utilisateurs.manage') || $user['role'] === 'administrateur'): ?>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/modules/utilisateurs/list.php"><i class="bi bi-people"></i> Utilisateurs</a></li>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav">
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" role="button" data-bs-toggle="dropdown">
            <span class="avatar-badge"><?= e(mb_substr($user['prenom'],0,1) . mb_substr($user['nom'],0,1)) ?></span>
            <span><?= e($user['prenom'] . ' ' . $user['nom']) ?></span>
          </a>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><span class="dropdown-item-text small text-muted"><?= e(libelleRole($user['role'])) ?></span></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="<?= APP_URL ?>/logout.php"><i class="bi bi-box-arrow-right"></i> Déconnexion</a></li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>
<?php endif; ?>
<main class="app-main">
<?php
$flashes = getFlashes();
if ($flashes):
?>
<div class="container-fluid px-4 pt-3">
<?php foreach ($flashes as $f): ?>
  <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
    <?= e($f['message']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endforeach; ?>
</div>
<?php endif; ?>
