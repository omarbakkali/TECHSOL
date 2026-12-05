<?php
require_once 'app/session.php';
require_once 'app/config.php';
require_once 'app/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { logout_keep_next(); }

$errors = array();
$nom = ''; $prenom = ''; $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nom = trim($_POST['nom']); $prenom = trim($_POST['prenom']); $email = trim($_POST['email']);
    $pw = $_POST['motdepasse']; $conf = $_POST['confirmation'];

    if ($nom == '' || $prenom == '') { $errors[] = 'Le nom et le prénom sont obligatoires.'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Adresse email invalide.'; }
    if (strlen($pw) < 6) { $errors[] = 'Le mot de passe doit contenir au moins 6 caractères.'; }
    if ($pw !== $conf) { $errors[] = 'La confirmation du mot de passe ne correspond pas.'; }
    if (!$errors) {
        $chk = $cnx->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email=?");
        $chk->bind_param('s', $email);
        $chk->execute(); $chk->bind_result($dup); $chk->fetch(); $chk->close();
        if ($dup > 0) { $errors[] = 'Cette adresse email est déjà utilisée. Connectez-vous ou utilisez une autre adresse.'; }
    }
    if (!$errors) {
        $h = hash_password($pw);
        $today = date('Y-m-d');
        $st = $cnx->prepare("INSERT INTO utilisateurs(nom, prenom, email, motdepasse, datecreation) VALUES(?,?,?,?,?)");
        $st->bind_param('sssss', $nom, $prenom, $email, $h, $today);
        if ($st->execute()) {
            session_regenerate_id(true);
            $_SESSION['role'] = 'user';
            $_SESSION['user_id'] = $cnx->insert_id;
            $_SESSION['user_nom'] = $nom;
            $_SESSION['user_prenom'] = $prenom;
            $_SESSION['user_email'] = $email;
            flash_message('Bienvenue '.$prenom.' ! Votre compte a été créé.', 'success');
            go(login_destination('user', 'user-menu.php'));
        }
        $errors[] = 'Erreur lors de la création du compte. Réessayez.';
    }
}

$page_title = 'Créer un compte';
$body_class = 'auth-body';
require_once 'partials/head.php';
?>
<div class="auth-shell">
    <div class="auth-card row g-0">
        <div class="col-lg-5 auth-left">
            <div>
                <div class="brand mb-4 p-0"><span class="brand-mark">T</span><span class="brand-text"><b><?php echo APP_NAME; ?></b><small><?php echo APP_TAGLINE; ?></small></span></div>
                <h2 class="display-6 mt-5">Créez votre compte gratuitement.</h2>
                <p class="mt-3">Réservez salles, bureaux et studio en quelques clics et suivez l'état de vos demandes.</p>
            </div>
            <div>
                <div class="auth-feat"><i class="bi bi-calendar2-check"></i><span>Disponibilités vérifiées automatiquement</span></div>
                <div class="auth-feat"><i class="bi bi-bell"></i><span>Suivi de vos demandes en temps réel</span></div>
            </div>
        </div>
        <div class="col-lg-7 auth-right">
            <h2 class="fw-bold mb-1">Inscription</h2>
            <p class="muted mb-4">Déjà un compte ? <a href="authentification.php" class="fw-semibold">Se connecter</a></p>
            <?php foreach ($errors as $er) { ?><div class="alert alert-danger soft-alert py-2"><?php echo e($er); ?></div><?php } ?>
            <form method="post" novalidate>
                <?php echo csrf_field(); ?>
                <div class="row g-3">
                    <div class="col-sm-6"><label class="form-label" for="nom">Nom</label><input id="nom" class="form-control" name="nom" value="<?php echo e($nom); ?>" required autofocus></div>
                    <div class="col-sm-6"><label class="form-label" for="prenom">Prénom</label><input id="prenom" class="form-control" name="prenom" value="<?php echo e($prenom); ?>" required></div>
                    <div class="col-12"><label class="form-label" for="email">Email</label><input id="email" type="email" class="form-control" name="email" value="<?php echo e($email); ?>" autocomplete="email" required></div>
                    <div class="col-sm-6"><label class="form-label" for="pw1">Mot de passe</label><input id="pw1" type="password" class="form-control" name="motdepasse" autocomplete="new-password" placeholder="6 caractères minimum" required></div>
                    <div class="col-sm-6"><label class="form-label" for="pw2">Confirmation</label><input id="pw2" type="password" class="form-control" name="confirmation" autocomplete="new-password" required></div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg w-100 mt-4">Créer mon compte</button>
            </form>
        </div>
    </div>
</div>
<?php require_once 'partials/foot.php'; ?>
