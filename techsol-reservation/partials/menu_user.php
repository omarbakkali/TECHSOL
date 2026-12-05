<?php
$nav_home = 'user-menu.php';
$role_label = 'Espace client';
$nav_pending = 0;
if (is_user()) {
    $uid_nav = (int)$_SESSION['user_id'];
    $st_nav = $cnx->prepare("SELECT COUNT(*) FROM reservations WHERE idutilisateur=? AND statut='en attente'");
    $st_nav->bind_param('i', $uid_nav);
    $st_nav->execute();
    $st_nav->bind_result($nav_pending);
    $st_nav->fetch();
    $st_nav->close();
}
$nav_items = array(
    array('user-menu.php', 'house-door', 'Accueil'),
    array('services-client.php', 'grid-1x2', 'Services'),
    array('disponibilites.php', 'calendar3-week', 'Disponibilités'),
    array('mesreservations.php', 'calendar-check', 'Mes réservations', $nav_pending),
    array('mon-profil.php', 'person-circle', 'Mon profil'),
);
require dirname(__FILE__).'/sidebar.php';
