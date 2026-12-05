<?php
require_once 'app/session.php';
require_once 'app/config.php';
require_once 'app/functions.php';
need_user();

$userId = (int)$_SESSION['user_id'];
$id = 0; $idservice = 0; $date = (isset($_GET['date']) && valid_date($_GET['date']) && $_GET['date'] >= date('Y-m-d')) ? $_GET['date'] : date('Y-m-d');
$errors = array();
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$services = fetch_services($cnx);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = isset($_POST['act']) ? $_POST['act'] : 'save';
    $rid = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($act == 'annuler') {
        $st = $cnx->prepare("UPDATE reservations SET statut='annulée' WHERE idresrvation=? AND idutilisateur=? AND statut<>'annulée'");
        $st->bind_param('ii', $rid, $userId);
        $st->execute();
        flash_message($st->affected_rows > 0 ? 'Votre réservation a été annulée.' : 'Action non autorisée.', $st->affected_rows > 0 ? 'success' : 'danger');
        go('mesreservations.php');
    }
    if ($act == 'supprimer') {
        $st = $cnx->prepare("DELETE FROM reservations WHERE idresrvation=? AND idutilisateur=? AND statut='annulée'");
        $st->bind_param('ii', $rid, $userId);
        $st->execute();
        flash_message($st->affected_rows > 0 ? 'Réservation supprimée de votre historique.' : 'Seules les réservations annulées peuvent être supprimées.', $st->affected_rows > 0 ? 'success' : 'danger');
        go('mesreservations.php');
    }

    $id = $rid;
    $idservice = (int)$_POST['idservice'];
    $date = trim($_POST['dateresrvation']);
    $valid = false;
    foreach ($services as $s) { if ($s['idservice'] == $idservice) { $valid = true; } }
    if (!$valid) { $errors[] = 'Veuillez choisir un service.'; }
    if (!valid_date($date)) { $errors[] = 'Date invalide.'; }
    elseif ($date < date('Y-m-d')) { $errors[] = 'La date ne peut pas être dans le passé.'; }
    if ($id > 0 && !$errors) {
        $chk = $cnx->prepare("SELECT COUNT(*) FROM reservations WHERE idresrvation=? AND idutilisateur=? AND statut='en attente'");
        $chk->bind_param('ii', $id, $userId);
        $chk->execute(); $chk->bind_result($own); $chk->fetch(); $chk->close();
        if (!$own) { $errors[] = 'Cette réservation ne peut plus être modifiée.'; }
    }
    if (!$errors && !is_available($cnx, $idservice, $date, $id)) { $errors[] = 'Ce service n\'est pas disponible à cette date. Merci de choisir une autre date.'; }
    if (!$errors) {
        if ($id > 0) {
            $st = $cnx->prepare("UPDATE reservations SET idservice=?, dateresrvation=? WHERE idresrvation=? AND idutilisateur=? AND statut='en attente'");
            $st->bind_param('isii', $idservice, $date, $id, $userId);
        } else {
            $st = $cnx->prepare("INSERT INTO reservations(idutilisateur, idservice, dateresrvation, statut) VALUES(?,?,?, 'en attente')");
            $st->bind_param('iis', $userId, $idservice, $date);
        }
        $ok = $st->execute();
        flash_message($ok ? ($id > 0 ? 'Votre réservation a été modifiée.' : 'Demande envoyée : votre réservation est en attente de confirmation.') : 'Erreur d\'enregistrement.', $ok ? 'success' : 'danger');
        go('mesreservations.php');
    }
} elseif (isset($_GET['edit'])) {
    $st = $cnx->prepare("SELECT idresrvation, idservice, dateresrvation FROM reservations WHERE idresrvation=? AND idutilisateur=? AND statut='en attente'");
    $eid = (int)$_GET['edit'];
    $st->bind_param('ii', $eid, $userId);
    $st->execute();
    $r = stmt_fetch_one($st);
    if ($r) { $id = $r['idresrvation']; $idservice = $r['idservice']; $date = $r['dateresrvation']; }
} elseif (isset($_GET['service'])) {
    $idservice = (int)$_GET['service'];
    if (isset($_GET['date']) && valid_date($_GET['date']) && $_GET['date'] >= date('Y-m-d')) {
        $date = $_GET['date'];
    }
}

