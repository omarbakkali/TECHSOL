<?php
require_once 'app/session.php';
require_once 'app/config.php';
require_once 'app/functions.php';
need_user();
$uid = (int)$_SESSION['user_id'];

$stmt = $cnx->prepare("SELECT r.idresrvation, r.dateresrvation, r.statut, s.nom, s.prix FROM reservations r INNER JOIN services s ON r.idservice=s.idservice WHERE r.idutilisateur=? ORDER BY r.dateresrvation DESC");
$stmt->bind_param('i', $uid);
$stmt->execute();
$mine = stmt_fetch_all($stmt);

$today = date('Y-m-d');
$aVenir = array(); $attente = 0; $confirmees = 0; $annulees = 0;
foreach ($mine as $r) {
    if ($r['statut'] == 'en attente') { $attente++; }
    if ($r['statut'] == 'confirmée') { $confirmees++; }
    if ($r['statut'] == 'annulée') { $annulees++; }
    if ($r['dateresrvation'] >= $today && $r['statut'] != 'annulée') { $aVenir[] = $r; }
}
$nbAvenir = count($aVenir);
$aVenir = array_slice(array_reverse($aVenir), 0, 5);

$page_title = 'Accueil';
require_once 'partials/head.php';
require_once 'partials/menu_user.php';
page_header('Bienvenue', 'Bonjour '.$_SESSION['user_prenom'], 'Retrouvez et gérez vos réservations en toute simplicité.', '<a class="btn btn-primary" href="mesreservations.php"><i class="bi bi-plus-lg me-1"></i>Nouvelle réservation</a>');
show_flash();
?>
<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="stat-card"><div class="stat-ico ico-blue"><i class="bi bi-calendar-check"></i></div><div><div class="stat-label">Mes réservations</div><div class="stat-number"><?php echo count($mine); ?></div></div></div></div>
    <div class="col-md-4"><div class="stat-card"><div class="stat-ico ico-green"><i class="bi bi-calendar-event"></i></div><div><div class="stat-label">À venir</div><div class="stat-number"><?php echo $nbAvenir; ?></div></div></div></div>
    <div class="col-md-4"><div class="stat-card"><div class="stat-ico ico-amber"><i class="bi bi-hourglass-split"></i></div><div><div class="stat-label">En attente</div><div class="stat-number"><?php echo $attente; ?></div></div></div></div>
</div>
<div class="client-welcome mb-4">
    <div class="client-welcome-copy">
        <span class="client-eyebrow"><i class="bi bi-stars me-1"></i>Votre espace TECHSOL</span>
        <h3>Organisez vos réservations en toute simplicité.</h3>
        <p>Consultez les services, choisissez une date disponible et suivez vos demandes depuis votre espace personnel.</p>
    </div>
    <div class="client-welcome-actions">
        <a class="btn btn-light" href="services-client.php"><i class="bi bi-grid-1x2 me-1"></i>Explorer les services</a>
        <a class="btn btn-outline-light" href="mon-profil.php"><i class="bi bi-person-gear me-1"></i>Mon profil</a>
    </div>
</div>
<?php if ($attente > 0) { ?>
<div class="alert client-notice soft-alert mb-4"><i class="bi bi-bell-fill me-2"></i><strong><?php echo (int)$attente; ?> demande(s) en attente.</strong> Vous pouvez consulter leur statut dans <a href="mesreservations.php" class="fw-semibold">Mes réservations</a>.</div>
<?php } ?>
<div class="card-pro client-notifications mb-4">
    <div class="client-notifications-head"><h5><i class="bi bi-bell me-2 text-primary"></i>Notifications de réservation</h5><a class="small fw-semibold" href="mesreservations.php">Voir tout →</a></div>
    <?php if (!$mine) { ?><div class="muted small">Vos notifications apparaîtront ici après votre première demande.</div><?php } else { ?>
        <?php $recentNotices = array_slice($mine, 0, 4); foreach ($recentNotices as $notice) {
            $noticeIcon = $notice['statut'] == 'confirmée' ? 'check-circle-fill' : ($notice['statut'] == 'annulée' ? 'x-circle-fill' : 'hourglass-split');
            $noticeText = $notice['statut'] == 'confirmée' ? 'Votre réservation est confirmée.' : ($notice['statut'] == 'annulée' ? 'Cette réservation a été annulée.' : 'Votre demande est en attente de confirmation.');
        ?>
        <div class="client-notification"><span class="client-notification-icon"><i class="bi bi-<?php echo $noticeIcon; ?>"></i></span><div><p><strong><?php echo e($notice['nom']); ?></strong> — <?php echo e($noticeText); ?></p><small>Date de réservation : <?php echo fmt_date($notice['dateresrvation']); ?> · Statut actuel</small></div></div>
        <?php } ?>
    <?php } ?>
</div>
<div class="row g-3 mb-4">
    <div class="col-md-4"><a class="quick-action" href="services-client.php"><span class="quick-action-icon"><i class="bi bi-search"></i></span><span><b>Découvrir les services</b><small>Voir les espaces et tarifs</small></span><i class="bi bi-arrow-up-right ms-auto"></i></a></div>
    <div class="col-md-4"><a class="quick-action" href="mesreservations.php"><span class="quick-action-icon"><i class="bi bi-calendar-plus"></i></span><span><b>Nouvelle réservation</b><small>Choisir service et date</small></span><i class="bi bi-arrow-up-right ms-auto"></i></a></div>
    <div class="col-md-4"><a class="quick-action" href="disponibilites.php"><span class="quick-action-icon"><i class="bi bi-calendar3-week"></i></span><span><b>Disponibilités</b><small>Consulter le calendrier</small></span><i class="bi bi-arrow-up-right ms-auto"></i></a></div>
</div>
<div class="table-card"><div class="card-head"><h5>Prochaines réservations</h5><a class="small fw-semibold" href="mesreservations.php">Gérer →</a></div>
<?php if (!$aVenir) { ?><div class="empty"><i class="bi bi-calendar-plus"></i>Aucune réservation à venir.<br><a class="btn btn-primary btn-sm mt-3" href="mesreservations.php">Réserver un service</a></div><?php } else { ?>
<div class="table-responsive"><table class="table table-hover"><thead><tr><th>Service</th><th>Date</th><th>Prix</th><th>Statut</th></tr></thead><tbody>
<?php foreach ($aVenir as $r) { ?><tr><td class="fw-semibold"><?php echo e($r['nom']); ?></td><td><?php echo fmt_date($r['dateresrvation']); ?></td><td><?php echo fmt_price($r['prix']); ?></td><td><?php echo statut_badge($r['statut']); ?></td></tr><?php } ?>
</tbody></table></div><?php } ?></div>
<?php require_once 'partials/foot.php'; ?>
