<?php
require_once 'app/session.php';
require_once 'app/config.php';
require_once 'app/functions.php';
need_admin();

$totalUsers = count_table($cnx, 'utilisateurs');
$totalServices = count_table($cnx, 'services');
$totalReservations = count_table($cnx, 'reservations');
$rev = fetch_all($cnx, "SELECT COALESCE(SUM(s.prix),0) AS t FROM reservations r INNER JOIN services s ON r.idservice=s.idservice WHERE r.statut='confirmée'");
$revenu = $rev ? $rev[0]['t'] : 0;

$parStatut = array('confirmée' => 0, 'en attente' => 0, 'annulée' => 0);
foreach (fetch_all($cnx, "SELECT statut, COUNT(*) AS n FROM reservations GROUP BY statut") as $r) {
    if (isset($parStatut[$r['statut']])) { $parStatut[$r['statut']] = (int)$r['n']; }
}
$barColor = array('confirmée' => '#16a34a', 'en attente' => '#f59e0b', 'annulée' => '#ef4444');

$dernieres = fetch_all($cnx, "SELECT r.idresrvation, r.dateresrvation, r.statut, u.nom AS unom, u.prenom AS uprenom, s.nom AS snom FROM reservations r INNER JOIN utilisateurs u ON r.idutilisateur=u.idutilisateur INNER JOIN services s ON r.idservice=s.idservice ORDER BY r.idresrvation DESC LIMIT 6");

$aConfirmer = fetch_all($cnx, "SELECT r.idresrvation, r.dateresrvation, u.nom AS unom, u.prenom AS uprenom, s.nom AS snom FROM reservations r INNER JOIN utilisateurs u ON r.idutilisateur=u.idutilisateur INNER JOIN services s ON r.idservice=s.idservice WHERE r.statut='en attente' ORDER BY r.dateresrvation LIMIT 5");
$parService = fetch_all($cnx, "SELECT s.nom, COUNT(r.idresrvation) AS nb, COALESCE(SUM(CASE WHEN r.statut='confirmée' THEN s.prix ELSE 0 END),0) AS ca FROM services s LEFT JOIN reservations r ON r.idservice=s.idservice GROUP BY s.idservice, s.nom ORDER BY ca DESC, nb DESC LIMIT 6");
$maxCa = 0; foreach ($parService as $ps) { if ($ps['ca'] > $maxCa) { $maxCa = (float)$ps['ca']; } }
$mdpDefaut = !file_exists(dirname(__FILE__).'/app/admin_hash.php');

