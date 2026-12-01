<?php
require_once __DIR__ . '/includes/bootstrap.php';

require_login();

$pageTitle = 'Mes commandes';
$active = 'historique';
$user = current_user();

$stmt = db()->prepare('SELECT * FROM commandes WHERE utilisateur_id = :uid ORDER BY date_commande DESC');
$stmt->execute([':uid' => (int)$user['id']]);
$commandes = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:2.5rem">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="hero-kicker"><?= icon('receipt', '', 15) ?> Mon compte</span>
                <h1 class="section-title">Mes commandes</h1>
                <p>Retrouvez toutes vos commandes et suivez leur préparation.</p>
            </div>
            <a class="btn btn-outline btn-sm" href="<?= e(BASE_URL) ?>profil.php"><?= icon('user', '', 16) ?> Mon profil</a>
        </div>

        <?php if (!$commandes): ?>
            <div class="card empty-state">
                <?= icon('receipt', '', 44) ?>
                <h2>Aucune commande pour le moment</h2>
                <p>Votre première commande apparaîtra ici dès validation.</p>
                <a class="btn btn-primary" href="<?= e(BASE_URL) ?>menu.php">Découvrir le menu</a>
            </div>
        <?php else: ?>
            <?php foreach ($commandes as $commande): ?>
                <?php $lignes = details_commande((int)$commande['id']); ?>
                <article class="order-card">
                    <div class="order-head">
                        <div>
                            <a class="order-num" href="<?= e(BASE_URL) ?>confirmation.php?numero=<?= rawurlencode($commande['numero']) ?>"><?= e($commande['numero']) ?></a>
                            <div class="small muted">Passée le <?= e(date_fr($commande['date_commande'])) ?> · <?= count($lignes) ?> plat<?= count($lignes) > 1 ? 's' : '' ?></div>
                        </div>
                        <div class="d-flex align-center gap-2">
                            <?= badge_statut($commande['statut']) ?>
                            <strong class="price"><?= e(prix($commande['total'])) ?></strong>
                        </div>
                    </div>
                    <div class="order-meta">
                        <?php foreach ($lignes as $ligne): ?>
                            <div class="order-line"><span><?= (int)$ligne['quantite'] ?> × <?= e($ligne['nom_repas']) ?></span><span><?= e(prix((float)$ligne['prix_unitaire'] * (int)$ligne['quantite'])) ?></span></div>
                        <?php endforeach; ?>
                    </div>
                    <div class="mt-2">
                        <?= statut_timeline($commande['statut']) ?>
                    </div>
                    <div class="mt-2"><a class="btn btn-light btn-sm" href="<?= e(BASE_URL) ?>confirmation.php?numero=<?= rawurlencode($commande['numero']) ?>">Voir le détail</a></div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
