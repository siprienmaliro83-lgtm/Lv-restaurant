<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$pageTitle = 'Gestion des catégories';
$active = 'categories';

$editId = max(0, (int)get('id'));
$edit = null;
if ($editId > 0) {
    $stmt = db()->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $editId]);
    $edit = $stmt->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $action = post('action');

    if ($action === 'supprimer') {
        $id = (int)post('categorie_id');
        $stmt = db()->prepare('SELECT COUNT(*) FROM repas WHERE categorie_id = :id');
        $stmt->execute([':id' => $id]);
        if ((int)$stmt->fetchColumn() > 0) {
            flash_add('error', 'Impossible de supprimer une catégorie qui contient des repas.');
        } else {
            $stmt = db()->prepare('DELETE FROM categories WHERE id = :id');
            $stmt->execute([':id' => $id]);
            flash_add('success', 'La catégorie a été supprimée.');
        }
        redirect('admin/categories.php');
    }

    $idEdit = (int)post('categorie_id');
    $nom = post('nom', '', 80);
    $description = post('description', '', 255);
    $slug = slugify($nom);

    if (mb_strlen($nom) < 2 || $slug === '') {
        flash_add('error', 'Le nom de la catégorie est invalide.');
        redirect('admin/categories.php');
    }

    try {
        $stmt = db()->prepare('SELECT 1 FROM categories WHERE (nom = :nom OR slug = :slug) AND id <> :id LIMIT 1');
        $stmt->execute([':nom'=>$nom, ':slug'=>$slug, ':id'=>$idEdit]);
        if ($stmt->fetchColumn()) {
            flash_add('error', 'Une catégorie avec ce nom existe déjà.');
        } elseif ($idEdit > 0) {
            $stmt = db()->prepare('UPDATE categories SET nom=:nom, slug=:slug, description=:desc WHERE id=:id');
            $stmt->execute([':nom'=>$nom, ':slug'=>$slug, ':desc'=>$description, ':id'=>$idEdit]);
            flash_add('success', 'La catégorie a été mise à jour.');
        } else {
            $stmt = db()->prepare('INSERT INTO categories (nom, slug, description) VALUES (:nom, :slug, :desc)');
            $stmt->execute([':nom'=>$nom, ':slug'=>$slug, ':desc'=>$description]);
            flash_add('success', 'La catégorie a été ajoutée.');
        }
    } catch (PDOException $e) {
        error_log('Erreur catégorie : ' . $e->getMessage());
        flash_add('error', 'Impossible d’enregistrer la catégorie.');
    }
    redirect('admin/categories.php');
}

$liste = categories();

require_once __DIR__ . '/includes/header.php';
?>

<section class="admin-panel">
    <div class="admin-panel-head">
        <h2><?= $edit ? 'Modifier la catégorie' : 'Ajouter une catégorie' ?></h2>
        <?php if ($edit): ?><a class="btn btn-light btn-sm" href="<?= e(BASE_URL) ?>admin/categories.php">+ Nouvelle catégorie</a><?php endif; ?>
    </div>
    <form method="post" action="<?= e(BASE_URL) ?>admin/categories.php" class="form-grid" style="max-width:680px">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $edit ? 'modifier' : 'ajouter' ?>">
        <input type="hidden" name="categorie_id" value="<?= $edit ? (int)$edit['id'] : 0 ?>">
        <div class="form-group">
            <label class="field-label required" for="nom">Nom de la catégorie</label>
            <input id="nom" name="nom" type="text" required maxlength="80" value="<?= e($edit['nom'] ?? '') ?>" placeholder="Ex. : Boissons">
        </div>
        <div class="form-group">
            <label class="field-label" for="description">Description</label>
            <input id="description" name="description" type="text" maxlength="255" value="<?= e($edit['description'] ?? '') ?>" placeholder="Quelques mots sur cette catégorie">
        </div>
        <div><button class="btn btn-primary" type="submit"><?= icon($edit ? 'edit' : 'plus', '', 17) ?> <?= $edit ? 'Enregistrer' : 'Ajouter' ?></button></div>
    </form>
</section>

<section class="admin-panel">
    <div class="admin-panel-head"><h2>Liste des catégories (<?= count($liste) ?>)</h2></div>
    <?php if (!$liste): ?>
        <p class="muted mb-0">Aucune catégorie.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Nom</th><th>Slug</th><th>Description</th><th>Repas</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($liste as $cat): ?>
                    <tr>
                        <td><strong><?= e($cat['nom']) ?></strong></td>
                        <td><code><?= e($cat['slug']) ?></code></td>
                        <td class="muted"><?= e($cat['description']) ?></td>
                        <td><?= (int)$cat['nb_repas'] ?></td>
                        <td>
                            <div class="actions-cell">
                                <a class="icon-btn" href="<?= e(BASE_URL) ?>admin/categories.php?id=<?= (int)$cat['id'] ?>" title="Modifier"><?= icon('edit', '', 15) ?></a>
                                <form method="post" action="<?= e(BASE_URL) ?>admin/categories.php" data-confirm="Supprimer la catégorie « <?= e($cat['nom']) ?> » ?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="supprimer">
                                    <input type="hidden" name="categorie_id" value="<?= (int)$cat['id'] ?>">
                                    <button class="icon-btn danger" type="submit" title="Supprimer"><?= icon('trash', '', 15) ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
