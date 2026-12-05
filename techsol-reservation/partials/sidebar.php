<?php
/* Gabarit commun : attend $nav_items (fichier, icône, libellé), $nav_home et $role_label */
$GLOBALS['has_sidebar'] = true;
$who = is_admin() ? 'Administrateur' : trim($_SESSION['user_prenom'].' '.$_SESSION['user_nom']);
$initial = strtoupper(substr($who, 0, 1));
?>
<div class="app">
<div class="sidebar-backdrop" onclick="document.body.classList.remove('sidebar-open')"></div>
<aside class="sidebar">
    <a class="brand" href="<?php echo e($nav_home); ?>"><span class="brand-mark"><img src="assets/techsol-icon.svg" alt="" width="38" height="38"></span><span class="brand-text"><b><?php echo APP_NAME; ?></b><small><?php echo e($role_label); ?></small></span></a>
    <nav class="side-nav">
        <?php foreach ($nav_items as $it) { ?>
            <a class="side-link <?php echo nav_active($it[0]); ?>" href="<?php echo e($it[0]); ?>"><i class="bi bi-<?php echo e($it[1]); ?>"></i><span><?php echo e($it[2]); ?></span><?php if (isset($it[3]) && (int)$it[3] > 0) { ?><span class="nav-count"><?php echo (int)$it[3]; ?></span><?php } ?></a>
        <?php } ?>
    </nav>
    <div class="side-foot">
        <div class="who"><span class="avatar"><?php echo e($initial); ?></span><span class="who-text"><b><?php echo e($who); ?></b><small><?php echo e($role_label); ?></small></span></div>
        <a class="side-link logout" href="deconnexion.php"><i class="bi bi-box-arrow-right"></i><span>Déconnexion</span></a>
    </div>
</aside>
<div class="content">
    <header class="topbar no-print">
        <button class="burger" type="button" aria-label="Menu" onclick="document.body.classList.toggle('sidebar-open')"><i class="bi bi-list"></i></button>
        <span class="topbar-title"><?php echo isset($page_title) ? e($page_title) : ''; ?></span>
        <span class="topbar-date"><i class="bi bi-calendar3"></i> <?php echo date('d/m/Y'); ?></span>
    </header>
    <main class="page">
