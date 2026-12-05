<?php
require_once 'app/session.php';
require_once 'app/config.php';
require_once 'app/functions.php';
need_user();

$services = fetch_services($cnx);
$booked = booked_dates($cnx);

$page_title = 'Services';
require_once 'partials/head.php';
require_once 'partials/menu_user.php';
page_header('Catalogue', 'Nos services', 'Choisissez un espace et consultez ses prochaines dates déjà réservées.');
show_flash();
?>
<?php if (!$services) { ?><div class="table-card"><div class="empty"><i class="bi bi-grid"></i>Aucun service disponible pour le moment.</div></div><?php } else { ?>
<div class="row g-3">
<?php foreach ($services as $s) { $sid = (int)$s['idservice']; $prises = isset($booked[$sid]) ? $booked[$sid] : array(); ?>
    <div class="col-md-6 col-xl-4"><div class="card-pro h-100 p-4 d-flex flex-column">
        <div class="d-flex justify-content-between align-items-start mb-2"><h5 class="mb-0"><?php echo e($s['nom']); ?></h5><span class="badge-soft badge-secondary text-nowrap"><?php echo fmt_price($s['prix']); ?></span></div>
        <p class="muted flex-grow-1"><?php echo $s['description'] != '' ? e($s['description']) : 'Aucune description.'; ?></p>
        <div class="small mb-3"><div class="muted mb-1"><i class="bi bi-calendar-x me-1"></i>Prochaines dates prises</div>
            <?php if (!$prises) { ?><span class="badge-soft badge-success"><i class="bi bi-check-circle-fill"></i> Entièrement disponible</span>
            <?php } else { foreach (array_slice($prises, 0, 6) as $d) { ?><span class="badge-soft badge-secondary me-1 mb-1"><?php echo fmt_date($d); ?></span><?php } if (count($prises) > 6) { ?><span class="muted">+<?php echo count($prises) - 6; ?></span><?php } } ?>
        </div>
        <a class="btn btn-primary" href="mesreservations.php?service=<?php echo $sid; ?>"><i class="bi bi-calendar-plus me-1"></i>Réserver</a>
    </div></div>
<?php } ?>
</div>
<?php } ?>
<?php require_once 'partials/foot.php'; ?>
