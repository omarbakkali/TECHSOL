<?php
require_once 'app/session.php';
require_once 'app/config.php';
require_once 'app/functions.php';

/* Ouvrir la page de connexion = repartir d'une session vide : on doit toujours saisir ses identifiants */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { logout_keep_next(); }

$erreur = '';
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $login = isset($_POST['login']) ? trim($_POST['login']) : '';
    $pw = isset($_POST['motdepasse']) ? $_POST['motdepasse'] : '';

    if (isset($_SESSION['lock_until']) && $_SESSION['lock_until'] > time()) {
        $erreur = 'Trop de tentatives. Réessayez dans '.($_SESSION['lock_until'] - time()).' secondes.';
    } elseif ($login == '' || $pw == '') {
        $erreur = 'Veuillez saisir votre identifiant et votre mot de passe.';
    } else {
        $ok = false;
        if (strtolower($login) === strtolower(ADMIN_LOGIN) && password_verify($pw, ADMIN_PASSWORD_HASH)) {
            session_regenerate_id(true);
            $_SESSION['role'] = 'admin';
            $_SESSION['admin_name'] = 'Administrateur';
            $ok = true;
            $dest = login_destination('admin', 'dashboard.php');
        } else {
            $stmt = $cnx->prepare("SELECT idutilisateur, nom, prenom, email, motdepasse FROM utilisateurs WHERE email=?");
            $stmt->bind_param('s', $login);
            $stmt->execute();
            $found = stmt_fetch_all($stmt);
            foreach ($found as $u) {
                $chk = verify_password($pw, $u['motdepasse']);
                if ($chk[0]) {
                    if ($chk[1]) { /* ancien format : migration vers bcrypt */
                        $up = $cnx->prepare("UPDATE utilisateurs SET motdepasse=? WHERE idutilisateur=?");
                        $h = hash_password($pw);
                        $up->bind_param('si', $h, $u['idutilisateur']);
                        $up->execute();
                    }
                    session_regenerate_id(true);
                    $_SESSION['role'] = 'user';
                    $_SESSION['user_id'] = $u['idutilisateur'];
                    $_SESSION['user_nom'] = $u['nom'];
                    $_SESSION['user_prenom'] = $u['prenom'];
                    $_SESSION['user_email'] = $u['email'];
                    $ok = true;
                    $dest = login_destination('user', 'user-menu.php');
                    break;
                }
            }
        }
        if ($ok) {
            unset($_SESSION['fails'], $_SESSION['lock_until']);
            go($dest);
        }
        $_SESSION['fails'] = (isset($_SESSION['fails']) ? $_SESSION['fails'] : 0) + 1;
        if ($_SESSION['fails'] >= 5) { $_SESSION['lock_until'] = time() + 60; $_SESSION['fails'] = 0; }
        $erreur = 'Identifiant ou mot de passe incorrect.';
    }
}

$page_title = 'Connexion';
$body_class = 'auth-body';
require_once 'partials/head.php';
?>
<div class="auth-shell">
    <div class="auth-card row g-0">
        <div class="col-lg-6 auth-left">
            <div>
                <div class="brand mb-4 p-0"><span class="brand-mark"><img src="assets/techsol-icon.svg" alt="" width="38" height="38"></span><span class="brand-text"><b><?php echo APP_NAME; ?></b><small><?php echo APP_TAGLINE; ?></small></span></div>
                <h2 class="display-6 mt-5">Réservez vos espaces en quelques clics.</h2>
                <p class="mt-3">Salles de réunion, bureaux privés, studio photo : suivez et gérez toutes vos réservations depuis un seul portail.</p>
            </div>
            <div>
                <div class="auth-feat"><i class="bi bi-calendar2-check"></i><span>Disponibilités vérifiées automatiquement</span></div>
                <div class="auth-feat"><i class="bi bi-shield-lock"></i><span>Accès sécurisé et données protégées</span></div>
                <div class="auth-feat"><i class="bi bi-printer"></i><span>Exports et impressions prêts à l'emploi</span></div>
            </div>
        </div>
        <div class="col-lg-6 auth-right">
            <h2 class="fw-bold mb-1">Connexion</h2>
            <p class="muted mb-4">Entrez vos identifiants pour accéder à votre espace.</p>
            <?php show_flash(); ?>
            <?php if ($erreur != '') { ?><div class="alert alert-danger soft-alert"><i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo e($erreur); ?></div><?php } ?>
            <form method="post" autocomplete="on">
                <?php echo csrf_field(); ?>
                <div class="mb-3">
                    <label class="form-label" for="login">Email ou identifiant</label>
                    <input id="login" type="text" name="login" class="form-control form-control-lg" value="<?php echo e($login); ?>" autocomplete="username" required autofocus>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="pw">Mot de passe</label>
                    <div class="input-group">
                        <input id="pw" type="password" name="motdepasse" class="form-control form-control-lg" autocomplete="current-password" required>
                        <button class="btn btn-outline-secondary" type="button" aria-label="Afficher le mot de passe" onclick="var i=document.getElementById('pw');i.type=i.type==='password'?'text':'password'"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg w-100">Se connecter</button>
            </form>
            <p class="text-center muted mt-4 mb-0">Pas encore de compte ? <a href="inscription.php" class="fw-semibold">Créer un compte</a></p>
        </div>
    </div>
</div>
<?php require_once 'partials/foot.php'; ?>
