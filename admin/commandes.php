<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$pageTitle = 'Gestion des commandes';
$active = 'commandes';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    if (post('action') === 'statut') {
        $id = (int)post('commande_id');
        $statut = post('statut');
        if (!in_array($statut, STATUTS_COMMANDE, true)) {
            flash_add('error', 'Statut invalide.');
        } else {
            $stmt = db()->prepare('UPDATE commandes SET statut = :statut WHERE id = :id');
            $stmt->execute([':statut'=>$statut, ':id'=>$id]);
            flash_add('success', 'Le statut de la commande a été mis à jour.');
        }
    }
    redirect('admin/commandes.php');
}

$statutFiltre = get('statut');
$q = get('q');
$sql = 'SELECT * FROM commandes WHERE 1=1';
$params = [];
if ($statutFiltre !== '' && in_array($statutFiltre, STATUTS_COMMANDE, true)) {
    $sql .= ' AND statut = :statut';
    $params[':statut'] = $statutFiltre;
}
if ($q !== '') {
    $sql .= ' AND (numero LIKE :q1 OR nom_client LIKE :q2 OR telephone LIKE :q3)';
    $params[':q1'] = '%' . $q . '%';
    $params[':q2'] = '%' . $q . '%';
    $params[':q3'] = '%' . $q . '%';
}
$sql .= ' ORDER BY date_commande DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$commandes = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<section class="admin-panel">
    <div class="admin-panel-head">
        <h2>Commandes (<?= count($commandes) ?>)</h2>
        <form class="toolbar" method="get" action="<?= e(BASE_URL) ?>admin/commandes.php">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Numéro, client, téléphone…">
            <select name="statut">
                <option value="">Tous les statuts</option>
                <?php foreach (STATUTS_COMMANDE as $statut): ?>
                    <option value="<?= e($statut) ?>" <?= $statutFiltre === $statut ? 'selected' : '' ?>><?= e(ucfirst($statut)) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-outline btn-sm" type="submit"><?= icon('filter', '', 15) ?> Filtrer</button>
            <?php if ($q !== '' || $statutFiltre !== ''): ?><a class="btn btn-light btn-sm" href="<?= e(BASE_URL) ?>admin/commandes.php">Réinitialiser</a><?php endif; ?>
        </form>
    </div>

    <?php if (!$commandes): ?>
        <p class="muted mb-0">Aucune commande ne correspond à ces filtres.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Numéro</th><th>Client</th><th>Date</th><th>Réception</th><th>Total</th><th>Statut</th><th>Modifier</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($commandes as $commande): ?>
                    <tr>
                        <td><strong><?= e($commande['numero']) ?></strong></td>
                        <td><?= e($commande['nom_client']) ?><div class="small muted"><?= e($commande['telephone']) ?></div></td>
                        <td class="small muted"><?= e(date_fr($commande['date_commande'])) ?></td>
                        <td><?= $commande['mode_livraison'] === 'retrait' ? 'Retrait' : 'Livraison' ?></td>
                        <td class="price"><?= e(prix($commande['total'])) ?></td>
                        <td><?= badge_statut($commande['statut']) ?></td>
                        <td>
                            <form method="post" action="<?= e(BASE_URL) ?>admin/commandes.php" style="display:flex;gap:.35rem">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="statut">
                                <input type="hidden" name="commande_id" value="<?= (int)$commande['id'] ?>">
                                <select name="statut" style="width:auto;min-width:130px;padding:.4rem">
                                    <?php foreach (STATUTS_COMMANDE as $statut): ?>
                                        <option value="<?= e($statut) ?>" <?= $commande['statut'] === $statut ? 'selected' : '' ?>><?= e($statut) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="icon-btn" type="submit" title="Enregistrer le statut"><?= icon('check', '', 15) ?></button>
                            </form>
                        </td>
                        <td><a class="icon-btn" href="<?= e(BASE_URL) ?>admin/commande-detail.php?id=<?= (int)$commande['id'] ?>" title="Voir le détail"><?= icon('eye', '', 15) ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
