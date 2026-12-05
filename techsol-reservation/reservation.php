<?php
require_once 'app/session.php';
require_once 'app/config.php';
require_once 'app/functions.php';
need_admin();

$id = 0; $idutilisateur = 0; $idservice = 0; $date = date('Y-m-d'); $statut = 'en attente';
$errors = array();
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$filtre = isset($_GET['statut']) ? trim($_GET['statut']) : '';
$du = isset($_GET['du']) ? trim($_GET['du']) : '';
$au = isset($_GET['au']) ? trim($_GET['au']) : '';
$users = fetch_users($cnx);
$services = fetch_services($cnx);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = isset($_POST['act']) ? $_POST['act'] : 'save';
    $rid = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($act == 'supprimer') {
        $st = $cnx->prepare("DELETE FROM reservations WHERE idresrvation=?");
        $st->bind_param('i', $rid);
        $ok = $st->execute();
        flash_message($ok ? 'Réservation supprimée.' : 'Erreur lors de la suppression.', $ok ? 'success' : 'danger');
        go('reservation.php');
    }
    if ($act == 'confirmer' || $act == 'annuler') {
        $new = $act == 'confirmer' ? 'confirmée' : 'annulée';
        $st = $cnx->prepare("UPDATE reservations SET statut=? WHERE idresrvation=?");
        $st->bind_param('si', $new, $rid);
        $ok = $st->execute();
        flash_message($ok ? 'Réservation '.($act == 'confirmer' ? 'confirmée' : 'annulée').'.' : 'Erreur lors de la mise à jour.', $ok ? 'success' : 'danger');
        go('reservation.php');
    }

    $id = $rid;
    $idutilisateur = (int)$_POST['idutilisateur'];
    $idservice = (int)$_POST['idservice'];
    $date = trim($_POST['dateresrvation']);
    $statut = trim($_POST['statut']);

    if ($idutilisateur <= 0) { $errors[] = 'Veuillez choisir un utilisateur.'; }
    if ($idservice <= 0) { $errors[] = 'Veuillez choisir un service.'; }
    if (!valid_date($date)) { $errors[] = 'Date invalide.'; }
    if (!in_array($statut, statuts())) { $errors[] = 'Statut invalide.'; }
    if (!$errors && $statut != 'annulée' && !is_available($cnx, $idservice, $date, $id)) {
        $errors[] = 'Ce service est déjà réservé à cette date. Choisissez une autre date.';
    }
    if (!$errors) {
        if ($id > 0) {
            $st = $cnx->prepare("UPDATE reservations SET idutilisateur=?, idservice=?, dateresrvation=?, statut=? WHERE idresrvation=?");
            $st->bind_param('iissi', $idutilisateur, $idservice, $date, $statut, $id);
        } else {
            $st = $cnx->prepare("INSERT INTO reservations(idutilisateur, idservice, dateresrvation, statut) VALUES(?,?,?,?)");
            $st->bind_param('iiss', $idutilisateur, $idservice, $date, $statut);
        }
        $ok = $st->execute();
        flash_message($ok ? ($id > 0 ? 'Réservation modifiée.' : 'Réservation ajoutée.') : 'Erreur d\'enregistrement.', $ok ? 'success' : 'danger');
        go('reservation.php');
    }
} elseif (isset($_GET['edit'])) {
    $st = $cnx->prepare("SELECT * FROM reservations WHERE idresrvation=?");
    $eid = (int)$_GET['edit'];
    $st->bind_param('i', $eid);
    $st->execute();
    $r = stmt_fetch_one($st);
    if ($r) { $id = $r['idresrvation']; $idutilisateur = $r['idutilisateur']; $idservice = $r['idservice']; $date = $r['dateresrvation']; $statut = $r['statut']; }
}

$flt = reservation_filter($search, $filtre, $du, $au);
$from = "FROM reservations r INNER JOIN utilisateurs u ON r.idutilisateur=u.idutilisateur INNER JOIN services s ON r.idservice=s.idservice WHERE ".$flt[0];
$cst = $cnx->prepare("SELECT COUNT(*) ".$from);
if ($flt[1] != '') { stmt_bind($cst, $flt[1], $flt[2]); }
$cst->execute(); $cst->bind_result($total); $cst->fetch(); $cst->close();
$perPage = 15; $page = page_num();
$maxPage = max(1, (int)ceil($total / $perPage)); if ($page > $maxPage) { $page = $maxPage; }
$offset = ($page - 1) * $perPage;
$stmt = $cnx->prepare("SELECT r.idresrvation, r.dateresrvation, r.statut, u.nom AS unom, u.prenom AS uprenom, u.email, s.nom AS snom, s.prix ".$from." ORDER BY r.dateresrvation DESC, r.idresrvation DESC LIMIT ".(int)$perPage." OFFSET ".(int)$offset);
if ($flt[1] != '') { stmt_bind($stmt, $flt[1], $flt[2]); }
$stmt->execute();
$liste = stmt_fetch_all($stmt);
$hasFilter = ($search != '' || $filtre != '' || $du != '' || $au != '');
$exportQuery = http_build_query(array('type' => 'reservations', 'q' => $search, 'statut' => $filtre, 'du' => $du, 'au' => $au));

