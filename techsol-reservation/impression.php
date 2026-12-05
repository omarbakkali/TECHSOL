<?php
require_once 'app/session.php';
require_once 'app/config.php';
require_once 'app/functions.php';
need_admin();

$type = isset($_GET['type']) ? $_GET['type'] : '';
$du = isset($_GET['du']) ? $_GET['du'] : '';
$au = isset($_GET['au']) ? $_GET['au'] : '';
$erreur = '';
if ($type == 'reservations' && !(valid_date($du) && valid_date($au) && $du <= $au)) {
    $erreur = 'Choisissez une période valide (la date de début doit précéder la date de fin).';
}

$page_title = 'Impression';
require_once 'partials/head.php';
require_once 'partials/menu_admin.php';
page_header('Documents', 'Impression', 'Générez des listes prêtes à imprimer ou à enregistrer en PDF.');
?>
<div class="row g-3 mb-4 no-print">
    <div class="col-md-4"><a class="stat-card text-dark" href="impression.php?type=utilisateurs"><div class="stat-ico ico-violet"><i class="bi bi-people"></i></div><div><div class="fw-semibold">Utilisateurs</div><div class="muted small">Liste complète des comptes</div></div></a></div>
    <div class="col-md-4"><a class="stat-card text-dark" href="impression.php?type=services"><div class="stat-ico ico-blue"><i class="bi bi-grid-1x2"></i></div><div><div class="fw-semibold">Services</div><div class="muted small">Catalogue et tarifs</div></div></a></div>
    <div class="col-md-4"><div class="form-card">
        <div class="fw-semibold mb-2"><i class="bi bi-calendar-range me-1"></i>Réservations par période</div>
        <form method="get" class="row g-2"><input type="hidden" name="type" value="reservations">
            <div class="col-6"><input type="date" class="form-control" name="du" value="<?php echo e($du); ?>" required></div>
            <div class="col-6"><input type="date" class="form-control" name="au" value="<?php echo e($au); ?>" required></div>
            <div class="col-12"><button class="btn btn-primary w-100">Afficher</button></div>
        </form>
    </div></div>
</div>

<?php if ($type != '') { ?>
    <?php if ($erreur != '') { ?><div class="alert alert-warning soft-alert"><?php echo e($erreur); ?></div>
    <?php } else { ?>
    <div class="mb-3 no-print"><button onclick="window.print()" class="btn btn-dark"><i class="bi bi-printer me-1"></i>Imprimer / Enregistrer en PDF</button>
        <a class="btn btn-outline-success ms-1" href="export.php?<?php echo e(http_build_query(array('type' => $type, 'du' => $du, 'au' => $au))); ?>"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Exporter en CSV (Excel)</a></div>
    <div class="table-card"><div class="p-3 p-print-0">
    <?php
    if ($type == 'utilisateurs') {
        print_head('Liste des utilisateurs');
        $rows = fetch_all($cnx, "SELECT idutilisateur, nom, prenom, email, datecreation FROM utilisateurs WHERE nom<>'' ORDER BY nom, prenom"); ?>
        <table class="table"><thead><tr><th>#</th><th>Nom</th><th>Prénom</th><th>Email</th><th>Création</th></tr></thead><tbody>
        <?php foreach ($rows as $r) { ?><tr><td><?php echo (int)$r['idutilisateur']; ?></td><td><?php echo e($r['nom']); ?></td><td><?php echo e($r['prenom']); ?></td><td><?php echo e($r['email']); ?></td><td><?php echo fmt_date($r['datecreation']); ?></td></tr><?php } ?>
        </tbody></table><div class="muted small"><?php echo count($rows); ?> utilisateur(s)</div>
    <?php } elseif ($type == 'services') {
        print_head('Catalogue des services');
        $rows = fetch_services($cnx); ?>
        <table class="table"><thead><tr><th>#</th><th>Service</th><th>Description</th><th class="text-end">Prix</th></tr></thead><tbody>
        <?php foreach ($rows as $r) { ?><tr><td><?php echo (int)$r['idservice']; ?></td><td class="fw-semibold"><?php echo e($r['nom']); ?></td><td><?php echo e($r['description']); ?></td><td class="text-end text-nowrap"><?php echo fmt_price($r['prix']); ?></td></tr><?php } ?>
        </tbody></table><div class="muted small"><?php echo count($rows); ?> service(s)</div>
    <?php } elseif ($type == 'reservations') {
        print_head('Réservations du '.fmt_date($du).' au '.fmt_date($au));
        $st = $cnx->prepare("SELECT r.idresrvation, r.dateresrvation, r.statut, u.nom AS unom, u.prenom AS uprenom, s.nom AS snom, s.prix FROM reservations r INNER JOIN utilisateurs u ON r.idutilisateur=u.idutilisateur INNER JOIN services s ON r.idservice=s.idservice WHERE r.dateresrvation BETWEEN ? AND ? ORDER BY r.dateresrvation, r.idresrvation");
        $st->bind_param('ss', $du, $au);
        $st->execute();
        $res = stmt_fetch_all($st);
        $total = 0; $n = 0; ?>
        <table class="table"><thead><tr><th>#</th><th>Client</th><th>Service</th><th>Date</th><th>Statut</th><th class="text-end">Montant</th></tr></thead><tbody>
        <?php foreach ($res as $r) { $n++; if ($r['statut'] != 'annulée') { $total += $r['prix']; } ?>
            <tr><td><?php echo (int)$r['idresrvation']; ?></td><td><?php echo e($r['unom'].' '.$r['uprenom']); ?></td><td><?php echo e($r['snom']); ?></td><td><?php echo fmt_date($r['dateresrvation']); ?></td><td><?php echo statut_badge($r['statut']); ?></td><td class="text-end text-nowrap"><?php echo fmt_price($r['prix']); ?></td></tr>
        <?php } ?>
        <?php if ($n == 0) { ?><tr><td colspan="6" class="text-center muted py-4">Aucune réservation sur cette période.</td></tr><?php } ?>
        </tbody></table>
        <div class="d-flex justify-content-between"><span class="muted small"><?php echo $n; ?> réservation(s)</span><span class="fw-bold">Total hors annulations : <?php echo fmt_price($total); ?></span></div>
    <?php } ?>
    </div></div>
    <?php } ?>
<?php } ?>
<?php require_once 'partials/foot.php'; ?>
