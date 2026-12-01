<?php
/** En-tête de l'espace administrateur (sidebar + barre supérieure). */
$pageTitle = $pageTitle ?? 'Administration';
$active = $active ?? '';
$admin = current_user();
$nbMessagesNonLus = (int)db()->query('SELECT COUNT(*) FROM messages_contact WHERE lu = 0')->fetchColumn();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | Administration LV-RESTAURANT</title>
    <link rel="icon" href="<?= e(BASE_URL) ?>assets/images/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/style.css">
</head>
<body class="admin-body">
<div class="admin-wrapper">
    <aside class="admin-sidebar">
        <a class="brand" href="<?= e(BASE_URL) ?>admin/dashboard.php">
            <span class="brand-mark">LV</span>
            <span class="brand-text"><strong>LV-RESTAURANT</strong><small>Administration</small></span>
        </a>
        <nav class="admin-nav">
            <span class="nav-label">Gestion</span>
            <a href="<?= e(BASE_URL) ?>admin/dashboard.php" class="<?= $active === 'dashboard' ? 'active' : '' ?>"><?= icon('dashboard', '', 19) ?> <span>Tableau de bord</span></a>
            <a href="<?= e(BASE_URL) ?>admin/repas.php" class="<?= $active === 'repas' ? 'active' : '' ?>"><?= icon('chef', '', 19) ?> <span>Repas</span></a>
            <a href="<?= e(BASE_URL) ?>admin/categories.php" class="<?= $active === 'categories' ? 'active' : '' ?>"><?= icon('folder', '', 19) ?> <span>Catégories</span></a>
            <a href="<?= e(BASE_URL) ?>admin/commandes.php" class="<?= $active === 'commandes' ? 'active' : '' ?>"><?= icon('receipt', '', 19) ?> <span>Commandes</span></a>
            <a href="<?= e(BASE_URL) ?>admin/utilisateurs.php" class="<?= $active === 'utilisateurs' ? 'active' : '' ?>"><?= icon('users', '', 19) ?> <span>Clients</span></a>
            <a href="<?= e(BASE_URL) ?>admin/messages.php" class="<?= $active === 'messages' ? 'active' : '' ?>"><?= icon('mail', '', 19) ?> <span>Messages</span><?php if ($nbMessagesNonLus > 0): ?><span class="nav-badge"><?= $nbMessagesNonLus ?></span><?php endif; ?></a>
            <span class="nav-label">Navigation</span>
            <a href="<?= e(BASE_URL) ?>menu.php"><?= icon('eye', '', 19) ?> <span>Voir le site</span></a>
            <a href="<?= e(BASE_URL) ?>deconnexion.php"><?= icon('logout', '', 19) ?> <span>Déconnexion</span></a>
        </nav>
    </aside>

    <main class="admin-main">
        <div class="admin-topbar">
            <strong><?= e($pageTitle) ?></strong>
            <div class="d-flex align-center gap-2">
                <span class="muted small"><?= e($admin['nom'] ?? '') ?></span>
                <span class="admin-avatar"><?= e(mb_substr($admin['nom'] ?? 'A', 0, 1)) ?></span>
            </div>
        </div>
        <div class="admin-content">
            <?php
            $flashHtml = flash_render('success') . flash_render('error');
            if ($flashHtml !== ''): ?>
                <div class="mb-2"><?= $flashHtml ?></div>
            <?php endif; ?>
