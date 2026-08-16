<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
exigerRole('saisie_comptes.manage');

$pdo = getPDO();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('
    SELECT ef.*, f.nom AS filiale_nom, f.devise_fonctionnelle, pc.code, pc.libelle, pc.poste_etat
    FROM etats_financiers_filiale ef
    JOIN filiales f ON f.id = ef.filiale_id
    JOIN plan_comptable pc ON pc.id = ef.compte_id
    WHERE ef.id = ?
');
$stmt->execute([$id]);
$ligne = $stmt->fetch();
if (!$ligne) { flash('danger', 'Ligne introuvable.'); redirect('list.php'); }

$errors = [];
$montant = $ligne['montant_devise'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $montant = $_POST['montant_devise'] ?? '';
    if (!is_numeric($montant)) $errors[] = 'Le montant doit être numérique.';

    if (!$errors) {
        $stmtP = $pdo->prepare('SELECT * FROM participations WHERE filiale_id=? AND exercice_id=?');
        $stmtP->execute([$ligne['filiale_id'], $ligne['exercice_id']]);
        $participation = $stmtP->fetch();
        $cours = 1.0;
        if ($participation) {
            $cours = ($ligne['poste_etat'] === 'resultat') ? (float)$participation['cours_moyen'] : (float)$participation['cours_cloture'];
        }
        $montantConverti = (float)$montant * $cours;

        $upd = $pdo->prepare('UPDATE etats_financiers_filiale SET montant_devise=?, montant_converti=? WHERE id=?');
        $upd->execute([$montant, $montantConverti, $id]);
        flash('success', 'Montant mis à jour (converti : ' . formatMontant($montantConverti) . ').');
        redirect('list.php?exercice=' . $ligne['exercice_id'] . '&filiale=' . $ligne['filiale_id']);
    }
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="container-fluid px-4 py-4">
  <h2 class="page-title mb-4">Modifier — <?= e($ligne['filiale_nom']) ?> / <?= e($ligne['code']) ?> <?= e($ligne['libelle']) ?></h2>
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <div class="card-module p-4" style="max-width:520px">
    <form method="post">
      <?= csrfField() ?>
      <input type="hidden" name="id" value="<?= (int)$id ?>">
      <div class="mb-3">
        <label class="form-label">Montant en devise (<?= e($ligne['devise_fonctionnelle']) ?>) <span class="text-danger">*</span></label>
        <input type="number" step="0.01" name="montant_devise" class="form-control" required value="<?= e((string)$montant) ?>">
      </div>
      <p class="small text-muted">Montant converti actuel : <?= formatMontant($ligne['montant_converti']) ?></p>
      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Enregistrer</button>
        <a href="list.php?exercice=<?= (int)$ligne['exercice_id'] ?>&filiale=<?= (int)$ligne['filiale_id'] ?>" class="btn btn-outline-secondary">Annuler</a>
      </div>
    </form>
  </div>
</div>
<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
