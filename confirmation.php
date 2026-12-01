<?php
require_once __DIR__ . '/includes/bootstrap.php';

require_login();

$pageTitle = 'Commande confirmée';
$active = 'confirmation';
$numero = get('numero');
$user = current_user();
$commande = $numero !== '' ? commande_par_numero($numero, (int)$user['id']) : null;

if (!$commande) {
    flash_add('error', 'Commande introuvable.');
    redirect('historique.php');
}

$details = details_commande((int)$commande['id']);

require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:2.5rem">
    <div class="container" style="max-width:900px">
        <div class="card text-center mb-2">
            <div class="feature-icon" style="margin-bottom:1rem"><?= icon('check', '', 30) ?></div>
            <h1>Merci pour votre commande !</h1>
            <p>Votre commande <strong><?= e($commande['numero']) ?></strong> a bien été enregistrée le <?= e(date_fr($commande['date_commande'])) ?>.</p>
            <p class="muted mb-0">Vous pouvez suivre son avancement depuis « Mes commandes ».</p>
        </div>

        <div class="order-card">
            <div class="order-head">
                <div>
                    <span class="order-num">Commande <?= e($commande['numero']) ?></span>
                    <div class="small muted"><?= e(date_fr($commande['date_commande'])) ?></div>
                </div>
                <?= badge_statut($commande['statut']) ?>
            </div>

            <div class="order-meta mb-2">
                <div><strong>Client :</strong> <?= e($commande['nom_client']) ?></div>
                <div><strong>Téléphone :</strong> <?= e($commande['telephone']) ?></div>
                <div><strong>Réception :</strong> <?= $commande['mode_livraison'] === 'retrait' ? 'Retrait au restaurant' : 'Livraison' ?></div>
                <?php if ($commande['adresse'] !== ''): ?><div><strong>Adresse :</strong> <?= e($commande['adresse']) ?></div><?php endif; ?>
                <?php if ($commande['remarque']): ?><div><strong>Remarque :</strong> <?= e($commande['remarque']) ?></div><?php endif; ?>
            </div>

            <h3>Vos plats</h3>
            <?php foreach ($details as $detail): ?>
                <div class="order-line">
                    <span><?= (int)$detail['quantite'] ?> × <?= e($detail['nom_repas']) ?> <span class="muted">(<?= e(prix($detail['prix_unitaire'])) ?> l’unité)</span></span>
                    <strong><?= e(prix((float)$detail['prix_unitaire'] * (int)$detail['quantite'])) ?></strong>
                </div>
            <?php endforeach; ?>
            <div class="summary-row total"><span>Total payé à la réception</span><span><?= e(prix($commande['total'])) ?></span></div>

            <?= statut_timeline($commande['statut']) ?>
        </div>

        <div class="d-flex gap-1 mt-2" style="flex-wrap:wrap">
            <a class="btn btn-primary" href="<?= e(BASE_URL) ?>historique.php"><?= icon('receipt', '', 17) ?> Mes commandes</a>
            <a class="btn btn-outline" href="<?= e(BASE_URL) ?>menu.php"><?= icon('menu', '', 17) ?> Nouvelle commande</a>
            <a class="btn btn-light" href="<?= e(BASE_URL) ?>index.php">Retour à l’accueil</a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
