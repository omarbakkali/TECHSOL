<?php
/* ---------- Compatibilité anciennes versions de PHP (5.3+) ---------- */
if (!function_exists('hash_equals')) {
    function hash_equals($a, $b) {
        $a = (string)$a; $b = (string)$b;
        if (strlen($a) !== strlen($b)) { return false; }
        $r = 0;
        for ($i = 0; $i < strlen($a); $i++) { $r |= ord($a[$i]) ^ ord($b[$i]); }
        return $r === 0;
    }
}
if (!function_exists('password_hash')) {
    if (!defined('PASSWORD_DEFAULT')) { define('PASSWORD_DEFAULT', 1); }
    function password_hash($pw, $algo = 1) {
        if (defined('CRYPT_BLOWFISH') && CRYPT_BLOWFISH) {
            $salt = '$2a$10$'.substr(strtr(base64_encode(md5(uniqid(mt_rand(), true), true)), '+', '.'), 0, 22);
            $h = crypt($pw, $salt);
            if (is_string($h) && strlen($h) >= 60) { return $h; }
        }
        $salt = substr(md5(uniqid(mt_rand(), true)), 0, 16);
        return 'sha1$'.$salt.'$'.sha1($salt.$pw);
    }
    function password_verify($pw, $hash) {
        if (strpos($hash, 'sha1$') === 0) {
            $parts = explode('$', $hash);
            return count($parts) == 3 && hash_equals($parts[2], sha1($parts[1].$pw));
        }
        $c = crypt($pw, $hash);
        return is_string($c) && strlen($c) == strlen($hash) && hash_equals($hash, $c);
    }
}
/* Liaison dynamique de paramètres (remplace l'opérateur ... de PHP 5.6) */
function stmt_bind($stmt, $types, $params) {
    $args = array($types);
    foreach ($params as $k => $v) { $args[] = &$params[$k]; }
    call_user_func_array(array($stmt, 'bind_param'), $args);
}

/* Remplace mysqli_stmt::get_result() (qui exige le driver mysqlnd, absent sur certains PHP/WAMP) :
   retourne toutes les lignes sous forme de tableaux associatifs, avec ou sans mysqlnd. */
function stmt_fetch_all($stmt) {
    $rows = array();
    $meta = $stmt->result_metadata();
    if (!$meta) { return $rows; }
    $fields = array(); $row = array(); $bind = array();
    while ($f = $meta->fetch_field()) { $fields[] = $f->name; }
    $meta->free();
    foreach ($fields as $i => $name) { $row[$i] = null; $bind[] = &$row[$i]; }
    call_user_func_array(array($stmt, 'bind_result'), $bind);
    while ($stmt->fetch()) {
        $copy = array();
        foreach ($fields as $i => $name) { $copy[$name] = $row[$i]; }
        $rows[] = $copy;
    }
    $stmt->free_result();
    return $rows;
}
/* Retourne la première ligne (tableau associatif) ou null */
function stmt_fetch_one($stmt) {
    $rows = stmt_fetch_all($stmt);
    return $rows ? $rows[0] : null;
}

/* ---------- Affichage & navigation ---------- */
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function go($page) { header('Location: '.$page); exit(); }
function current_page() { return basename($_SERVER['PHP_SELF']); }
function nav_active($file) { return current_page() == $file ? 'active' : ''; }

function flash_message($text, $type = 'info') {
    $_SESSION['flash_text'] = $text;
    $_SESSION['flash_type'] = $type;
}
function show_flash() {
    if (!isset($_SESSION['flash_text'])) { return; }
    $type = isset($_SESSION['flash_type']) ? $_SESSION['flash_type'] : 'info';
    $icons = array('success' => 'check-circle-fill', 'danger' => 'exclamation-triangle-fill', 'warning' => 'exclamation-circle-fill', 'info' => 'info-circle-fill');
    $ico = isset($icons[$type]) ? $icons[$type] : $icons['info'];
    echo '<div class="alert alert-'.e($type).' alert-dismissible fade show soft-alert no-print" role="alert"><i class="bi bi-'.$ico.' me-2"></i>'.e($_SESSION['flash_text']).'<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button></div>';
    unset($_SESSION['flash_text'], $_SESSION['flash_type']);
}

