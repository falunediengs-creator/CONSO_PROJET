<?php
require_once dirname(__DIR__) . '/config/config.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Veuillez renseigner votre email et votre mot de passe.';
    } elseif (attemptLogin($email, $password)) {
        redirect('dashboard.php');
    } else {
        $error = 'Identifiants incorrects ou compte inactif.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Connexion — <?= e(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/style.css">
</head>
<body class="login-body">
  <div class="login-wrapper">
    <div class="login-card shadow-lg">
      <div class="login-brand">
        <i class="bi bi-diagram-3-fill"></i>
        <h1>ConsoGroupe</h1>
        <p>Plateforme de consolidation des comptes de groupe — SYSCOHADA Révisé</p>
      </div>
      <?php if ($error): ?>
        <div class="alert alert-danger py-2"><?= e($error) ?></div>
      <?php endif; ?>
      <form method="post" novalidate>
        <?= csrfField() ?>
        <div class="mb-3">
          <label class="form-label">Adresse email</label>
          <input type="email" name="email" class="form-control" required autofocus value="<?= e($_POST['email'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Mot de passe</label>
          <input type="password" name="password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">Se connecter</button>
      </form>
      <hr>
      <div class="small text-muted">
        <p class="mb-1 fw-semibold">Comptes de démonstration (mot de passe : <code>Passer123!</code>) :</p>
        <ul class="mb-0 ps-3">
          <li>admin@groupe-cca.sn — Administrateur</li>
          <li>controle@groupe-cca.sn — Utilisateur avancé</li>
          <li>consultant@groupe-cca.sn — Utilisateur standard</li>
        </ul>
      </div>
    </div>
  </div>
</body>
</html>
