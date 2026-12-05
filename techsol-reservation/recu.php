<?php
require_once 'app/session.php';
require_once 'app/config.php';
require_once 'app/functions.php';
need_user();
$uid = (int)$_SESSION['user_id'];
$rid = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$st = $cnx->prepare("SELECT r.idresrvation, r.dateresrvation, r.statut, u.nom, u.prenom, u.email, s.nom AS service_nom, s.description, s.prix FROM reservations r INNER JOIN utilisateurs u ON r.idutilisateur=u.idutilisateur INNER JOIN services s ON r.idservice=s.idservice WHERE r.idresrvation=? AND r.idutilisateur=?");
$st->bind_param('ii', $rid, $uid);
$st->execute();
$rec = stmt_fetch_one($st);
if (!$rec || $rec['statut'] != 'confirmée') {
    flash_message('Le reçu est disponible uniquement pour vos réservations confirmées.', 'warning');
    go('mesreservations.php');
}
$page_title = 'Reçu de réservation';
require_once 'partials/head.php';
require_once 'partials/menu_user.php';
page_header('Documents', 'Reçu de réservation', 'Récapitulatif de votre réservation confirmée.', '<button onclick="window.print()" class="btn btn-primary"><i class="bi bi-printer me-1"></i>Imprimer / Enregistrer en PDF</button><a href="mesreservations.php" class="btn btn-outline-secondary">Retour</a>');
?>
<div class="receipt-sheet card-pro">
    <div class="receipt-brand">
        <div class="receipt-logo"><img src="assets/techsol-icon.svg" alt="TECHSOL"></div>
        <div><h2>TECHSOL</h2><p>Portail de réservation</p></div>
        <div class="receipt-number"><small>Référence</small><strong>TS-<?php echo str_pad((int)$rec['idresrvation'], 6, '0', STR_PAD_LEFT); ?></strong></div>
    </div>
    <div class="receipt-status"><i class="bi bi-check-circle-fill"></i> Réservation confirmée</div>
    <div class="receipt-columns">
        <section><h5>Client</h5><p><strong><?php echo e($rec['prenom'].' '.$rec['nom']); ?></strong><br><?php echo e($rec['email']); ?></p></section>
        <section><h5>Réservation</h5><p><strong><?php echo e($rec['service_nom']); ?></strong><br>Date : <?php echo fmt_date($rec['dateresrvation']); ?><br>Statut : Confirmée</p></section>
    </div>
    <div class="receipt-total"><span>Montant du service</span><strong><?php echo fmt_price($rec['prix']); ?></strong></div>
    <div class="receipt-disclaimer"><i class="bi bi-info-circle me-1"></i>Document récapitulatif de réservation. Il ne constitue pas une preuve de paiement. Le règlement s'effectue selon les modalités convenues avec le prestataire.</div>
    <div class="receipt-footer">Merci d'avoir choisi TECHSOL · <?php echo date('d/m/Y'); ?></div>
</div>
<style>
.receipt-sheet{max-width:850px;margin:0 auto;padding:clamp(20px,4vw,44px);background:#fff}
.receipt-brand{display:flex;align-items:center;gap:14px;padding-bottom:24px;border-bottom:1px solid #e5eaf2}
.receipt-logo img{width:56px;height:56px}.receipt-brand h2{font-weight:800;letter-spacing:.04em;margin:0}.receipt-brand p{margin:3px 0 0;color:#64748b}
.receipt-number{margin-left:auto;text-align:right}.receipt-number small,.receipt-number strong{display:block}.receipt-number small{color:#64748b}.receipt-number strong{font-size:1.1rem}
.receipt-status{margin:22px 0;padding:12px 15px;border-radius:12px;background:#ecfdf5;color:#047857;font-weight:700}
.receipt-columns{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin:28px 0}.receipt-columns h5{font-size:.8rem;text-transform:uppercase;letter-spacing:.08em;color:#64748b}.receipt-columns p{line-height:1.8}
.receipt-total{display:flex;justify-content:space-between;align-items:center;padding:18px 0;border-top:1px solid #e5eaf2;border-bottom:1px solid #e5eaf2;font-size:1.1rem}.receipt-total strong{font-size:1.4rem}
.receipt-disclaimer{margin-top:22px;padding:14px;background:#f8fafc;border-radius:10px;color:#64748b;font-size:.85rem}
.receipt-footer{text-align:center;margin-top:34px;color:#94a3b8;font-size:.85rem}
@media(max-width:575px){.receipt-columns{grid-template-columns:1fr}.receipt-number strong{font-size:.9rem}}
@media print{body{background:#fff!important}.sidebar,.topbar,.page-head,.app-footer,.sidebar-backdrop,.no-print{display:none!important}.content,.page,.receipt-sheet{margin:0!important;padding:0!important;max-width:none!important;width:100%!important;box-shadow:none!important;border:0!important}.receipt-sheet{padding:10mm!important}.receipt-brand,.receipt-status,.receipt-columns,.receipt-total,.receipt-disclaimer{break-inside:avoid}}
</style>
<?php require_once 'partials/foot.php'; ?>