function fmt_date($d) {
    $t = strtotime($d);
    return ($d && $t) ? date('d/m/Y', $t) : '—';
}
function fmt_price($p) { return number_format((float)$p, 2, ',', ' ').' DH'; }
function valid_date($d) {
    /* Compatible PHP 5.2 (DateTime::createFromFormat exige PHP 5.3+) */
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string)$d, $m)) { return false; }
    return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
}
function statut_badge($s) {
    $map = array('confirmée' => array('success', 'check-circle-fill'), 'en attente' => array('warning', 'hourglass-split'), 'annulée' => array('danger', 'x-circle-fill'));
    $m = isset($map[$s]) ? $map[$s] : array('secondary', 'circle');
    return '<span class="badge-soft badge-'.$m[0].'"><i class="bi bi-'.$m[1].'"></i> '.e(ucfirst($s)).'</span>';
}
function page_header($eyebrow, $title, $sub = '', $actions = '') {
    echo '<div class="page-head no-print"><div><div class="eyebrow">'.e($eyebrow).'</div><h1>'.e($title).'</h1>';
    if ($sub != '') { echo '<p class="muted mb-0">'.e($sub).'</p>'; }
    echo '</div>'.($actions != '' ? '<div class="page-actions">'.$actions.'</div>' : '').'</div>';
}

/* ---------- Sécurité : CSRF, rôles, mots de passe ---------- */
function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = function_exists('random_bytes') ? bin2hex(random_bytes(16)) : md5(uniqid(mt_rand(), true));
    }
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="'.e(csrf_token()).'">'; }
function csrf_check() {
    if (!isset($_POST['csrf']) || !isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        flash_message('Session expirée ou requête invalide. Veuillez réessayer.', 'danger');
        go(current_page());
    }
}
/* Bouton d'action en POST (suppression, annulation...) protégé par CSRF */
function action_btn($page, $act, $id, $icon, $class, $title, $confirm = '') {
    $on = $confirm != '' ? ' onsubmit="return confirm(\''.e(addslashes($confirm)).'\')"' : '';
    return '<form method="post" action="'.e($page).'" class="d-inline"'.$on.'>'.csrf_field().'<input type="hidden" name="id" value="'.(int)$id.'"><button name="act" value="'.e($act).'" class="btn btn-sm btn-icon '.e($class).'" title="'.e($title).'" aria-label="'.e($title).'"><i class="bi bi-'.e($icon).'"></i></button></form>';
}
function is_admin() { return isset($_SESSION['role']) && $_SESSION['role'] == 'admin'; }
function is_user() { return isset($_SESSION['role']) && $_SESSION['role'] == 'user' && isset($_SESSION['user_id']); }
/* Page protégée : sinon on mémorise la page demandée et on envoie vers la connexion */
function deny_access($role) {
    if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] == 'GET') {
        $u = basename($_SERVER['SCRIPT_NAME']);
        if (!empty($_SERVER['QUERY_STRING'])) { $u .= '?'.$_SERVER['QUERY_STRING']; }
        $_SESSION['next'] = array($role, $u);
    }
    go('authentification.php');
}
function need_admin() { if (!is_admin()) { deny_access('admin'); } }
function need_user() { if (!is_user()) { deny_access('user'); } }
/* Ferme la session de connexion (en gardant la page demandée) */
function logout_keep_next() {
    unset($_SESSION['role'], $_SESSION['user_id'], $_SESSION['user_nom'], $_SESSION['user_prenom'], $_SESSION['user_email'], $_SESSION['admin_name']);
}
/* Destination après connexion : la page demandée si elle correspond au rôle, sinon l'accueil du rôle */
function login_destination($role, $default) {
    $dest = $default;
    if (isset($_SESSION['next']) && is_array($_SESSION['next']) && $_SESSION['next'][0] == $role
        && preg_match('/^[A-Za-z0-9_-]+\.php(\?[A-Za-z0-9_=&%+.:-]*)?$/', $_SESSION['next'][1])
        && !in_array(strtok($_SESSION['next'][1], '?'), array('authentification.php', 'inscription.php', 'deconnexion.php', 'index.php'))) {
        $dest = $_SESSION['next'][1];
    }
    unset($_SESSION['next']);
    return $dest;
}

/* Vérifie un mot de passe (bcrypt, ou anciens formats clair/md5 migrés automatiquement) */
function verify_password($input, $stored) {
    if ($stored === null || $stored === '') { return array(false, false); }
    if ((strlen($stored) >= 60 && $stored[0] == '$') || strpos($stored, 'sha1$') === 0) { return array(password_verify($input, $stored), false); }
    if (hash_equals($stored, $input)) { return array(true, true); }
    if (strlen($stored) == 32 && hash_equals($stored, md5($input))) { return array(true, true); }
    return array(false, false);
}
function hash_password($pw) { return password_hash($pw, PASSWORD_DEFAULT); }

/* ---------- Données ---------- */
function count_table($cnx, $table) {
    $allowed = array('utilisateurs', 'services', 'reservations');
    if (!in_array($table, $allowed)) { return 0; }
    $res = $cnx->query("SELECT COUNT(*) AS total FROM ".$table);
    if ($res) { $row = $res->fetch_assoc(); return (int)$row['total']; }
    return 0;
}
function fetch_all($cnx, $sql) {
    $list = array();
    $res = $cnx->query($sql);
    if ($res) { while ($row = $res->fetch_assoc()) { $list[] = $row; } }
    return $list;
}
function fetch_services($cnx) { return fetch_all($cnx, "SELECT idservice, nom, description, prix FROM services ORDER BY nom"); }
function fetch_users($cnx) { return fetch_all($cnx, "SELECT idutilisateur, nom, prenom, email FROM utilisateurs WHERE nom<>'' ORDER BY nom, prenom"); }

