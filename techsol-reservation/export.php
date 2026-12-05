<?php
require_once 'app/session.php';
require_once 'app/config.php';
require_once 'app/functions.php';
need_admin();

/* Export CSV (séparateur ; + BOM UTF-8 : s'ouvre directement dans Excel) */
function csv_line($fields) {
    $out = array();
    foreach ($fields as $f) {
        $f = (string)$f;
        if ($f != '' && strpos('=+-@', $f[0]) !== false) { $f = "'".$f; } /* neutralise l'injection de formules Excel */
        $out[] = '"'.str_replace('"', '""', $f).'"';
    }
    return implode(';', $out)."\r\n";
}

$type = isset($_GET['type']) ? $_GET['type'] : '';
$lines = '';

if ($type == 'reservations') {
    $search = isset($_GET['q']) ? trim($_GET['q']) : '';
    $filtre = isset($_GET['statut']) ? trim($_GET['statut']) : '';
    $du = isset($_GET['du']) ? trim($_GET['du']) : '';
    $au = isset($_GET['au']) ? trim($_GET['au']) : '';
    $flt = reservation_filter($search, $filtre, $du, $au);
    $stmt = $cnx->prepare("SELECT r.idresrvation, u.nom AS unom, u.prenom AS uprenom, u.email, s.nom AS snom, s.prix, r.dateresrvation, r.statut FROM reservations r INNER JOIN utilisateurs u ON r.idutilisateur=u.idutilisateur INNER JOIN services s ON r.idservice=s.idservice WHERE ".$flt[0]." ORDER BY r.dateresrvation DESC, r.idresrvation DESC");
    if ($flt[1] != '') { stmt_bind($stmt, $flt[1], $flt[2]); }
    $stmt->execute();
    $lines .= csv_line(array('N°', 'Nom', 'Prénom', 'Email', 'Service', 'Prix (DH)', 'Date', 'Statut'));
    foreach (stmt_fetch_all($stmt) as $r) {
        $lines .= csv_line(array($r['idresrvation'], $r['unom'], $r['uprenom'], $r['email'], $r['snom'], number_format((float)$r['prix'], 2, ',', ''), fmt_date($r['dateresrvation']), $r['statut']));
    }
} elseif ($type == 'utilisateurs') {
    $lines .= csv_line(array('N°', 'Nom', 'Prénom', 'Email', 'Création', 'Réservations'));
    foreach (fetch_all($cnx, "SELECT u.idutilisateur, u.nom, u.prenom, u.email, u.datecreation, (SELECT COUNT(*) FROM reservations r WHERE r.idutilisateur=u.idutilisateur) AS nb FROM utilisateurs u WHERE u.nom<>'' ORDER BY u.nom, u.prenom") as $r) {
        $lines .= csv_line(array($r['idutilisateur'], $r['nom'], $r['prenom'], $r['email'], fmt_date($r['datecreation']), $r['nb']));
    }
} elseif ($type == 'services') {
    $lines .= csv_line(array('N°', 'Service', 'Description', 'Prix (DH)'));
    foreach (fetch_services($cnx) as $r) {
        $lines .= csv_line(array($r['idservice'], $r['nom'], $r['description'], number_format((float)$r['prix'], 2, ',', '')));
    }
} else {
    go('dashboard.php');
}

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="techsol_'.$type.'_'.date('Ymd').'.csv"');
echo "\xEF\xBB\xBF".$lines;
exit();
