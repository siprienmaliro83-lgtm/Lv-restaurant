<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Accueil';
$active = 'accueil';

$populaires = repas_populaires(4);
$categoriesAccueil = categories();
$totalRepas = (int)db()->query('SELECT COUNT(*) FROM repas WHERE disponible = 1')->fetchColumn();

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="hero-kicker"><?= icon('chef', '', 15) ?> Cuisine locale à Butembo</span>
            <h1>Le goût de chez nous, <span>livré chez vous.</span></h1>
            <p>Découvrez nos plats préparés chaque jour avec des produits frais. Consultez le menu, composez votre panier et recevez votre commande en quelques minutes.</p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="<?= e(BASE_URL) ?>menu.php"><?= icon('menu', '', 18) ?> Voir le menu</a>
                <a class="btn btn-outline" href="<?= e(BASE_URL) ?>contact.php"><?= icon('phone', '', 18) ?> Nous contacter</a>
            </div>
            <div class="hero-trust">
                <span><?= icon('check', '', 16) ?> Produits frais</span>
                <span><?= icon('truck', '', 16) ?> Livraison & retrait</span>
                <span><?= icon('shield', '', 16) ?> Commande sécurisée</span>
            </div>
        </div>
        <div class="hero-visual">
            <img src="<?= e(BASE_URL) ?>assets/images/hero-restaurant.svg" alt="Spécialités LV-RESTAURANT" width="640" height="480">
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 class="section-title">Nos incontournables</h2>
                <p>Les plats préférés de nos clients, préparés avec soin et servis généreusement.</p>
            </div>
            <a class="btn btn-outline btn-sm" href="<?= e(BASE_URL) ?>menu.php">Tout le menu <?= icon('arrow', '', 15) ?></a>
        </div>
        <div class="grid grid-4">
            <?php foreach ($populaires as $meal): ?>
                <?php include __DIR__ . '/includes/meal_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-alt">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 class="section-title">Comment ça marche ?</h2>
                <p>Commander chez LV-RESTAURANT est simple et rapide.</p>
            </div>
        </div>
        <div class="grid grid-3">
            <div class="card feature">
                <span class="feature-icon"><?= icon('menu', '', 26) ?></span>
                <h3>1. Choisissez vos plats</h3>
                <p>Parcourez le menu, filtrez par catégorie et ajoutez vos repas préférés au panier.</p>
            </div>
            <div class="card feature">
                <span class="feature-icon"><?= icon('cart', '', 26) ?></span>
                <h3>2. Confirmez la commande</h3>
                <p>Indiquez vos coordonnées, choisissez la livraison ou le retrait, puis validez.</p>
            </div>
            <div class="card feature">
                <span class="feature-icon"><?= icon('truck', '', 26) ?></span>
                <h3>3. Régalez-vous</h3>
                <p>Suivez l’avancement de votre commande et profitez d’un repas chaud et savoureux.</p>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 class="section-title">Nos catégories</h2>
                <p><?= (int)$totalRepas ?> repas disponibles pour satisfaire toutes vos envies.</p>
            </div>
        </div>
        <div class="grid grid-4">
            <?php foreach ($categoriesAccueil as $cat): ?>
                <a class="card feature" href="<?= e(BASE_URL) ?>menu.php?categorie=<?= (int)$cat['id'] ?>">
                    <span class="feature-icon"><?= icon('folder', '', 24) ?></span>
                    <h3><?= e($cat['nom']) ?></h3>
                    <p><?= (int)$cat['nb_repas'] ?> repas</p>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-alt" id="apropos">
    <div class="container">
        <div class="grid grid-2" style="align-items:center">
            <div>
                <span class="hero-kicker"><?= icon('star', '', 15) ?> À propos</span>
                <h2 class="section-title">Une cuisine simple, généreuse et authentique</h2>
                <p>LV-RESTAURANT est né à Butembo de l’envie de proposer une cuisine congolaise savoureuse, accessible et servie avec le sourire. Nos recettes sont préparées chaque matin à partir de produits sélectionnés auprès des producteurs locaux.</p>
                <p>Que vous soyez pressé ou que vous souhaitiez profiter d’un bon repas en famille, notre équipe est là pour vous servir — sur place, à emporter ou en livraison.</p>
                <a class="btn btn-primary mt-1" href="<?= e(BASE_URL) ?>menu.php">Découvrir notre menu <?= icon('arrow', '', 15) ?></a>
            </div>
            <div class="card">
                <div class="grid grid-2" style="gap:1rem">
                    <div class="stat-mini"><strong><?= (int)$totalRepas ?></strong><span>repas au menu</span></div>
                    <div class="stat-mini"><strong><?= count($categoriesAccueil) ?></strong><span>catégories</span></div>
                    <div class="stat-mini"><strong>7j/7</strong><span>ouvert tous les jours</span></div>
                    <div class="stat-mini"><strong>08h-22h</strong><span>horaires d’ouverture</span></div>
                </div>
                <hr style="border:0;border-top:1px solid var(--line);margin:1.2rem 0">
                <p class="mb-0"><strong>Adresse :</strong> Butembo, République Démocratique du Congo</p>
                <p class="mb-0"><strong>Téléphone :</strong> +243 97 000 00 01</p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