/* Un service ne peut être réservé qu'une fois par date (hors réservations annulées) */
function is_available($cnx, $idservice, $date, $exclude = 0) {
    $stmt = $cnx->prepare("SELECT COUNT(*) FROM reservations WHERE idservice=? AND dateresrvation=? AND statut<>'annulée' AND idresrvation<>?");
    $stmt->bind_param('isi', $idservice, $date, $exclude);
    $stmt->execute();
    $stmt->bind_result($n);
    $stmt->fetch();
    $stmt->close();
    return $n == 0;
}
/* ---------- Pagination ---------- */
function page_num() { $p = isset($_GET['p']) ? (int)$_GET['p'] : 1; return $p < 1 ? 1 : $p; }
function page_url($p) { $q = $_GET; $q['p'] = $p; return current_page().'?'.http_build_query($q); }
function pager_html($total, $per, $page) {
    $pages = (int)ceil($total / $per);
    if ($pages <= 1) { return ''; }
    $h = '<nav class="no-print mt-3" aria-label="Pagination"><ul class="pagination pagination-sm justify-content-center mb-0">';
    $h .= '<li class="page-item'.($page <= 1 ? ' disabled' : '').'"><a class="page-link" href="'.e(page_url(max(1, $page - 1))).'">&laquo;</a></li>';
    for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++) {
        $h .= '<li class="page-item'.($i == $page ? ' active' : '').'"><a class="page-link" href="'.e(page_url($i)).'">'.$i.'</a></li>';
    }
    $h .= '<li class="page-item'.($page >= $pages ? ' disabled' : '').'"><a class="page-link" href="'.e(page_url(min($pages, $page + 1))).'">&raquo;</a></li>';
    return $h.'</ul></nav>';
}

/* ---------- Disponibilités ---------- */
/* Dates futures déjà prises (hors annulées), par service : array(idservice => array('AAAA-MM-JJ', ...)) */
function booked_dates($cnx, $exclude = 0) {
    $out = array();
    $rows = fetch_all($cnx, "SELECT idservice, dateresrvation FROM reservations WHERE statut<>'annulée' AND dateresrvation>='".date('Y-m-d')."' AND idresrvation<>".(int)$exclude." ORDER BY dateresrvation");
    foreach ($rows as $r) { $out[(int)$r['idservice']][] = $r['dateresrvation']; }
    return $out;
}
/* Même tableau, au format JSON pour le navigateur (sans dépendre de json_encode) */
function booked_dates_js($booked) {
    $parts = array();
    foreach ($booked as $id => $dates) { $parts[] = '"'.(int)$id.'":["'.implode('","', $dates).'"]'; }
    return '{'.implode(',', $parts).'}';
}

/* ---------- Compte administrateur modifiable (mot de passe stocké dans app/admin_hash.php) ---------- */
function save_admin_hash($hash) {
    $file = dirname(__FILE__).'/admin_hash.php';
    $code = "<?php\n/* Généré automatiquement : hash du mot de passe administrateur */\nreturn ".var_export($hash, true).";\n?>";
    return @file_put_contents($file, $code) !== false;
}

/* Filtre commun des réservations (liste admin + export CSV) : retourne array(clause WHERE, types, paramètres) */
function reservation_filter($search, $filtre, $du, $au) {
    $where = array('1=1'); $types = ''; $params = array();
    if ($search != '') {
        $where[] = "(u.nom LIKE ? OR u.prenom LIKE ? OR s.nom LIKE ? OR r.dateresrvation LIKE ?)";
        $like = '%'.$search.'%'; $types .= 'ssss';
        array_push($params, $like, $like, $like, $like);
    }
    if ($filtre != '' && in_array($filtre, statuts())) { $where[] = "r.statut=?"; $types .= 's'; $params[] = $filtre; }
    if ($du != '' && valid_date($du)) { $where[] = "r.dateresrvation>=?"; $types .= 's'; $params[] = $du; }
    if ($au != '' && valid_date($au)) { $where[] = "r.dateresrvation<=?"; $types .= 's'; $params[] = $au; }
    return array(implode(' AND ', $where), $types, $params);
}

function statuts() { return array('en attente', 'confirmée', 'annulée'); }
/* En-tête visible uniquement à l'impression */
function print_head($title) {
    echo '<div class="print-head"><div><div class="fs-4 fw-bold">'.APP_NAME.'</div><div>'.e($title).'</div></div><div>Édité le '.date('d/m/Y à H:i').'</div></div>';
}
?>
