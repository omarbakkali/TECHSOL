<?php
if (session_id() == '') {
    session_set_cookie_params(0, '/', '', false, true); /* cookie HttpOnly, supprimé à la fermeture du navigateur */
    session_start();
}
/* Déconnexion automatique après 30 minutes d'inactivité */
if (isset($_SESSION['role']) && isset($_SESSION['last_act']) && time() - $_SESSION['last_act'] > 1800) {
    unset($_SESSION['role'], $_SESSION['user_id'], $_SESSION['user_nom'], $_SESSION['user_prenom'], $_SESSION['user_email'], $_SESSION['admin_name']);
    $_SESSION['flash_text'] = 'Votre session a expiré. Veuillez vous reconnecter.';
    $_SESSION['flash_type'] = 'warning';
}
$_SESSION['last_act'] = time();
?>
