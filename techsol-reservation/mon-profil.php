<?php
require_once 'app/session.php';
require_once 'app/config.php';
require_once 'app/functions.php';
need_user();
$userId = (int)$_SESSION['user_id'];
$errors = array(); $errorsInfo = array();

$st = $cnx->prepare("SELECT nom, prenom, email, datecreation FROM utilisateurs WHERE idutilisateur=?");
$st->bind_param('i', $userId);
$st->execute();
$user = stmt_fetch_one($st);
if (!$user) { go('deconnexion.php'); }
$nom = $user['nom']; $prenom = $user['prenom']; $email = $user['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = isset($_POST['act']) ? $_POST['act'] : 'pass';

    if ($act == 'infos') {
        $nom = trim($_POST['nom']); $prenom = trim($_POST['prenom']); $email = trim($_POST['email']);
        if ($nom == '' || $prenom == '') { $errorsInfo[] = 'Le nom et le prénom sont obligatoires.'; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errorsInfo[] = 'Adresse email invalide.'; }
        if (!$errorsInfo) {
            $chk = $cnx->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email=? AND idutilisateur<>?");
            $chk->bind_param('si', $email, $userId);
            $chk->execute(); $chk->bind_result($dup); $chk->fetch(); $chk->close();
            if ($dup > 0) { $errorsInfo[] = 'Cette adresse email est déjà utilisée.'; }
        }
        if (!$errorsInfo) {
            $up = $cnx->prepare("UPDATE utilisateurs SET nom=?, prenom=?, email=? WHERE idutilisateur=?");
            $up->bind_param('sssi', $nom, $prenom, $email, $userId);
            $ok = $up->execute();
            if ($ok) { $_SESSION['user_nom'] = $nom; $_SESSION['user_prenom'] = $prenom; $_SESSION['user_email'] = $email; }
            flash_message($ok ? 'Vos informations ont été mises à jour.' : 'Erreur lors de la mise à jour.', $ok ? 'success' : 'danger');
            go('mon-profil.php');
        }
    } else {
        $cur = $_POST['actuel']; $new = $_POST['nouveau']; $conf = $_POST['confirmation'];
        $st = $cnx->prepare("SELECT motdepasse FROM utilisateurs WHERE idutilisateur=?");
        $st->bind_param('i', $userId);
        $st->execute();
        $row = stmt_fetch_one($st);
        $chk = verify_password($cur, $row ? $row['motdepasse'] : '');
        if (!$chk[0]) { $errors[] = 'Le mot de passe actuel est incorrect.'; }
        if (strlen($new) < 6) { $errors[] = 'Le nouveau mot de passe doit contenir au moins 6 caractères.'; }
        if ($new !== $conf) { $errors[] = 'La confirmation ne correspond pas.'; }
        if (!$errors) {
            $h = hash_password($new);
            $up = $cnx->prepare("UPDATE utilisateurs SET motdepasse=? WHERE idutilisateur=?");
            $up->bind_param('si', $h, $userId);
            $ok = $up->execute();
            flash_message($ok ? 'Mot de passe mis à jour.' : 'Erreur lors de la mise à jour.', $ok ? 'success' : 'danger');
            go('mon-profil.php');
        }
    }
}

/* Statistiques personnelles */
$st = $cnx->prepare("SELECT COUNT(*), COALESCE(SUM(CASE WHEN r.statut='confirmée' THEN s.prix ELSE 0 END),0) FROM reservations r INNER JOIN services s ON r.idservice=s.idservice WHERE r.idutilisateur=?");
$st->bind_param('i', $userId);
$st->execute(); $st->bind_result($nbRes, $totalDepense); $st->fetch(); $st->close();

$page_title = 'Mon profil';
require_once 'partials/head.php';
require_once 'partials/menu_user.php';
page_header('Compte', 'Mon profil', 'Vos informations personnelles et votre sécurité.');
show_flash();
?>
<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="stat-card"><div class="stat-ico ico-violet"><i class="bi bi-person-badge"></i></div><div><div class="stat-label">Membre depuis</div><div class="stat-number fs-4"><?php echo fmt_date($user['datecreation']); ?></div></div></div></div>
    <div class="col-md-4"><div class="stat-card"><div class="stat-ico ico-blue"><i class="bi bi-calendar-check"></i></div><div><div class="stat-label">Réservations</div><div class="stat-number"><?php echo (int)$nbRes; ?></div></div></div></div>
    <div class="col-md-4"><div class="stat-card"><div class="stat-ico ico-green"><i class="bi bi-cash-coin"></i></div><div><div class="stat-label">Total confirmé</div><div class="stat-number fs-4"><?php echo fmt_price($totalDepense); ?></div></div></div></div>
</div>
<div class="row g-4">
    <div class="col-lg-6"><div class="form-card">
        <h4>Mes informations</h4>
        <?php foreach ($errorsInfo as $er) { ?><div class="alert alert-danger soft-alert py-2"><?php echo e($er); ?></div><?php } ?>
        <form method="post">
            <?php echo csrf_field(); ?>
            <div class="row g-3">
                <div class="col-6"><label class="form-label">Nom</label><input class="form-control" name="nom" value="<?php echo e($nom); ?>" required></div>
                <div class="col-6"><label class="form-label">Prénom</label><input class="form-control" name="prenom" value="<?php echo e($prenom); ?>" required></div>
                <div class="col-12"><label class="form-label">Email</label><input type="email" class="form-control" name="email" value="<?php echo e($email); ?>" required></div>
            </div>
            <button class="btn btn-primary w-100 mt-4" name="act" value="infos"><i class="bi bi-check2 me-1"></i>Enregistrer</button>
        </form>
    </div></div>
    <div class="col-lg-6"><div class="form-card">
        <h4>Changer le mot de passe</h4>
        <?php foreach ($errors as $er) { ?><div class="alert alert-danger soft-alert py-2"><?php echo e($er); ?></div><?php } ?>
        <form method="post">
            <?php echo csrf_field(); ?>
            <div class="mb-3"><label class="form-label">Mot de passe actuel</label><input type="password" class="form-control" name="actuel" autocomplete="current-password" required></div>
            <div class="mb-3"><label class="form-label">Nouveau mot de passe</label><input type="password" class="form-control" name="nouveau" autocomplete="new-password" required></div>
            <div class="mb-3"><label class="form-label">Confirmation</label><input type="password" class="form-control" name="confirmation" autocomplete="new-password" required></div>
            <button class="btn btn-primary w-100" name="act" value="pass">Mettre à jour</button>
        </form>
    </div></div>
</div>
<?php require_once 'partials/foot.php'; ?>
