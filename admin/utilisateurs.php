<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$pageTitle = 'Gestion des clients';
$active = 'utilisateurs';
$admin = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    if (post('action') === 'actif') {
        $id = (int)post('utilisateur_id');
        $actif = (int)post('actif') === 1 ? 1 : 0;

        $stmt = db()->prepare('SELECT role FROM utilisateurs WHERE id = :id LIMIT 1');
        $stmt->execute([':id'=>$id]);
        $role = (string)$stmt->fetchColumn();

        if ($id === (int)$admin['id']) {
            flash_add('error', 'Vous ne pouvez pas désactiver votre propre compte.');
        } elseif ($role === 'admin') {
            flash_add('error', 'Les comptes administrateurs ne peuvent pas être désactivés ici.');
        } else {
            $stmt = db()->prepare('UPDATE utilisateurs SET actif = :actif WHERE id = :id');
            $stmt->execute([':actif'=>$actif, ':id'=>$id]);
            flash_add('success', $actif ? 'Le client a été réactivé.' : 'Le client a été désactivé.');
        }
    }
    redirect('admin/utilisateurs.php');
}

$q = get('q');
$sql = "SELECT * FROM utilisateurs WHERE 1=1";
$params = [];
if ($q !== '') {
    $sql .= ' AND (nom LIKE :q1 OR telephone LIKE :q2 OR email LIKE :q3)';
    $params[':q1'] = '%' . $q . '%';
    $params[':q2'] = '%' . $q . '%';
    $params[':q3'] = '%' . $q . '%';
}
$sql .= " ORDER BY role ASC, id ASC";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$utilisateurs = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<section class="admin-panel">
    <div class="admin-panel-head">
        <h2>Utilisateurs (<?= count($utilisateurs) ?>)</h2>
        <form class="toolbar" method="get" action="<?= e(BASE_URL) ?>admin/utilisateurs.php">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Nom, téléphone, email…">
            <button class="btn btn-outline btn-sm" type="submit"><?= icon('search', '', 15) ?> Rechercher</button>
            <?php if ($q !== ''): ?><a class="btn btn-light btn-sm" href="<?= e(BASE_URL) ?>admin/utilisateurs.php">Réinitialiser</a><?php endif; ?>
        </form>
    </div>

    <?php if (!$utilisateurs): ?>
        <p class="muted mb-0">Aucun utilisateur trouvé.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Nom</th><th>Contact</th><th>Adresse</th><th>Rôle</th><th>Inscrit le</th><th>Statut</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($utilisateurs as $u): ?>
                    <?php
                    $stmt = db()->prepare('SELECT COUNT(*) FROM commandes WHERE utilisateur_id = :id');
                    $stmt->execute([':id'=>$u['id']]);
                    $nbCommandes = (int)$stmt->fetchColumn();
                    ?>
                    <tr>
                        <td><strong><?= e($u['nom']) ?></strong><div class="small muted"><?= $nbCommandes ?> commande<?= $nbCommandes > 1 ? 's' : '' ?></div></td>
                        <td><?= e($u['telephone']) ?><?php if ($u['email']): ?><div class="small muted"><?= e($u['email']) ?></div><?php endif; ?></td>
                        <td class="small muted"><?= e($u['adresse']) ?></td>
                        <td><?= $u['role'] === 'admin' ? '<span class="badge badge-preparation">Admin</span>' : '<span class="badge badge-confirmee">Client</span>' ?></td>
                        <td class="small muted"><?= e(date_fr($u['date_inscription'])) ?></td>
                        <td><?= (int)$u['actif'] ? '<span class="badge badge-livree">Actif</span>' : '<span class="badge badge-annulee">Désactivé</span>' ?></td>
                        <td>
                            <?php if ($u['role'] === 'client'): ?>
                                <form method="post" action="<?= e(BASE_URL) ?>admin/utilisateurs.php" data-confirm="<?= (int)$u['actif'] ? 'Désactiver' : 'Réactiver' ?> ce client ?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="actif">
                                    <input type="hidden" name="utilisateur_id" value="<?= (int)$u['id'] ?>">
                                    <input type="hidden" name="actif" value="<?= (int)$u['actif'] ? 0 : 1 ?>">
                                    <button class="btn btn-light btn-sm" type="submit"><?= (int)$u['actif'] ? 'Désactiver' : 'Réactiver' ?></button>
                                </form>
                            <?php else: ?>
                                <span class="muted small">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
