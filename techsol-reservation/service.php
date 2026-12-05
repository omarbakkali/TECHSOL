<?php
require_once 'app/session.php';
require_once 'app/config.php';
require_once 'app/functions.php';
need_admin();

$id = 0; $nom = ''; $description = ''; $prix = '';
$errors = array();
$search = isset($_GET['q']) ? trim($_GET['q']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = isset($_POST['act']) ? $_POST['act'] : 'save';

    if ($act == 'supprimer') {
        $del = (int)$_POST['id'];
        $stmt = $cnx->prepare("DELETE FROM services WHERE idservice=?");
        $stmt->bind_param('i', $del);
        if ($stmt->execute() && $stmt->affected_rows > 0) { flash_message('Service supprimé.', 'success'); }
        else { flash_message('Suppression impossible : ce service est lié à des réservations.', 'danger'); }
        go('service.php');
    }

    $id = (int)$_POST['id'];
    $nom = trim($_POST['nom']); $description = trim($_POST['description']);
    $prix = str_replace(',', '.', trim($_POST['prix']));
    if ($nom == '') { $errors[] = 'Le nom du service est obligatoire.'; }
    if (!is_numeric($prix) || $prix < 0) { $errors[] = 'Le prix doit être un nombre positif.'; }
    if (!$errors) {
        $p = (float)$prix;
        if ($id > 0) {
            $st = $cnx->prepare("UPDATE services SET nom=?, description=?, prix=? WHERE idservice=?");
            $st->bind_param('ssdi', $nom, $description, $p, $id);
        } else {
            $st = $cnx->prepare("INSERT INTO services(nom, description, prix) VALUES(?,?,?)");
            $st->bind_param('ssd', $nom, $description, $p);
        }
        $ok = $st->execute();
        flash_message($ok ? ($id > 0 ? 'Service modifié.' : 'Service ajouté.') : 'Erreur d\'enregistrement.', $ok ? 'success' : 'danger');
        go('service.php');
    }
} elseif (isset($_GET['edit'])) {
    $st = $cnx->prepare("SELECT * FROM services WHERE idservice=?");
    $eid = (int)$_GET['edit'];
    $st->bind_param('i', $eid);
    $st->execute();
    $r = stmt_fetch_one($st);
    if ($r) { $id = $r['idservice']; $nom = $r['nom']; $description = $r['description']; $prix = $r['prix']; }
}

if ($search != '') {
    $like = '%'.$search.'%';
    $stmt = $cnx->prepare("SELECT s.*, (SELECT COUNT(*) FROM reservations r WHERE r.idservice=s.idservice) AS nb FROM services s WHERE s.nom LIKE ? OR s.description LIKE ? ORDER BY s.nom");
    $stmt->bind_param('ss', $like, $like);
} else {
    $stmt = $cnx->prepare("SELECT s.*, (SELECT COUNT(*) FROM reservations r WHERE r.idservice=s.idservice) AS nb FROM services s ORDER BY s.nom");
}
$stmt->execute();
$liste = stmt_fetch_all($stmt);

$page_title = 'Services';
require_once 'partials/head.php';
require_once 'partials/menu_admin.php';
page_header('Catalogue', 'Services', 'Gérer les espaces et prestations proposés à la réservation.', '<button onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Imprimer</button>');
show_flash();
?>
<div class="row g-4">
    <div class="col-xl-4 no-print"><div class="form-card">
        <h4><?php echo $id ? 'Modifier le service' : 'Nouveau service'; ?></h4>
        <?php foreach ($errors as $er) { ?><div class="alert alert-danger soft-alert py-2"><?php echo e($er); ?></div><?php } ?>
        <form method="post" novalidate>
            <?php echo csrf_field(); ?><input type="hidden" name="id" value="<?php echo (int)$id; ?>">
            <div class="mb-3"><label class="form-label">Nom</label><input class="form-control" name="nom" value="<?php echo e($nom); ?>" required></div>
            <div class="mb-3"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3"><?php echo e($description); ?></textarea></div>
            <div class="mb-3"><label class="form-label">Prix (DH)</label><input class="form-control" name="prix" inputmode="decimal" value="<?php echo e($prix); ?>" required></div>
            <button class="btn btn-primary w-100" name="act" value="save"><i class="bi bi-check2 me-1"></i>Enregistrer</button>
            <?php if ($id) { ?><a href="service.php" class="btn btn-light w-100 mt-2">Annuler</a><?php } ?>
        </form>
    </div></div>
    <div class="col-xl-8">
        <?php print_head('Liste des services'); ?>
        <div class="toolbar no-print"><form method="get"><input class="form-control" name="q" placeholder="Rechercher un service…" value="<?php echo e($search); ?>"><button class="btn btn-primary"><i class="bi bi-search"></i></button></form><?php if ($search != '') { ?><a href="service.php" class="btn btn-outline-secondary">Réinitialiser</a><?php } ?></div>
        <div class="table-card"><div class="table-responsive"><table class="table table-hover">
            <thead><tr><th>Service</th><th>Prix</th><th>Réservations</th><th class="no-print text-end">Actions</th></tr></thead><tbody>
            <?php $n = 0; foreach ($liste as $r) { $n++; ?>
                <tr><td><span class="fw-semibold"><?php echo e($r['nom']); ?></span><span class="cell-sub"><?php echo e($r['description']); ?></span></td><td class="fw-semibold text-nowrap"><?php echo fmt_price($r['prix']); ?></td><td><span class="badge-soft badge-secondary"><?php echo (int)$r['nb']; ?></span></td>
                <td class="no-print text-end"><a class="btn btn-sm btn-icon btn-outline-primary" href="service.php?edit=<?php echo (int)$r['idservice']; ?>" title="Modifier"><i class="bi bi-pencil"></i></a> <?php echo action_btn('service.php', 'supprimer', $r['idservice'], 'trash3', 'btn-outline-danger', 'Supprimer', 'Supprimer ce service ?'); ?></td></tr>
            <?php } ?>
            <?php if ($n == 0) { ?><tr><td colspan="4"><div class="empty"><i class="bi bi-grid"></i>Aucun service trouvé.</div></td></tr><?php } ?>
            </tbody></table></div></div>
    </div>
</div>
<?php require_once 'partials/foot.php'; ?>
