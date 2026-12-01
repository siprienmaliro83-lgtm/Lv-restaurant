<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Détail du repas';
$active = 'menu';
$id = max(0, (int)get('id'));
$meal = $id > 0 ? repas($id) : null;

if (!$meal) {
    flash_add('error', 'Ce repas est introuvable.');
    redirect('menu.php');
}

$suggestions = [];
$stmt = db()->prepare('SELECT r.*, c.nom AS categorie_nom FROM repas r
                       LEFT JOIN categories c ON c.id = r.categorie_id
                       WHERE r.categorie_id = :cat AND r.id <> :id AND r.disponible = 1
                       ORDER BY r.id ASC LIMIT 3');
$stmt->execute([':cat' => $meal['categorie_id'], ':id' => $id]);
$suggestions = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:2.5rem">
    <div class="container">
        <nav class="small muted mb-2" aria-label="Fil d’Ariane">
            <a href="<?= e(BASE_URL) ?>index.php">Accueil</a> /
            <a href="<?= e(BASE_URL) ?>menu.php">Menu</a> /
            <a href="<?= e(BASE_URL) ?>menu.php?categorie=<?= (int)$meal['categorie_id'] ?>"><?= e($meal['categorie_nom']) ?></a> /
            <?= e($meal['nom']) ?>
        </nav>

        <div class="detail-grid">
            <div class="detail-image">
                <img src="<?= e(image_url($meal['image'])) ?>" alt="<?= e($meal['nom']) ?>" width="400" height="300" style="width:100%;height:auto">
            </div>
            <div class="detail-info">
                <span class="meal-cat"><?= icon('chef', '', 14) ?> <?= e($meal['categorie_nom']) ?></span>
                <h1><?= e($meal['nom']) ?></h1>
                <div class="detail-meta">
                    <?php if ((int)$meal['populaire']): ?><span class="badge badge-populaire"><?= icon('star', '', 13) ?> Populaire</span><?php endif; ?>
                    <span class="badge <?= (int)$meal['disponible'] ? 'badge-livree' : 'badge-annulee' ?>"><?= (int)$meal['disponible'] ? 'Disponible' : 'Indisponible' ?></span>
                    <span><?= icon('clock', '', 14) ?> Préparé à la commande</span>
                </div>
                <p class="mt-2" style="color:#5c4a4a"><?= nl2br(e($meal['description'])) ?></p>
                <div class="detail-price"><?= e(prix($meal['prix'])) ?></div>
                <p class="small muted">Paiement à la livraison ou au retrait. Aucun paiement en ligne.</p>

                <?php if ((int)$meal['disponible']): ?>
                    <form class="form-panier mt-2" action="<?= e(BASE_URL) ?>panier.php" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="ajouter">
                        <input type="hidden" name="repas_id" value="<?= (int)$meal['id'] ?>">
                        <div class="detail-actions">
                            <div class="qty-control" data-qty-group>
                                <button type="button" data-qty-action="minus" aria-label="Diminuer">−</button>
                                <input type="number" name="quantite" value="1" min="1" max="20" aria-label="Quantité">
                                <button type="button" data-qty-action="plus" aria-label="Augmenter">+</button>
                            </div>
                            <button class="btn btn-primary" type="submit"><?= icon('cart', '', 18) ?> Ajouter au panier</button>
                            <a class="btn btn-outline" href="<?= e(BASE_URL) ?>panier.php">Voir mon panier</a>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert alert-error mt-2"><div><?= icon('close', '', 16) ?><span>Ce plat est momentanément indisponible. Consultez les autres spécialités du menu.</span></div></div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($suggestions): ?>
            <div class="mt-3">
                <h2 class="section-title">Vous aimerez aussi</h2>
                <div class="grid grid-3 mt-2">
                    <?php foreach ($suggestions as $other): ?>
                        <?php include __DIR__ . '/includes/meal_card.php'; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