$filtre = isset($_GET['statut']) ? trim($_GET['statut']) : '';
$where = 'r.idutilisateur=?'; $types = 'i'; $params = array($userId);
if ($search != '') {
    $like = '%'.$search.'%';
    $where .= ' AND (s.nom LIKE ? OR r.statut LIKE ? OR r.dateresrvation LIKE ?)'; $types .= 'sss';
    array_push($params, $like, $like, $like);
}
if ($filtre != '' && in_array($filtre, statuts())) { $where .= ' AND r.statut=?'; $types .= 's'; $params[] = $filtre; }
$from = "FROM reservations r INNER JOIN services s ON r.idservice=s.idservice WHERE ".$where;

$cst = $cnx->prepare("SELECT COUNT(*) ".$from);
stmt_bind($cst, $types, $params);
$cst->execute(); $cst->bind_result($total); $cst->fetch(); $cst->close();
$perPage = 10; $page = page_num();
$maxPage = max(1, (int)ceil($total / $perPage)); if ($page > $maxPage) { $page = $maxPage; }
$offset = ($page - 1) * $perPage;

$stmt = $cnx->prepare("SELECT r.idresrvation, r.dateresrvation, r.statut, s.nom AS snom, s.prix ".$from." ORDER BY r.dateresrvation DESC, r.idresrvation DESC LIMIT ".(int)$perPage." OFFSET ".(int)$offset);
stmt_bind($stmt, $types, $params);
$stmt->execute();
$liste = stmt_fetch_all($stmt);
$booked = booked_dates($cnx, $id);

