<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$pageTitle = 'Gestion des repas';
$active = 'repas';
$categoriesAdmin = categories();

$editId = max(0, (int)get('id'));
$edit = null;
if ($editId > 0) {
    $stmt = db()->prepare('SELECT * FROM repas WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $editId]);
    $edit = $stmt->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $actionPost = post('action');

    if ($actionPost === 'supprimer') {
        $id = (int)post('repas_id');
        $stmt = db()->prepare('SELECT image FROM repas WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $ancien = $stmt->fetch();
        if ($ancien) {
            $stmt = db()->prepare('DELETE FROM repas WHERE id = :id');
            $stmt->execute([':id' => $id]);
            $image = basename((string)$ancien['image']);
            if ($image !== '' && $image !== 'default.svg' && is_file(UPLOAD_PATH . $image)) {
                @unlink(UPLOAD_PATH . $image);
            }
            flash_add('success', 'Le repas a été supprimé.');
        } else {
            flash_add('error', 'Repas introuvable.');
        }
        redirect('admin/repas.php');
    }

    $idEdit = (int)post('repas_id');
    $tmpEdit = null;
    if ($idEdit > 0) {
        $stmt = db()->prepare('SELECT * FROM repas WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $idEdit]);
        $tmpEdit = $stmt->fetch() ?: null;
    }

    $nom = post('nom', '', 120);
    $categorieId = (int)post('categorie_id');
    $description = post('description', '', 1000);
    $prixBrut = str_replace(',', '.', post('prix', '', 20));
    $disponible = isset($_POST['disponible']) ? 1 : 0;
    $populaire = isset($_POST['populaire']) ? 1 : 0;

    $erreurs = [];
    if (mb_strlen($nom) < 2) $erreurs[] = 'Le nom du repas est trop court.';
    if (!categorie($categorieId)) $erreurs[] = 'Choisissez une catégorie valide.';
    if (mb_strlen($description) < 5) $erreurs[] = 'La description est trop courte.';
    if (!is_numeric($prixBrut) || (float)$prixBrut <= 0) $erreurs[] = 'Le prix doit être un nombre positif.';

    if ($erreurs) {
        flash_add('error', implode(' ', $erreurs));
        redirect('admin/repas.php' . ($idEdit > 0 ? '?id=' . $idEdit : ''));
    }

    $imageName = upload_image('image', 'repas');
    if ($imageName === null) {
        $imageName = $tmpEdit ? (string)$tmpEdit['image'] : 'default.svg';
    }
    $prix = number_format((float)$prixBrut, 2, '.', '');

    if ($tmpEdit) {
        $stmt = db()->prepare('UPDATE repas SET categorie_id=:cat, nom=:nom, description=:desc, prix=:prix, image=:image, disponible=:dispo, populaire=:pop WHERE id=:id');
        $stmt->execute([
            ':cat'=>$categorieId, ':nom'=>$nom, ':desc'=>$description, ':prix'=>$prix,
            ':image'=>$imageName, ':dispo'=>$disponible, ':pop'=>$populaire, ':id'=>$idEdit,
        ]);
        flash_add('success', 'Le repas a été mis à jour.');
    } else {
        $stmt = db()->prepare('INSERT INTO repas (categorie_id, nom, description, prix, image, disponible, populaire) VALUES (:cat, :nom, :desc, :prix, :image, :dispo, :pop)');
        $stmt->execute([
            ':cat'=>$categorieId, ':nom'=>$nom, ':desc'=>$description, ':prix'=>$prix,
            ':image'=>$imageName, ':dispo'=>$disponible, ':pop'=>$populaire,
        ]);
        flash_add('success', 'Le repas a été ajouté.');
    }
    redirect('admin/repas.php');
}

$q = get('q');
if ($q !== '') {
    $stmt = db()->prepare("SELECT r.*, c.nom AS categorie_nom FROM repas r LEFT JOIN categories c ON c.id = r.categorie_id
                           WHERE r.nom LIKE :q1 OR r.description LIKE :q2 OR c.nom LIKE :q3 ORDER BY r.id DESC");
    $motif = '%' . $q . '%';
    $stmt->execute([':q1' => $motif, ':q2' => $motif, ':q3' => $motif]);
    $liste = $stmt->fetchAll();
} else {
    $liste = db()->query("SELECT r.*, c.nom AS categorie_nom FROM repas r LEFT JOIN categories c ON c.id = r.categorie_id ORDER BY r.id DESC")->fetchAll();
}

$form = [
    'id' => $edit ? (int)$edit['id'] : 0,
    'nom' => $edit ? $edit['nom'] : '',
    'categorie_id' => $edit ? (int)$edit['categorie_id'] : 0,
    'description' => $edit ? $edit['description'] : '',
    'prix' => $edit ? number_format((float)$edit['prix'], 0, ',', '') : '',
    'image' => $edit ? $edit['image'] : 'default.svg',
    'disponible' => !$edit || (int)$edit['disponible'],
    'populaire' => $edit && (int)$edit['populaire'],
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="admin-panel">
    <div class="admin-panel-head">
        <h2><?= $edit ? 'Modifier le repas' : 'Ajouter un repas' ?></h2>
        <?php if ($edit): ?><a class="btn btn-light btn-sm" href="<?= e(BASE_URL) ?>admin/repas.php">+ Nouveau repas</a><?php endif; ?>
    </div>

    <form method="post" action="<?= e(BASE_URL) ?>admin/repas.php" enctype="multipart/form-data" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $edit ? 'modifier' : 'ajouter' ?>">
        <input type="hidden" name="repas_id" value="<?= $form['id'] ?>">
        <div class="form-row">
            <div class="form-group">
                <label class="field-label required" for="nom">Nom du repas</label>
                <input id="nom" name="nom" type="text" required maxlength="120" value="<?= e($form['nom']) ?>">
            </div>
            <div class="form-group">
                <label class="field-label required" for="categorie_id">Catégorie</label>
                <select id="categorie_id" name="categorie_id" required>
                    <option value="">— Choisir —</option>
                    <?php foreach ($categoriesAdmin as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= $form['categorie_id'] === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label class="field-label required" for="description">Description</label>
            <textarea id="description" name="description" required rows="3" maxlength="1000"><?= e($form['description']) ?></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="field-label required" for="prix">Prix (FC)</label>
                <input id="prix" name="prix" type="number" min="1" step="1" required value="<?= e($form['prix']) ?>" placeholder="8500">
            </div>
            <div class="form-group">
                <label class="field-label" for="image">Image (JPG, PNG, GIF, WebP — 2 Mo max)</label>
                <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/gif,image/webp">
                <img id="image-preview" src="" alt="Aperçu" style="display:none;max-height:90px;margin-top:.6rem;border-radius:8px">
                <?php if ($edit && $form['image'] !== ''): ?>
                    <div class="mt-1"><img class="thumb" src="<?= e(image_url($form['image'])) ?>" alt="Image actuelle"> <span class="small muted">Image actuelle</span></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="d-flex gap-2" style="flex-wrap:wrap">
            <label class="checkbox"><input type="checkbox" name="disponible" value="1" <?= $form['disponible'] ? 'checked' : '' ?>> <span>Disponible à la commande</span></label>
            <label class="checkbox"><input type="checkbox" name="populaire" value="1" <?= $form['populaire'] ? 'checked' : '' ?>> <span>Mettre en avant sur l’accueil</span></label>
        </div>
        <div><button class="btn btn-primary" type="submit"><?= icon($edit ? 'edit' : 'plus', '', 17) ?> <?= $edit ? 'Enregistrer les modifications' : 'Ajouter le repas' ?></button></div>
    </form>
</section>

<section class="admin-panel">
    <div class="admin-panel-head">
        <h2>Liste des repas (<?= count($liste) ?>)</h2>
        <form class="toolbar" method="get" action="<?= e(BASE_URL) ?>admin/repas.php">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Rechercher un repas…">
            <button class="btn btn-outline btn-sm" type="submit"><?= icon('search', '', 15) ?> Rechercher</button>
            <?php if ($q !== ''): ?><a class="btn btn-light btn-sm" href="<?= e(BASE_URL) ?>admin/repas.php">Réinitialiser</a><?php endif; ?>
        </form>
    </div>

    <?php if (!$liste): ?>
        <p class="muted mb-0">Aucun repas trouvé.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Image</th><th>Repas</th><th>Catégorie</th><th>Prix</th><th>Disponible</th><th>Populaire</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($liste as $repas): ?>
                    <tr>
                        <td><img class="thumb" src="<?= e(image_url($repas['image'])) ?>" alt=""></td>
                        <td><strong><?= e($repas['nom']) ?></strong><div class="small muted"><?= e(mb_substr($repas['description'], 0, 60)) ?>…</div></td>
                        <td><?= e($repas['categorie_nom']) ?></td>
                        <td class="price"><?= e(prix($repas['prix'])) ?></td>
                        <td><?= (int)$repas['disponible'] ? '<span class="badge badge-livree">Oui</span>' : '<span class="badge badge-annulee">Non</span>' ?></td>
                        <td><?= (int)$repas['populaire'] ? '<span class="badge badge-populaire">★</span>' : '—' ?></td>
                        <td>
                            <div class="actions-cell">
                                <a class="icon-btn" href="<?= e(BASE_URL) ?>admin/repas.php?id=<?= (int)$repas['id'] ?>" title="Modifier"><?= icon('edit', '', 15) ?></a>
                                <a class="icon-btn" href="<?= e(BASE_URL) ?>repas.php?id=<?= (int)$repas['id'] ?>" title="Voir sur le site"><?= icon('eye', '', 15) ?></a>
                                <form method="post" action="<?= e(BASE_URL) ?>admin/repas.php" data-confirm="Supprimer définitivement « <?= e($repas['nom']) ?> » ?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="supprimer">
                                    <input type="hidden" name="repas_id" value="<?= (int)$repas['id'] ?>">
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
