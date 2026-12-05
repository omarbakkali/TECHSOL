<?php require_once dirname(__FILE__).'/../app/session.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title><?php echo isset($page_title) ? e($page_title).' · '.APP_NAME : APP_NAME.' · '.APP_TAGLINE; ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111b32">
    <link rel="icon" type="image/svg+xml" href="assets/techsol-icon.svg?v=2">
    <link rel="apple-touch-icon" href="assets/techsol-icon.svg?v=2">
    <meta name="robots" content="noindex">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/main.css">
</head>
<body class="<?php echo isset($body_class) ? e($body_class) : ''; ?>">
