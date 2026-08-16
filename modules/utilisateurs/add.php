<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
requireLogin();
if (currentUser()['role'] !== 'administrateur') { flash('danger', 'Accès réservé aux administrateurs.'); redirect('../../public/dashboard.php'); }

$pdo = getPDO();
$errors = [];
$data = ['nom'=>'', 'prenom'=>'', 'email'=>'', 'role'=>'consultant', 'statut'=>'actif'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $data = [
        'nom' => trim($_POST['nom'] ?? ''),
        'prenom' => trim($_POST['prenom'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'role' => $_POST['role'] ?? 'consultant',
        'statut' => $_POST['statut'] ?? 'actif',
    ];
    $password = $_POST['password'] ?? '';

    if ($data['nom'] === '') $errors[] = 'Le nom est obligatoire.';
    if ($data['prenom'] === '') $errors[] = 'Le prénom est obligatoire.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Email invalide.';
    if (strlen($password) < 8) $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';

    if (!$errors) {
        $chk = $pdo->prepare('SELECT COUNT(*) AS c FROM utilisateurs WHERE email = ?');
        $chk->execute([$data['email']]);
        if ((int)$chk->fetch()['c'] > 0) $errors[] = 'Cet email est déjà utilisé.';
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, statut) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$data['nom'], $data['prenom'], $data['email'], $hash, $data['role'], $data['statut']]);
        flash('success', 'Utilisateur créé avec succès.');
        redirect('list.php');
    }
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <h2 class="page-title mb-4">Nouvel utilisateur</h2>
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <div class="card-module p-4" style="max-width:560px">
    <form method="post">
      <?= csrfField() ?>
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Prénom <span class="text-danger">*</span></label><input type="text" name="prenom" class="form-control" required value="<?= e($data['prenom']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Nom <span class="text-danger">*</span></label><input type="text" name="nom" class="form-control" required value="<?= e($data['nom']) ?>"></div>
        <div class="col-md-12"><label class="form-label">Email <span class="text-danger">*</span></label><input type="email" name="email" class="form-control" required value="<?= e($data['email']) ?>"></div>
        <div class="col-md-12"><label class="form-label">Mot de passe <span class="text-danger">*</span></label><input type="password" name="password" class="form-control" required minlength="8"></div>
        <div class="col-md-6">
          <label class="form-label">Rôle</label>
          <select name="role" class="form-select">
            <option value="administrateur" <?= $data['role']==='administrateur'?'selected':'' ?>>Administrateur</option>
            <option value="controleur_gestion" <?= $data['role']==='controleur_gestion'?'selected':'' ?>>Utilisateur avancé</option>
            <option value="consultant" <?= $data['role']==='consultant'?'selected':'' ?>>Utilisateur standard</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Statut</label>
          <select name="statut" class="form-select">
            <option value="actif" <?= $data['statut']==='actif'?'selected':'' ?>>Actif</option>
            <option value="inactif" <?= $data['statut']==='inactif'?'selected':'' ?>>Inactif</option>
          </select>
        </div>
      </div>
      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Enregistrer</button>
        <a href="list.php" class="btn btn-outline-secondary">Annuler</a>
      </div>
    </form>
  </div>
</div>
<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