$page_title = 'Réservations';
require_once 'partials/head.php';
require_once 'partials/menu_admin.php';
page_header('Gestion', 'Réservations', 'Suivre, confirmer et organiser toutes les réservations.', '<a href="export.php?'.e($exportQuery).'" class="btn btn-outline-success"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Exporter (Excel/CSV)</a><button onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Imprimer</button>');
show_flash();
?>
<div class="row g-4">
    <div class="col-xl-4 no-print"><div class="form-card">
        <h4><?php echo $id ? 'Modifier la réservation' : 'Nouvelle réservation'; ?></h4>
        <?php foreach ($errors as $er) { ?><div class="alert alert-danger soft-alert py-2"><?php echo e($er); ?></div><?php } ?>
        <form method="post" novalidate>
            <?php echo csrf_field(); ?><input type="hidden" name="id" value="<?php echo (int)$id; ?>">
            <div class="mb-3"><label class="form-label">Utilisateur</label><select class="form-select" name="idutilisateur" required><option value="">Choisir…</option>
                <?php foreach ($users as $u) { ?><option value="<?php echo (int)$u['idutilisateur']; ?>" <?php echo $idutilisateur == $u['idutilisateur'] ? 'selected' : ''; ?>><?php echo e($u['nom'].' '.$u['prenom'].' — '.$u['email']); ?></option><?php } ?></select></div>
            <div class="mb-3"><label class="form-label">Service</label><select class="form-select" name="idservice" required><option value="">Choisir…</option>
                <?php foreach ($services as $s) { ?><option value="<?php echo (int)$s['idservice']; ?>" <?php echo $idservice == $s['idservice'] ? 'selected' : ''; ?>><?php echo e($s['nom'].' ('.fmt_price($s['prix']).')'); ?></option><?php } ?></select></div>
            <div class="mb-3"><label class="form-label">Date</label><input type="date" class="form-control" name="dateresrvation" value="<?php echo e($date); ?>" required></div>
            <div class="mb-3"><label class="form-label">Statut</label><select class="form-select" name="statut"><?php foreach (statuts() as $s) { ?><option value="<?php echo e($s); ?>" <?php echo $statut == $s ? 'selected' : ''; ?>><?php echo e(ucfirst($s)); ?></option><?php } ?></select></div>
            <button class="btn btn-primary w-100" name="act" value="save"><i class="bi bi-check2 me-1"></i>Enregistrer</button>
            <?php if ($id) { ?><a href="reservation.php" class="btn btn-light w-100 mt-2">Annuler</a><?php } ?>
        </form>
    </div></div>
    <div class="col-xl-8">
        <?php print_head('Liste des réservations'); ?>
        <div class="toolbar no-print"><form method="get" class="flex-wrap"><input class="form-control" name="q" placeholder="Client, service, date…" value="<?php echo e($search); ?>">
            <select class="form-select" name="statut" style="max-width:170px" onchange="this.form.submit()"><option value="">Tous statuts</option><?php foreach (statuts() as $s) { ?><option value="<?php echo e($s); ?>" <?php echo $filtre == $s ? 'selected' : ''; ?>><?php echo e(ucfirst($s)); ?></option><?php } ?></select>
            <input type="date" class="form-control" name="du" value="<?php echo e($du); ?>" style="max-width:160px" title="Du" aria-label="Du">
            <input type="date" class="form-control" name="au" value="<?php echo e($au); ?>" style="max-width:160px" title="Au" aria-label="Au">
            <button class="btn btn-primary"><i class="bi bi-search"></i></button></form><?php if ($hasFilter) { ?><a href="reservation.php" class="btn btn-outline-secondary">Réinitialiser</a><?php } ?></div>
        <div class="table-card"><div class="table-responsive"><table class="table table-hover">
            <thead><tr><th>Client</th><th>Service</th><th>Date</th><th>Statut</th><th class="no-print text-end">Actions</th></tr></thead><tbody>
            <?php $n = 0; foreach ($liste as $r) { $n++; ?>
                <tr><td><span class="fw-semibold"><?php echo e($r['unom'].' '.$r['uprenom']); ?></span><span class="cell-sub"><?php echo e($r['email']); ?></span></td>
                <td><?php echo e($r['snom']); ?><span class="cell-sub"><?php echo fmt_price($r['prix']); ?></span></td>
                <td class="text-nowrap"><?php echo fmt_date($r['dateresrvation']); ?></td><td><?php echo statut_badge($r['statut']); ?></td>
                <td class="no-print text-end text-nowrap">
                    <?php if ($r['statut'] == 'en attente') { echo action_btn('reservation.php', 'confirmer', $r['idresrvation'], 'check-lg', 'btn-outline-success', 'Confirmer'); } ?>
                    <?php if ($r['statut'] != 'annulée') { echo action_btn('reservation.php', 'annuler', $r['idresrvation'], 'x-lg', 'btn-outline-warning', 'Annuler', 'Annuler cette réservation ?'); } ?>
                    <a class="btn btn-sm btn-icon btn-outline-primary" href="reservation.php?edit=<?php echo (int)$r['idresrvation']; ?>" title="Modifier"><i class="bi bi-pencil"></i></a>
                    <?php echo action_btn('reservation.php', 'supprimer', $r['idresrvation'], 'trash3', 'btn-outline-danger', 'Supprimer', 'Supprimer définitivement cette réservation ?'); ?></td></tr>
            <?php } ?>
            <?php if ($n == 0) { ?><tr><td colspan="5"><div class="empty"><i class="bi bi-calendar-x"></i>Aucune réservation trouvée.</div></td></tr><?php } ?>
            </tbody></table></div></div>
        <?php if ($total > 0) { ?><div class="muted small mt-2 no-print"><?php echo (int)$total; ?> réservation(s) au total · page <?php echo $page; ?>/<?php echo $maxPage; ?></div><?php } ?>
        <?php echo pager_html($total, $perPage, $page); ?>
    </div>
</div>
<?php require_once 'partials/foot.php'; ?>
