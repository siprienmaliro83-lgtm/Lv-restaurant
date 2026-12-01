<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$pageTitle = 'Détail de la commande';
$active = 'commandes';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $id = (int)post('commande_id');
    $statut = post('statut');
    if (in_array($statut, STATUTS_COMMANDE, true)) {
        $stmt = db()->prepare('UPDATE commandes SET statut = :statut WHERE id = :id');
        $stmt->execute([':statut'=>$statut, ':id'=>$id]);
        flash_add('success', 'Statut mis à jour.');
    } else {
        flash_add('error', 'Statut invalide.');
    }
    redirect('admin/commande-detail.php?id=' . $id);
}

$id = max(0, (int)get('id'));
$stmt = db()->prepare('SELECT c.*, u.email AS client_email FROM commandes c LEFT JOIN utilisateurs u ON u.id = c.utilisateur_id WHERE c.id = :id LIMIT 1');
$stmt->execute([':id'=>$id]);
$commande = $stmt->fetch();

if (!$commande) {
    flash_add('error', 'Commande introuvable.');
    redirect('admin/commandes.php');
}

$details = details_commande((int)$commande['id']);

require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-panel-head">
    <h2>Commande <?= e($commande['numero']) ?></h2>
    <a class="btn btn-outline btn-sm" href="<?= e(BASE_URL) ?>admin/commandes.php">← Retour aux commandes</a>
</div>

<div class="grid grid-2">
    <section class="admin-panel">
        <h3>Informations client</h3>
        <div class="order-meta">
            <div><strong>Nom :</strong> <?= e($commande['nom_client']) ?></div>
            <div><strong>Téléphone :</strong> <?= e($commande['telephone']) ?></div>
            <?php if ($commande['client_email']): ?><div><strong>Email :</strong> <?= e($commande['client_email']) ?></div><?php endif; ?>
            <div><strong>Date :</strong> <?= e(date_fr($commande['date_commande'])) ?></div>
            <div><strong>Réception :</strong> <?= $commande['mode_livraison'] === 'retrait' ? 'Retrait au restaurant' : 'Livraison' ?></div>
            <?php if ($commande['adresse'] !== ''): ?><div><strong>Adresse :</strong> <?= e($commande['adresse']) ?></div><?php endif; ?>
            <?php if ($commande['remarque']): ?><div><strong>Remarque :</strong> <?= e($commande['remarque']) ?></div><?php endif; ?>
        </div>

        <hr style="border:0;border-top:1px solid var(--line);margin:1.2rem 0">
        <h3>Statut de la commande</h3>
        <?= statut_timeline($commande['statut']) ?>
        <form method="post" action="<?= e(BASE_URL) ?>admin/commande-detail.php" class="form-row mt-2" style="align-items:end;max-width:520px">
            <?= csrf_field() ?>
            <input type="hidden" name="commande_id" value="<?= (int)$commande['id'] ?>">
            <div class="form-group mb-0">
                <label class="field-label" for="statut">Changer le statut</label>
                <select id="statut" name="statut">
                    <?php foreach (STATUTS_COMMANDE as $statut): ?>
                        <option value="<?= e($statut) ?>" <?= $commande['statut'] === $statut ? 'selected' : '' ?>><?= e($statut) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Enregistrer</button>
        </form>
    </section>

    <section class="admin-panel">
        <div class="admin-panel-head"><h3>Plats commandés</h3><?= badge_statut($commande['statut']) ?></div>
        <?php foreach ($details as $detail): ?>
            <div class="order-line">
                <span><?= (int)$detail['quantite'] ?> × <?= e($detail['nom_repas']) ?> <span class="muted">(<?= e(prix($detail['prix_unitaire'])) ?>)</span></span>
                <strong><?= e(prix((float)$detail['prix_unitaire'] * (int)$detail['quantite'])) ?></strong>
            </div>
        <?php endforeach; ?>
        <div class="summary-row total"><span>Total</span><span><?= e(prix($commande['total'])) ?></span></div>
        <p class="small muted mt-2 mb-0">Les prix affichés sont ceux figés au moment de la commande.</p>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
