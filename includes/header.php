<?php
/** En-tête commun des pages publiques. */

$active = $active ?? '';
$pageTitle = $pageTitle ?? 'Accueil';
$nbArticles = panier_nb_articles();
$user = current_user();
$compteActif = in_array($active, ['historique', 'confirmation', 'commande', 'panier', 'profil'], true);
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="LV-RESTAURANT à Butembo : consultez le menu et commandez vos plats préférés en ligne.">
    <meta name="theme-color" content="#7b1626">
    <title><?= e($pageTitle) ?> | LV-RESTAURANT</title>
    <link rel="icon" href="<?= e(BASE_URL) ?>assets/images/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/style.css">
</head>
<body<?= isset($bodyAttrs) ? ' ' . $bodyAttrs : '' ?>>
<div class="topbar">
    <div class="container">
        <span><?= icon('location', '', 14) ?> Butembo, République Démocratique du Congo</span>
        <span><?= icon('clock', '', 14) ?> Ouvert tous les jours de 08h00 à 22h00</span>
        <span><?= icon('phone', '', 14) ?> +243 97 000 00 01</span>
    </div>
</div>

<header class="site-header">
    <div class="container navbar">
        <a class="brand" href="<?= e(BASE_URL) ?>index.php" aria-label="Accueil LV-RESTAURANT">
            <span class="brand-mark">LV</span>
            <span class="brand-text"><strong>LV-RESTAURANT</strong><small>Le goût de chez nous</small></span>
        </a>

        <button class="nav-toggle" type="button" aria-label="Ouvrir le menu"><?= icon('menu', '', 24) ?></button>

        <nav>
            <ul class="nav-links">
                <li><a href="<?= e(BASE_URL) ?>index.php" class="<?= $active === 'accueil' ? 'active' : '' ?>"><?= icon('home', '', 16) ?> Accueil</a></li>
                <li><a href="<?= e(BASE_URL) ?>menu.php" class="<?= $active === 'menu' ? 'active' : '' ?>"><?= icon('menu', '', 16) ?> Menu</a></li>
                <li><a href="<?= e(BASE_URL) ?>index.php#apropos">À propos</a></li>
                <li><a href="<?= e(BASE_URL) ?>contact.php" class="<?= $active === 'contact' ? 'active' : '' ?>"><?= icon('phone', '', 16) ?> Contact</a></li>
                <?php if ($user && $user['role'] === 'client'): ?>
                    <li><a href="<?= e(BASE_URL) ?>historique.php" class="<?= $compteActif ? 'active' : '' ?>"><?= icon('receipt', '', 16) ?> Mes commandes</a></li>
                <?php endif; ?>
            </ul>
        </nav>

        <div class="nav-actions">
            <a class="cart-link" href="<?= e(BASE_URL) ?>panier.php" aria-label="Voir le panier" title="Panier">
                <?= icon('cart', '', 20) ?>
                <span class="cart-count" id="cart-count"><?= (int)$nbArticles ?></span>
            </a>
            <?php if ($user): ?>
                <?php if ($user['role'] === 'admin'): ?>
                    <a class="btn btn-primary btn-sm" href="<?= e(BASE_URL) ?>admin/dashboard.php"><?= icon('dashboard', '', 16) ?> Admin</a>
                <?php else: ?>
                    <a class="btn btn-outline btn-sm" href="<?= e(BASE_URL) ?>profil.php"><?= icon('user', '', 16) ?> <span class="user-name"><?= e($user['nom']) ?></span></a>
                <?php endif; ?>
                <a class="btn btn-light btn-sm" href="<?= e(BASE_URL) ?>deconnexion.php" title="Se déconnecter"><?= icon('logout', '', 16) ?></a>
            <?php else: ?>
                <a class="btn btn-outline btn-sm" href="<?= e(BASE_URL) ?>connexion.php"><?= icon('user', '', 16) ?> Connexion</a>
                <a class="btn btn-primary btn-sm" href="<?= e(BASE_URL) ?>inscription.php">Inscription</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<?php
$flashHtml = flash_render('success') . flash_render('error');
if ($flashHtml !== ''): ?>
    <div class="container mt-2"><?= $flashHtml ?></div>
<?php endif; ?>
