<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$pageTitle = 'Tableau de bord';
$active = 'dashboard';

$nbRepas = (int)db()->query('SELECT COUNT(*) FROM repas')->fetchColumn();
$nbCommandes = (int)db()->query('SELECT COUNT(*) FROM commandes')->fetchColumn();
$nbClients = (int)db()->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'client'")->fetchColumn();
$nbMessages = (int)db()->query('SELECT COUNT(*) FROM messages_contact WHERE lu = 0')->fetchColumn();
$caTotal = (float)db()->query("SELECT COALESCE(SUM(total), 0) FROM commandes WHERE statut <> 'annulée'")->fetchColumn();
$nbAttente = (int)db()->query("SELECT COUNT(*) FROM commandes WHERE statut = 'en attente'")->fetchColumn();

$recentes = db()->query('SELECT * FROM commandes ORDER BY date_commande DESC LIMIT 6')->fetchAll();
$topRepas = db()->query('SELECT nom_repas, SUM(quantite) AS vendus FROM details_commande GROUP BY nom_repas ORDER BY vendus DESC LIMIT 5')->fetchAll();
$statuts = db()->query('SELECT statut, COUNT(*) AS nb FROM commandes GROUP BY statut ORDER BY nb DESC')->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="stats-grid mb-3">
    <div class="stat-card">
        <span class="stat-icon"><?= icon('chef', '', 22) ?></span>
        <strong><?= $nbRepas ?></strong><span>Repas au menu</span>
    </div>
    <div class="stat-card">
        <span class="stat-icon"><?= icon('receipt', '', 22) ?></span>
        <strong><?= $nbCommandes ?></strong><span>Commandes reçues</span>
    </div>
    <div class="stat-card">
        <span class="stat-icon"><?= icon('users', '', 22) ?></span>
        <strong><?= $nbClients ?></strong><span>Clients inscrits</span>
    </div>
    <div class="stat-card">
        <span class="stat-icon"><?= icon('mail', '', 22) ?></span>
        <strong><?= $nbMessages ?></strong><span>Messages non lus</span>
    </div>
</div>

<div class="grid grid-2">
    <section class="admin-panel">
        <div class="admin-panel-head">
            <h2>Dernières commandes</h2>
            <a class="btn btn-outline btn-sm" href="<?= e(BASE_URL) ?>admin/commandes.php">Tout voir</a>
        </div>
        <?php if (!$recentes): ?>
            <p class="muted mb-0">Aucune commande pour le moment.</p>
        <?php else: ?>
            <div class="table-wrap" style="border:0">
                <table>
                    <thead><tr><th>Numéro</th><th>Client</th><th>Total</th><th>Statut</th><th>Date</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentes as $commande): ?>
                        <tr>
                            <td><a href="<?= e(BASE_URL) ?>admin/commande-detail.php?id=<?= (int)$commande['id'] ?>"><strong><?= e($commande['numero']) ?></strong></a></td>
                            <td><?= e($commande['nom_client']) ?></td>
                            <td><?= e(prix($commande['total'])) ?></td>
                            <td><?= badge_statut($commande['statut']) ?></td>
                            <td class="muted small"><?= e(date_fr($commande['date_commande'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <div>
        <section class="admin-panel">
            <div class="admin-panel-head"><h2>Résumé financier</h2></div>
            <div class="stat-mini"><strong><?= e(prix($caTotal)) ?></strong><span>de chiffre d’affaires</span></div>
            <div class="stat-mini mt-1"><strong><?= $nbAttente ?></strong><span>commande(s) en attente</span></div>
            <div class="mt-2">
                <?php foreach ($statuts as $statut): ?>
                    <div class="summary-row"><span><?= badge_statut($statut['statut']) ?></span><strong><?= (int)$statut['nb'] ?></strong></div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="admin-panel">
            <div class="admin-panel-head"><h2>Plats les plus commandés</h2></div>
            <?php if (!$topRepas): ?>
                <p class="muted mb-0">Aucune donnée.</p>
            <?php else: ?>
                <?php foreach ($topRepas as $index => $repas): ?>
                    <div class="summary-row">
                        <span><?= $index + 1 ?>. <?= e($repas['nom_repas']) ?></span>
                        <strong><?= (int)$repas['vendus'] ?> vendus</strong>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
