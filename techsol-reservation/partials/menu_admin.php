<?php
$nav_home = 'dashboard.php';
$role_label = 'Administration';
$nav_items = array(
    array('dashboard.php', 'speedometer2', 'Tableau de bord'),
    array('reservation.php', 'calendar-check', 'Réservations'),
    array('calendrier.php', 'calendar3', 'Calendrier'),
    array('service.php', 'grid-1x2', 'Services'),
    array('utilisateur.php', 'people', 'Utilisateurs'),
    array('impression.php', 'printer', 'Impression'),
    array('admin-profil.php', 'person-gear', 'Mon compte'),
);
require dirname(__FILE__).'/sidebar.php';
