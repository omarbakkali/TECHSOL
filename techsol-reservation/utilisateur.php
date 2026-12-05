<?php
require_once 'app/session.php';
require_once 'app/config.php';
require_once 'app/functions.php';
need_admin();

$id = 0; $nom = ''; $prenom = ''; $email = ''; $datecreation = date('Y-m-d');
$errors = array();
$search = isset($_GET['q']) ? trim($_GET['q']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = isset($_POST['act']) ? $_POST['act'] : 'save';

    if ($act == 'supprimer') {
        $del = (int)$_POST['id'];
        $stmt = $cnx->prepare("DELETE FROM utilisateurs WHERE idutilisateur=?");
        $stmt->bind_param('i', $del);
        if ($stmt->execute() && $stmt->affected_rows > 0) { flash_message('Utilisateur supprimé.', 'success'); }
        else { flash_message('Suppression impossible : cet utilisateur a des réservations.', 'danger'); }
        go('utilisateur.php');
    }

    $id = (int)$_POST['id'];
    $nom = trim($_POST['nom']); $prenom = trim($_POST['prenom']); $email = trim($_POST['email']);
    $datecreation = trim($_POST['datecreation']); $pw = $_POST['motdepasse'];

    if ($nom == '' || $prenom == '') { $errors[] = 'Le nom et le prénom sont obligatoires.'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Adresse email invalide.'; }
    if (!valid_date($datecreation)) { $errors[] = 'Date de création invalide.'; }
    if (($id == 0 || $pw != '') && strlen($pw) < 6) { $errors[] = 'Le mot de passe doit contenir au moins 6 caractères.'; }
    if (!$errors) {
        $chk = $cnx->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email=? AND idutilisateur<>?");
        $chk->bind_param('si', $email, $id);
        $chk->execute(); $chk->bind_result($dup); $chk->fetch(); $chk->close();
        if ($dup > 0) { $errors[] = 'Cette adresse email est déjà utilisée.'; }
    }
    if (!$errors) {
        if ($id > 0) {
            if ($pw != '') {
                $h = hash_password($pw);
                $st = $cnx->prepare("UPDATE utilisateurs SET nom=?, prenom=?, email=?, motdepasse=?, datecreation=? WHERE idutilisateur=?");
                $st->bind_param('sssssi', $nom, $prenom, $email, $h, $datecreation, $id);
            } else {
                $st = $cnx->prepare("UPDATE utilisateurs SET nom=?, prenom=?, email=?, datecreation=? WHERE idutilisateur=?");
                $st->bind_param('ssssi', $nom, $prenom, $email, $datecreation, $id);
            }
            $ok = $st->execute();
            flash_message($ok ? 'Utilisateur modifié.' : 'Erreur lors de la modification.', $ok ? 'success' : 'danger');
        } else {
            $h = hash_password($pw);
            $st = $cnx->prepare("INSERT INTO utilisateurs(nom, prenom, email, motdepasse, datecreation) VALUES(?,?,?,?,?)");
            $st->bind_param('sssss', $nom, $prenom, $email, $h, $datecreation);
            $ok = $st->execute();
            flash_message($ok ? 'Utilisateur ajouté.' : 'Erreur lors de l\'ajout.', $ok ? 'success' : 'danger');
        }
        go('utilisateur.php');
    }
} elseif (isset($_GET['edit'])) {
    $st = $cnx->prepare("SELECT idutilisateur, nom, prenom, email, datecreation FROM utilisateurs WHERE idutilisateur=?");
    $eid = (int)$_GET['edit'];
    $st->bind_param('i', $eid);
    $st->execute();
    $r = stmt_fetch_one($st);
    if ($r) { $id = $r['idutilisateur']; $nom = $r['nom']; $prenom = $r['prenom']; $email = $r['email']; $datecreation = $r['datecreation']; }
}

$sql = "SELECT u.idutilisateur, u.nom, u.prenom, u.email, u.datecreation, (SELECT COUNT(*) FROM reservations r WHERE r.idutilisateur=u.idutilisateur) AS nb FROM utilisateurs u";
if ($search != '') {
    $like = '%'.$search.'%';
    $stmt = $cnx->prepare($sql." WHERE u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ? ORDER BY u.idutilisateur DESC");
    $stmt->bind_param('sss', $like, $like, $like);
} else {
    $stmt = $cnx->prepare($sql." ORDER BY u.idutilisateur DESC");
}
$stmt->execute();
$liste = stmt_fetch_all($stmt);

$page_title = 'Utilisateurs';
require_once 'partials/head.php';
require_once 'partials/menu_admin.php';
page_header('Gestion', 'Utilisateurs', 'Créer, modifier et suivre les comptes clients.', '<button onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Imprimer</button>');
show_flash();
?>
<div class="row g-4">
    <div class="col-xl-4 no-print"><div class="form-card">
        <h4><?php echo $id ? 'Modifier l\'utilisateur' : 'Nouvel utilisateur'; ?></h4>
        <?php foreach ($errors as $er) { ?><div class="alert alert-danger soft-alert py-2"><?php echo e($er); ?></div><?php } ?>
        <form method="post" novalidate>
            <?php echo csrf_field(); ?><input type="hidden" name="id" value="<?php echo (int)$id; ?>">
            <div class="row g-3">
                <div class="col-6"><label class="form-label">Nom</label><input class="form-control" name="nom" value="<?php echo e($nom); ?>" required></div>
                <div class="col-6"><label class="form-label">Prénom</label><input class="form-control" name="prenom" value="<?php echo e($prenom); ?>" required></div>
                <div class="col-12"><label class="form-label">Email</label><input type="email" class="form-control" name="email" value="<?php echo e($email); ?>" required></div>
                <div class="col-12"><label class="form-label">Mot de passe</label><input type="password" class="form-control" name="motdepasse" autocomplete="new-password" placeholder="<?php echo $id ? 'Laisser vide pour ne pas changer' : 'Minimum 6 caractères'; ?>"></div>
                <div class="col-12"><label class="form-label">Date de création</label><input type="date" class="form-control" name="datecreation" value="<?php echo e($datecreation); ?>"></div>
            </div>
            <button class="btn btn-primary w-100 mt-4" name="act" value="save"><i class="bi bi-check2 me-1"></i>Enregistrer</button>
            <?php if ($id) { ?><a href="utilisateur.php" class="btn btn-light w-100 mt-2">Annuler</a><?php } ?>
        </form>
    </div></div>
    <div class="col-xl-8">
        <?php print_head('Liste des utilisateurs'); ?>
        <div class="toolbar no-print"><form method="get"><input class="form-control" name="q" placeholder="Rechercher par nom, prénom ou email…" value="<?php echo e($search); ?>"><button class="btn btn-primary"><i class="bi bi-search"></i></button></form><?php if ($search != '') { ?><a href="utilisateur.php" class="btn btn-outline-secondary">Réinitialiser</a><?php } ?></div>
        <div class="table-card"><div class="table-responsive"><table class="table table-hover">
            <thead><tr><th>Utilisateur</th><th>Date</th><th>Réservations</th><th class="no-print text-end">Actions</th></tr></thead><tbody>
            <?php $n = 0; foreach ($liste as $r) { $n++; ?>
                <tr><td><span class="fw-semibold"><?php echo e(trim($r['nom'].' '.$r['prenom']) != '' ? $r['nom'].' '.$r['prenom'] : '—'); ?></span><span class="cell-sub"><?php echo e($r['email']); ?></span></td>
                <td><?php echo fmt_date($r['datecreation']); ?></td><td><span class="badge-soft badge-secondary"><?php echo (int)$r['nb']; ?></span></td>
                <td class="no-print text-end"><a class="btn btn-sm btn-icon btn-outline-primary" href="utilisateur.php?edit=<?php echo (int)$r['idutilisateur']; ?>" title="Modifier"><i class="bi bi-pencil"></i></a> <?php echo action_btn('utilisateur.php', 'supprimer', $r['idutilisateur'], 'trash3', 'btn-outline-danger', 'Supprimer', 'Supprimer cet utilisateur ?'); ?></td></tr>
            <?php } ?>
            <?php if ($n == 0) { ?><tr><td colspan="4"><div class="empty"><i class="bi bi-person-x"></i>Aucun utilisateur trouvé.</div></td></tr><?php } ?>
            </tbody></table></div></div>
    </div>
</div>
<?php require_once 'partials/foot.php'; ?>
