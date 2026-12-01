<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Notre menu';
$active = 'menu';

$recherche = get('q');
$categorieId = max(0, (int)get('categorie'));
$categoriesMenu = categories();
$repasListe = rechercher_repas($recherche, $categorieId);

require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:2.5rem">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="hero-kicker"><?= icon('chef', '', 15) ?> Carte du jour</span>
                <h1 class="section-title">Notre menu</h1>
                <p>Choisissez parmi nos spécialités. Les prix sont affichés en Francs Congolais (FC).</p>
            </div>
            <div class="text-center">
                <strong style="font-size:1.5rem;color:var(--burgundy)" id="menu-count"><?= count($repasListe) ?></strong>
                <span class="small muted">repas affichés</span>
            </div>
        </div>

        <div class="card mb-2">
            <form class="filters" method="get" action="<?= e(BASE_URL) ?>menu.php">
                <div class="search-box">
                    <?= icon('search', '', 18) ?>
                    <input type="search" id="recherche-live" name="q" value="<?= e($recherche) ?>" placeholder="Rechercher un plat, une catégorie…" autocomplete="off">
                </div>
                <button class="btn btn-primary" type="submit"><?= icon('filter', '', 16) ?> Rechercher</button>
            </form>
        </div>

        <div class="chips mb-3">
            <a class="chip <?= $categorieId === 0 ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>menu.php<?= $recherche !== '' ? '?q=' . rawurlencode($recherche) : '' ?>" data-categorie="0">Tous les repas</a>
            <?php foreach ($categoriesMenu as $cat): ?>
                <a class="chip <?= $categorieId === (int)$cat['id'] ? 'active' : '' ?>"
                   href="<?= e(BASE_URL) ?>menu.php?categorie=<?= (int)$cat['id'] ?><?= $recherche !== '' ? '&amp;q=' . rawurlencode($recherche) : '' ?>"
                   data-categorie="<?= (int)$cat['id'] ?>"><?= e($cat['nom']) ?> <span class="muted">(<?= (int)$cat['nb_repas'] ?>)</span></a>
            <?php endforeach; ?>
        </div>

        <?php if (!$repasListe): ?>
            <div class="card empty-state" id="menu-empty">
                <?= icon('search', '', 40) ?>
                <h3>Aucun repas trouvé</h3>
                <p>Essayez un autre mot-clé ou sélectionnez une autre catégorie.</p>
                <a class="btn btn-outline" href="<?= e(BASE_URL) ?>menu.php">Afficher tout le menu</a>
            </div>
        <?php else: ?>
            <div class="grid grid-4">
                <?php foreach ($repasListe as $meal): ?>
                    <?php include __DIR__ . '/includes/meal_card.php'; ?>
                <?php endforeach; ?>
            </div>
            <div class="card empty-state" id="menu-empty" style="display:none">
                <?= icon('search', '', 40) ?>
                <h3>Aucun repas ne correspond à votre recherche.</h3>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
