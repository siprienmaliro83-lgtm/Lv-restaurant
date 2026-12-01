<?php
/** Pied de page commun des pages publiques. */
$footerCategories = categories();
$footerUser = current_user();
?>
<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <a class="brand" href="<?= e(BASE_URL) ?>index.php">
                    <span class="brand-mark">LV</span>
                    <span class="brand-text"><strong>LV-RESTAURANT</strong><small>Le goût de chez nous</small></span>
                </a>
                <p>Situé au cœur de Butembo, LV-RESTAURANT vous propose une cuisine généreuse, préparée chaque jour avec des produits frais et servie avec le sourire.</p>
                <div class="d-flex gap-1 mt-2">
                    <a href="<?= e(BASE_URL) ?>panier.php" class="btn-icon" title="Panier"><?= icon('cart', '', 17) ?></a>
                    <?php if ($footerUser && $footerUser['role'] === 'client'): ?>
                        <a href="<?= e(BASE_URL) ?>historique.php" class="btn-icon" title="Mes commandes"><?= icon('receipt', '', 17) ?></a>
                    <?php endif; ?>
                    <a href="<?= e(BASE_URL) ?>contact.php" class="btn-icon" title="Contact"><?= icon('phone', '', 17) ?></a>
                </div>
            </div>

            <div>
                <h3>Navigation</h3>
                <ul class="footer-links">
                    <li><a href="<?= e(BASE_URL) ?>index.php">Accueil</a></li>
                    <li><a href="<?= e(BASE_URL) ?>menu.php">Notre menu</a></li>
                    <li><a href="<?= e(BASE_URL) ?>index.php#apropos">À propos</a></li>
                    <li><a href="<?= e(BASE_URL) ?>contact.php">Contact</a></li>
                    <?php if ($footerUser && $footerUser['role'] === 'client'): ?>
                        <li><a href="<?= e(BASE_URL) ?>historique.php">Mes commandes</a></li>
                    <?php endif; ?>
                    <?php if (!$footerUser || $footerUser['role'] === 'admin'): ?>
                        <li><a href="<?= e(BASE_URL) ?>admin/connexion.php">Espace administrateur</a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <div>
                <h3>Nos catégories</h3>
                <ul class="footer-links">
                    <?php foreach ($footerCategories as $cat): ?>
                        <li><a href="<?= e(BASE_URL) ?>menu.php?categorie=<?= (int)$cat['id'] ?>"><?= e($cat['nom']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div>
                <h3>Restez en contact</h3>
                <p><?= icon('location', '', 16) ?> Butembo, RDC</p>
                <p><?= icon('phone', '', 16) ?> +243 97 000 00 01</p>
                <p><?= icon('mail', '', 16) ?> contact@lvrestaurant.cd</p>
                <p class="small">Paiement à la livraison ou au retrait. Aucun paiement en ligne requis.</p>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© <?= date('Y') ?> LV-RESTAURANT. Tous droits réservés.</span>
            <span>Conçu avec soin à Butembo · Prix affichés en Francs Congolais (FC)</span>
        </div>
    </div>
</footer>

<div id="toast"></div>
<script>window.LV_BASE_URL = <?= json_encode(BASE_URL, JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="<?= e(BASE_URL) ?>assets/js/main.js"></script>
</body>
</html>
