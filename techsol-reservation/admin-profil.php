<?php
require_once 'app/session.php';
require_once 'app/config.php';
require_once 'app/functions.php';
need_admin();
$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $cur = $_POST['actuel']; $new = $_POST['nouveau']; $conf = $_POST['confirmation'];
    if (!password_verify($cur, ADMIN_PASSWORD_HASH)) { $errors[] = 'Le mot de passe actuel est incorrect.'; }
    if (strlen($new) < 6) { $errors[] = 'Le nouveau mot de passe doit contenir au moins 6 caractères.'; }
    if ($new !== $conf) { $errors[] = 'La confirmation ne correspond pas.'; }
    if (!$errors) {
        if (save_admin_hash(hash_password($new))) {
            flash_message('Mot de passe administrateur mis à jour.', 'success');
            go('admin-profil.php');
        }
        $errors[] = 'Impossible d\'écrire le fichier app/admin_hash.php : vérifiez les droits d\'écriture du dossier app.';
    }
}

$page_title = 'Mon compte';
require_once 'partials/head.php';
require_once 'partials/menu_admin.php';
page_header('Compte', 'Compte administrateur', 'Sécurisez l\'accès à l\'administration.');
show_flash();
?>
<div class="row g-4">
    <div class="col-lg-5"><div class="form-card">
        <h4>Identité</h4>
        <div class="d-flex justify-content-between py-2 border-bottom"><span class="muted">Identifiant</span><span class="fw-semibold"><?php echo e(ADMIN_LOGIN); ?></span></div>
        <div class="d-flex justify-content-between py-2 border-bottom"><span class="muted">Rôle</span><span class="fw-semibold">Administrateur</span></div>
        <?php if (!file_exists(dirname(__FILE__).'/app/admin_hash.php')) { ?><div class="alert alert-warning soft-alert mt-3 mb-0 small"><i class="bi bi-exclamation-triangle-fill me-1"></i>Vous utilisez encore le mot de passe par défaut. Changez-le maintenant.</div><?php } ?>
    </div></div>
    <div class="col-lg-7"><div class="form-card">
        <h4>Changer le mot de passe</h4>
        <?php foreach ($errors as $er) { ?><div class="alert alert-danger soft-alert py-2"><?php echo e($er); ?></div><?php } ?>
        <form method="post">
            <?php echo csrf_field(); ?>
            <div class="mb-3"><label class="form-label">Mot de passe actuel</label><input type="password" class="form-control" name="actuel" autocomplete="current-password" required></div>
            <div class="mb-3"><label class="form-label">Nouveau mot de passe</label><input type="password" class="form-control" name="nouveau" autocomplete="new-password" required></div>
            <div class="mb-3"><label class="form-label">Confirmation</label><input type="password" class="form-control" name="confirmation" autocomplete="new-password" required></div>
            <button class="btn btn-primary w-100">Mettre à jour</button>
        </form>
    </div></div>
</div>
<?php require_once 'partials/foot.php'; ?>
