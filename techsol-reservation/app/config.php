<?php
/* Configuration TECHSOL - adapter ici (ou via variables d'environnement) */
define('APP_NAME', 'TECHSOL');
define('APP_TAGLINE', 'Portail de réservation');

/* Compte administrateur : identifiant + mot de passe haché (bcrypt).
   Mot de passe initial : "admin" -> À CHANGER avant mise en production.
   Générer un nouveau hash : echo password_hash('nouveau_mot_de_passe', PASSWORD_DEFAULT); */
define('ADMIN_LOGIN', 'admin');
$__ah = dirname(__FILE__).'/admin_hash.php'; /* créé quand l'admin change son mot de passe depuis l'application */
if (file_exists($__ah)) { define('ADMIN_PASSWORD_HASH', include $__ah); }
else { define('ADMIN_PASSWORD_HASH', (defined('CRYPT_BLOWFISH') && CRYPT_BLOWFISH)
    ? '$2a$12$lhz6z5gK11utBBGkYEazVOyL.gF7kKXqoDBxM6FTGB6z/JwmAtpgK'
    : 'sha1$techsolsalt$0118049daa914a91c8ab5f926b206c6718ca4c4b'); }

$DB_HOST = getenv('DB_HOST') ? getenv('DB_HOST') : 'localhost';
$DB_USER = getenv('DB_USER') ? getenv('DB_USER') : 'root';
$DB_PASS = getenv('DB_PASS') ? getenv('DB_PASS') : '';
$DB_NAME = getenv('DB_NAME') ? getenv('DB_NAME') : 'bddreserv';

mysqli_report(MYSQLI_REPORT_OFF);
$cnx = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($cnx->connect_error) {
    error_log('TECHSOL DB: '.$cnx->connect_error);
    header('HTTP/1.1 500 Internal Server Error');
    die('<!DOCTYPE html><meta charset="utf-8"><body style="font-family:system-ui,Arial;max-width:520px;margin:12vh auto;padding:0 20px;color:#0f172a"><h2>Service momentanément indisponible</h2><p style="color:#475569">La connexion à la base de données a échoué. Vérifiez que WAMP/MySQL est démarré et que la base <b>bddreserv</b> existe, puis rechargez la page.</p></body>');
}
$cnx->set_charset('utf8');
?>