$page_title = 'Tableau de bord';
require_once 'partials/head.php';
require_once 'partials/menu_admin.php';
page_header('Vue d\'ensemble', 'Tableau de bord', 'Activité de la plateforme en un coup d\'œil.', '<a class="btn btn-primary" href="reservation.php"><i class="bi bi-plus-lg me-1"></i>Nouvelle réservation</a>');
show_flash();
?>
<?php if ($mdpDefaut) { ?><div class="alert alert-warning soft-alert"><i class="bi bi-shield-exclamation me-2"></i>Le mot de passe administrateur par défaut est toujours actif. <a class="fw-semibold" href="admin-profil.php">Le changer maintenant</a></div><?php } ?>
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-ico ico-blue"><i class="bi bi-calendar-check"></i></div><div><div class="stat-label">Réservations</div><div class="stat-number"><?php echo $totalReservations; ?></div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-ico ico-amber"><i class="bi bi-hourglass-split"></i></div><div><div class="stat-label">En attente</div><div class="stat-number"><?php echo $parStatut['en attente']; ?></div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-ico ico-violet"><i class="bi bi-people"></i></div><div><div class="stat-label">Utilisateurs</div><div class="stat-number"><?php echo $totalUsers; ?></div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-ico ico-green"><i class="bi bi-cash-coin"></i></div><div><div class="stat-label">Chiffre confirmé</div><div class="stat-number fs-4"><?php echo fmt_price($revenu); ?></div></div></div></div>
</div>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-pro h-100"><div class="card-head"><h5>Répartition par statut</h5></div><div class="p-3">
            <?php foreach ($parStatut as $s => $n) { $pct = $totalReservations > 0 ? round($n * 100 / $totalReservations) : 0; ?>
                <div class="mb-3"><div class="d-flex justify-content-between mb-1"><?php echo statut_badge($s); ?><span class="fw-semibold"><?php echo $n; ?> <span class="muted fw-normal">(<?php echo $pct; ?>%)</span></span></div>
                <div class="bar"><span style="width:<?php echo $pct; ?>%;background:<?php echo $barColor[$s]; ?>"></span></div></div>
            <?php } ?>
            <div class="muted small mt-2"><i class="bi bi-grid-1x2 me-1"></i><?php echo $totalServices; ?> services disponibles</div>
        </div></div>
    </div>
    <div class="col-lg-8">
        <div class="table-card"><div class="card-head"><h5>Dernières réservations</h5><a class="small fw-semibold" href="reservation.php">Tout voir →</a></div>
        <?php if (!$dernieres) { ?><div class="empty"><i class="bi bi-inbox"></i>Aucune réservation pour le moment.</div><?php } else { ?>
        <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Client</th><th>Service</th><th>Date</th><th>Statut</th></tr></thead><tbody>
        <?php foreach ($dernieres as $r) { ?><tr><td class="fw-semibold"><?php echo e($r['unom'].' '.$r['uprenom']); ?></td><td><?php echo e($r['snom']); ?></td><td><?php echo fmt_date($r['dateresrvation']); ?></td><td><?php echo statut_badge($r['statut']); ?></td></tr><?php } ?>
        </tbody></table></div><?php } ?></div>
    </div>
</div>
<div class="row g-3 mt-1">
    <div class="col-lg-7">
        <div class="table-card"><div class="card-head"><h5><i class="bi bi-hourglass-split me-2 text-warning"></i>Demandes à confirmer</h5><a class="small fw-semibold" href="reservation.php?statut=en+attente">Tout voir →</a></div>
        <?php if (!$aConfirmer) { ?><div class="empty"><i class="bi bi-check2-all"></i>Aucune demande en attente.</div><?php } else { ?>
        <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Client</th><th>Service</th><th>Date</th><th class="text-end">Actions</th></tr></thead><tbody>
        <?php foreach ($aConfirmer as $r) { ?><tr><td class="fw-semibold"><?php echo e($r['unom'].' '.$r['uprenom']); ?></td><td><?php echo e($r['snom']); ?></td><td class="text-nowrap"><?php echo fmt_date($r['dateresrvation']); ?></td>
            <td class="text-end text-nowrap"><?php echo action_btn('reservation.php', 'confirmer', $r['idresrvation'], 'check-lg', 'btn-outline-success', 'Confirmer'); ?> <?php echo action_btn('reservation.php', 'annuler', $r['idresrvation'], 'x-lg', 'btn-outline-warning', 'Refuser', 'Refuser cette demande ?'); ?></td></tr><?php } ?>
        </tbody></table></div><?php } ?></div>
    </div>
    <div class="col-lg-5">
        <div class="card-pro h-100"><div class="card-head"><h5>Chiffre confirmé par service</h5></div><div class="p-3">
            <?php if (!$parService) { ?><div class="muted">Aucun service.</div><?php } foreach ($parService as $ps) { $w = $maxCa > 0 ? round($ps['ca'] * 100 / $maxCa) : 0; ?>
                <div class="mb-3"><div class="d-flex justify-content-between mb-1"><span class="fw-semibold"><?php echo e($ps['nom']); ?></span><span><?php echo fmt_price($ps['ca']); ?> <span class="muted">· <?php echo (int)$ps['nb']; ?> rés.</span></span></div>
                <div class="bar"><span style="width:<?php echo $w; ?>%;background:#2563eb"></span></div></div>
            <?php } ?>
        </div></div>
    </div>
</div>
<?php require_once 'partials/foot.php'; ?>
