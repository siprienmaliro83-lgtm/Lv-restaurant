<?php
/** Carte réutilisable d'un repas. Variables attendues : $meal. */
$searchText = mb_strtolower(($meal['nom'] ?? '') . ' ' . ($meal['description'] ?? '') . ' ' . ($meal['categorie_nom'] ?? ''));
?>
<article class="meal-card reveal" data-categorie="<?= (int)($meal['categorie_id'] ?? 0) ?>" data-search="<?= e($searchText) ?>">
    <div class="meal-img">
        <img src="<?= e(image_url($meal['image'])) ?>" alt="<?= e($meal['nom']) ?>" loading="lazy">
        <?php if ((int)$meal['populaire']): ?><span class="meal-tag"><?= icon('star', '', 13) ?> Populaire</span><?php endif; ?>
        <?php if (!(int)$meal['disponible']): ?><span class="meal-tag meal-tag-off">Indisponible</span><?php endif; ?>
    </div>
    <div class="meal-body">
        <span class="meal-cat"><?= icon('chef', '', 13) ?> <?= e($meal['categorie_nom'] ?? 'Repas') ?></span>
        <h3 class="meal-title"><?= e($meal['nom']) ?></h3>
        <p class="meal-desc"><?= e($meal['description']) ?></p>
        <div class="meal-foot">
            <span class="price"><?= e(prix($meal['prix'])) ?></span>
            <?php if ((int)$meal['disponible']): ?>
                <form class="form-panier" action="<?= e(BASE_URL) ?>panier.php" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="ajouter">
                    <input type="hidden" name="repas_id" value="<?= (int)$meal['id'] ?>">
                    <input type="hidden" name="quantite" value="1">
                    <button class="btn btn-primary btn-sm" type="submit"><?= icon('cart', '', 15) ?> Ajouter</button>
                </form>
            <?php else: ?>
                <button class="btn btn-outline btn-sm" type="button" disabled><?= icon('close', '', 15) ?> Épuisé</button>
            <?php endif; ?>
        </div>
    </div>
</article>