$page_title = 'Mes réservations';
require_once 'partials/head.php';
require_once 'partials/menu_user.php';
page_header('Espace client', 'Mes réservations', 'Réservez un service et suivez l\'état de vos demandes.', '<a href="disponibilites.php" class="btn btn-outline-primary"><i class="bi bi-calendar3-week me-1"></i>Voir les disponibilités</a><button onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Imprimer</button>');
show_flash();
?>
<div class="row g-4">
    <div class="col-xl-4 no-print"><div class="form-card">
        <h4><?php echo $id ? 'Modifier ma réservation' : 'Nouvelle réservation'; ?></h4>
        <?php foreach ($errors as $er) { ?><div class="alert alert-danger soft-alert py-2"><?php echo e($er); ?></div><?php } ?>
        <form method="post" novalidate>
            <?php echo csrf_field(); ?><input type="hidden" name="id" value="<?php echo (int)$id; ?>">
            <div class="mb-3"><label class="form-label">Service</label><select class="form-select" name="idservice" required><option value="">Choisir…</option>
                <?php foreach ($services as $s) { ?><option value="<?php echo (int)$s['idservice']; ?>" <?php echo $idservice == $s['idservice'] ? 'selected' : ''; ?>><?php echo e($s['nom'].' — '.fmt_price($s['prix'])); ?></option><?php } ?></select></div>
            <div class="mb-3"><label class="form-label">Date souhaitée</label><input type="date" class="form-control" name="dateresrvation" min="<?php echo date('Y-m-d'); ?>" value="<?php echo e($date); ?>" required></div>
            <div id="dispo" class="small mb-3" aria-live="polite"></div>
            <div class="muted small mb-3"><i class="bi bi-info-circle me-1"></i>Votre demande sera confirmée par notre équipe.</div>
            <button class="btn btn-primary w-100" name="act" value="save"><i class="bi bi-check2 me-1"></i><?php echo $id ? 'Mettre à jour' : 'Envoyer la demande'; ?></button>
            <?php if ($id) { ?><a href="mesreservations.php" class="btn btn-light w-100 mt-2">Annuler la modification</a><?php } ?>
        </form>
    </div></div>
    <div class="col-xl-8">
        <?php print_head('Mes réservations'); ?>
        <div class="toolbar no-print"><form method="get"><input class="form-control" name="q" placeholder="Rechercher dans mes réservations…" value="<?php echo e($search); ?>">
            <select class="form-select" name="statut" style="max-width:170px" onchange="this.form.submit()"><option value="">Tous statuts</option><?php foreach (statuts() as $st_) { ?><option value="<?php echo e($st_); ?>" <?php echo $filtre == $st_ ? 'selected' : ''; ?>><?php echo e(ucfirst($st_)); ?></option><?php } ?></select>
            <button class="btn btn-primary"><i class="bi bi-search"></i></button></form><?php if ($search != '' || $filtre != '') { ?><a href="mesreservations.php" class="btn btn-outline-secondary">Réinitialiser</a><?php } ?></div>
        <div class="table-card"><div class="table-responsive"><table class="table table-hover">
            <thead><tr><th>Service</th><th>Date</th><th>Prix</th><th>Statut</th><th class="no-print text-end">Actions</th></tr></thead><tbody>
            <?php $n = 0; foreach ($liste as $r) { $n++; ?>
                <tr><td class="fw-semibold"><?php echo e($r['snom']); ?></td><td class="text-nowrap"><?php echo fmt_date($r['dateresrvation']); ?></td><td class="text-nowrap"><?php echo fmt_price($r['prix']); ?></td><td><?php echo statut_badge($r['statut']); ?></td>
                <td class="no-print text-end text-nowrap">
                    <?php if ($r['statut'] == 'en attente') { ?><a class="btn btn-sm btn-icon btn-outline-primary" href="mesreservations.php?edit=<?php echo (int)$r['idresrvation']; ?>" title="Modifier"><i class="bi bi-pencil"></i></a><?php } ?>
                    <?php if ($r['statut'] == 'confirmée') { ?><a class="btn btn-sm btn-icon btn-outline-success" href="recu.php?id=<?php echo (int)$r['idresrvation']; ?>" title="Voir le reçu"><i class="bi bi-receipt"></i></a><?php } ?>
                    <?php if ($r['statut'] != 'annulée') { echo action_btn('mesreservations.php', 'annuler', $r['idresrvation'], 'x-lg', 'btn-outline-warning', 'Annuler', 'Annuler cette réservation ?'); }
                          else { echo action_btn('mesreservations.php', 'supprimer', $r['idresrvation'], 'trash3', 'btn-outline-danger', 'Supprimer', 'Supprimer cette réservation de votre historique ?'); } ?></td></tr>
            <?php } ?>
            <?php if ($n == 0) { ?><tr><td colspan="5"><div class="empty"><i class="bi bi-calendar-plus"></i>Vous n'avez aucune réservation.</div></td></tr><?php } ?>
            </tbody></table></div></div>
        <?php if ($total > 0) { ?><div class="muted small mt-2 no-print"><?php echo (int)$total; ?> réservation(s)</div><?php } ?>
        <?php echo pager_html($total, $perPage, $page); ?>
    </div>
</div>
<script>
(function () {
    var booked = <?php echo booked_dates_js($booked); ?>;
    var sel = document.querySelector('select[name=idservice]'), dt = document.querySelector('input[name=dateresrvation]'), out = document.getElementById('dispo');
    if (!sel || !dt || !out) { return; }
    function fr(x) { var p = x.split('-'); return p[2] + '/' + p[1] + '/' + p[0]; }
    function check() {
        var list = booked[sel.value] || [];
        if (!sel.value) { out.innerHTML = ''; return; }
        if (list.indexOf(dt.value) !== -1) {
            out.innerHTML = '<span class="badge-soft badge-danger"><i class="bi bi-x-circle-fill"></i> Déjà réservé à cette date</span>';
        } else {
            out.innerHTML = '<span class="badge-soft badge-success"><i class="bi bi-check-circle-fill"></i> Date disponible</span>';
        }
        if (list.length) {
            var shown = list.slice(0, 5).map(fr).join(', ');
            out.innerHTML += '<div class="muted mt-2">Dates déjà prises : ' + shown + (list.length > 5 ? '…' : '') + '</div>';
        }
    }
    sel.addEventListener('change', check); dt.addEventListener('change', check); check();
})();
</script>
<?php require_once 'partials/foot.php'; ?>
