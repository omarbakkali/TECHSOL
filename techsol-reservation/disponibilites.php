<?php
require_once 'app/session.php';
require_once 'app/config.php';
require_once 'app/functions.php';
need_user();

$services = fetch_services($cnx);
$sid = isset($_GET['service']) ? (int)$_GET['service'] : 0;
$service = null;
foreach ($services as $sv) {
    if ((int)$sv['idservice'] == $sid) { $service = $sv; break; }
}
if (!$service && count($services)) {
    $service = $services[0];
    $sid = (int)$service['idservice'];
}
$month = isset($_GET['m']) ? trim($_GET['m']) : date('Y-m');
if (!preg_match('/^([0-9]{4})-([0-9]{2})$/', $month, $mm) || (int)$mm[2] < 1 || (int)$mm[2] > 12 || (int)$mm[1] < 2000 || (int)$mm[1] > 2100) {
    $month = date('Y-m');
}
$first = strtotime($month.'-01');
$monthStart = date('Y-m-01', $first);
$monthEnd = date('Y-m-t', $first);
$prev = date('Y-m', strtotime($monthStart.' -1 month'));
$next = date('Y-m', strtotime($monthStart.' +1 month'));
$monthNames = array(1=>'Janvier',2=>'Février',3=>'Mars',4=>'Avril',5=>'Mai',6=>'Juin',7=>'Juillet',8=>'Août',9=>'Septembre',10=>'Octobre',11=>'Novembre',12=>'Décembre');
$monthLabel = $monthNames[(int)date('n',$first)].' '.date('Y',$first);
$booked = array();
if ($service) {
    $st = $cnx->prepare("SELECT dateresrvation FROM reservations WHERE idservice=? AND dateresrvation BETWEEN ? AND ? AND statut<>'annulée'");
    $st->bind_param('iss', $sid, $monthStart, $monthEnd);
    $st->execute();
    foreach (stmt_fetch_all($st) as $row) { $booked[] = $row['dateresrvation']; }
}
$page_title = 'Disponibilités';
require_once 'partials/head.php';
require_once 'partials/menu_user.php';
$svcName = $service ? $service['nom'] : 'Aucun service';
page_header('Planning client', 'Calendrier des disponibilités', 'Choisissez un service pour voir les dates déjà réservées et les jours encore disponibles.', '<a href="mesreservations.php" class="btn btn-primary"><i class="bi bi-calendar-plus me-1"></i>Mes réservations</a>');
show_flash();
?>
<div class="availability-toolbar card-pro mb-4">
    <form method="get" class="availability-filter">
        <label class="form-label fw-semibold mb-1" for="service-calendar">Service</label>
        <select class="form-select" id="service-calendar" name="service" onchange="this.form.submit()">
            <?php foreach ($services as $sv) { ?><option value="<?php echo (int)$sv['idservice']; ?>" <?php echo $sid == $sv['idservice'] ? 'selected' : ''; ?>><?php echo e($sv['nom'].' — '.fmt_price($sv['prix'])); ?></option><?php } ?>
        </select>
        <input type="hidden" name="m" value="<?php echo e($month); ?>">
    </form>
    <div class="availability-legend">
        <span><i class="legend-dot legend-free"></i>Disponible</span>
        <span><i class="legend-dot legend-busy"></i>Réservé</span>
        <span><i class="legend-dot legend-past"></i>Passé</span>
    </div>
</div>
<div class="availability-calendar card-pro">
    <div class="availability-month">
        <a class="btn btn-sm btn-outline-secondary" href="disponibilites.php?service=<?php echo (int)$sid; ?>&m=<?php echo e($prev); ?>" aria-label="Mois précédent"><i class="bi bi-chevron-left"></i></a>
        <h3><?php echo e($monthLabel); ?></h3>
        <a class="btn btn-sm btn-outline-secondary" href="disponibilites.php?service=<?php echo (int)$sid; ?>&m=<?php echo e($next); ?>" aria-label="Mois suivant"><i class="bi bi-chevron-right"></i></a>
    </div>
    <?php if (!$service) { ?>
        <div class="empty"><i class="bi bi-calendar-x"></i>Aucun service n'est disponible pour le moment.</div>
    <?php } else { ?>
    <div class="calendar-grid calendar-weekdays">
        <?php foreach (array('Lun','Mar','Mer','Jeu','Ven','Sam','Dim') as $wd) { ?><div><?php echo $wd; ?></div><?php } ?>
    </div>
    <div class="calendar-grid calendar-days">
        <?php
        $offset = (int)date('N', $first) - 1;
        for ($blank=0; $blank<$offset; $blank++) { echo '<div class="calendar-day calendar-empty"></div>'; }
        $days = (int)date('t', $first);
        $today = date('Y-m-d');
        for ($day=1; $day<=$days; $day++) {
            $iso = date('Y-m-d', mktime(12,0,0,(int)date('n',$first),$day,(int)date('Y',$first)));
            $isBooked = in_array($iso, $booked);
            $isPast = $iso < $today;
            $cls = 'calendar-day';
            if ($isPast) { $cls .= ' calendar-past'; }
            elseif ($isBooked) { $cls .= ' calendar-booked'; }
            else { $cls .= ' calendar-free'; }
            echo '<div class="'.e($cls).'">';
            echo '<span class="calendar-day-number">'.(int)$day.'</span>';
            if ($isPast) { echo '<span class="calendar-day-label">Passé</span>'; }
            elseif ($isBooked) { echo '<span class="calendar-day-label">Réservé</span>'; }
            else { echo '<a class="calendar-day-label" href="mesreservations.php?service='.(int)$sid.'&date='.e($iso).'">Réserver</a>'; }
            echo '</div>';
        }
        ?>
    </div>
    <div class="availability-footnote"><i class="bi bi-info-circle me-1"></i>Une réservation correspond à un service pour une journée. La demande reste en attente jusqu'à confirmation par l'équipe.</div>
    <?php } ?>
</div>
<?php require_once 'partials/foot.php'; ?>
