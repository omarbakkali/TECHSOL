<?php
require_once 'app/session.php';
require_once 'app/config.php';
require_once 'app/functions.php';
need_admin();

$mois = isset($_GET['m']) ? $_GET['m'] : date('Y-m');
if (!preg_match('/^(\d{4})-(\d{2})$/', $mois, $mm) || (int)$mm[2] < 1 || (int)$mm[2] > 12) { $mois = date('Y-m'); preg_match('/^(\d{4})-(\d{2})$/', $mois, $mm); }
$annee = (int)$mm[1]; $mo = (int)$mm[2];
$premier = mktime(0, 0, 0, $mo, 1, $annee);
$nbJours = (int)date('t', $premier);
$decalage = (int)date('N', $premier) - 1; /* 0 = lundi */
$prev = date('Y-m', mktime(0, 0, 0, $mo - 1, 1, $annee));
$next = date('Y-m', mktime(0, 0, 0, $mo + 1, 1, $annee));
$noms = array('', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre');

$d1 = sprintf('%04d-%02d-01', $annee, $mo);
$d2 = sprintf('%04d-%02d-%02d', $annee, $mo, $nbJours);
$st = $cnx->prepare("SELECT r.idresrvation, r.dateresrvation, r.statut, u.nom AS unom, u.prenom AS uprenom, s.nom AS snom FROM reservations r INNER JOIN utilisateurs u ON r.idutilisateur=u.idutilisateur INNER JOIN services s ON r.idservice=s.idservice WHERE r.dateresrvation BETWEEN ? AND ? AND r.statut<>'annulée' ORDER BY r.dateresrvation, s.nom");
$st->bind_param('ss', $d1, $d2);
$st->execute();
$par = array();
foreach (stmt_fetch_all($st) as $r) { $j = (int)substr($r['dateresrvation'], 8, 2); $par[$j][] = $r; }

$page_title = 'Calendrier';
require_once 'partials/head.php';
require_once 'partials/menu_admin.php';
page_header('Planning', 'Calendrier des réservations', 'Visualisez les réservations du mois (hors annulées).',
    '<a class="btn btn-outline-secondary" href="calendrier.php?m='.$prev.'"><i class="bi bi-chevron-left"></i></a><span class="btn btn-light disabled fw-semibold">'.$noms[$mo].' '.$annee.'</span><a class="btn btn-outline-secondary" href="calendrier.php?m='.$next.'"><i class="bi bi-chevron-right"></i></a><a class="btn btn-outline-primary" href="calendrier.php">Aujourd\'hui</a>');
show_flash();
$today = date('Y-m-d');
?>
<div class="table-card"><div class="table-responsive"><table class="table cal mb-0">
    <thead><tr><?php foreach (array('Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim') as $j) { ?><th class="text-center"><?php echo $j; ?></th><?php } ?></tr></thead><tbody>
    <?php $cell = 0; for ($row = 0; $row < 6; $row++) { if ($row * 7 - $decalage + 1 > $nbJours) { break; } ?><tr>
        <?php for ($col = 0; $col < 7; $col++) { $jour = $row * 7 + $col - $decalage + 1; ?>
            <?php if ($jour < 1 || $jour > $nbJours) { ?><td class="cal-off"></td><?php } else {
                $ds = sprintf('%04d-%02d-%02d', $annee, $mo, $jour); ?>
            <td class="<?php echo $ds == $today ? 'cal-today' : ''; ?>"><div class="cal-day"><?php echo $jour; ?></div>
                <?php if (isset($par[$jour])) { foreach ($par[$jour] as $r) { ?>
                    <a href="reservation.php?edit=<?php echo (int)$r['idresrvation']; ?>" class="cal-ev ev-<?php echo $r['statut'] == 'confirmée' ? 'ok' : 'wait'; ?>" title="<?php echo e($r['snom'].' — '.$r['unom'].' '.$r['uprenom'].' ('.$r['statut'].')'); ?>"><?php echo e($r['snom']); ?></a>
                <?php } } ?></td>
            <?php } ?>
        <?php } ?></tr>
    <?php } ?>
</tbody></table></div></div>
<div class="muted small mt-3"><span class="badge-soft badge-success">Confirmée</span> <span class="badge-soft badge-warning">En attente</span> — cliquez sur une réservation pour la modifier.</div>
<?php require_once 'partials/foot.php'; ?>
