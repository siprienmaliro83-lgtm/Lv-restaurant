<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$pageTitle = 'Messages de contact';
$active = 'messages';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $action = post('action');
    $id = (int)post('message_id');

    if ($action === 'lu') {
        $lu = (int)post('lu') === 1 ? 1 : 0;
        $stmt = db()->prepare('UPDATE messages_contact SET lu = :lu WHERE id = :id');
        $stmt->execute([':lu'=>$lu, ':id'=>$id]);
        flash_add('success', $lu ? 'Message marqué comme lu.' : 'Message marqué comme non lu.');
    } elseif ($action === 'supprimer') {
        $stmt = db()->prepare('DELETE FROM messages_contact WHERE id = :id');
        $stmt->execute([':id'=>$id]);
        flash_add('success', 'Le message a été supprimé.');
    }
    redirect('admin/messages.php');
}

$filtre = get('filtre');
$sql = 'SELECT * FROM messages_contact WHERE 1=1';
if ($filtre === 'non-lus') $sql .= ' AND lu = 0';
elseif ($filtre === 'lus') $sql .= ' AND lu = 1';
$sql .= ' ORDER BY date_message DESC';
$messages = db()->query($sql)->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<section class="admin-panel">
    <div class="admin-panel-head">
        <h2>Messages reçus (<?= count($messages) ?>)</h2>
        <div class="toolbar">
            <a class="chip <?= $filtre === '' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>admin/messages.php">Tous</a>
            <a class="chip <?= $filtre === 'non-lus' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>admin/messages.php?filtre=non-lus">Non lus</a>
            <a class="chip <?= $filtre === 'lus' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>admin/messages.php?filtre=lus">Lus</a>
        </div>
    </div>

    <?php if (!$messages): ?>
        <p class="muted mb-0">Aucun message dans cette catégorie.</p>
    <?php else: ?>
        <?php foreach ($messages as $message): ?>
            <div class="card-flat mb-2" style="<?= (int)$message['lu'] ? '' : 'border-left:4px solid var(--burgundy)' ?>">
                <div class="d-flex justify-between gap-2" style="flex-wrap:wrap">
                    <div>
                        <strong><?= e($message['nom']) ?></strong>
                        <span class="small muted">· <?= e($message['telephone']) ?><?= $message['email'] ? ' · ' . e($message['email']) : '' ?></span>
                        <?= (int)$message['lu'] ? '<span class="badge badge-livree">Lu</span>' : '<span class="badge badge-attente">Nouveau</span>' ?>
                    </div>
                    <span class="small muted"><?= e(date_fr($message['date_message'])) ?></span>
                </div>
                <p class="mt-1 mb-2"><?= nl2br(e($message['message'])) ?></p>
                <div class="actions-cell">
                    <form method="post" action="<?= e(BASE_URL) ?>admin/messages.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="lu">
                        <input type="hidden" name="message_id" value="<?= (int)$message['id'] ?>">
                        <input type="hidden" name="lu" value="<?= (int)$message['lu'] ? 0 : 1 ?>">
                        <button class="btn btn-light btn-sm" type="submit"><?= (int)$message['lu'] ? 'Marquer non lu' : 'Marquer lu' ?></button>
                    </form>
                    <form method="post" action="<?= e(BASE_URL) ?>admin/messages.php" data-confirm="Supprimer ce message ?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="supprimer">
                        <input type="hidden" name="message_id" value="<?= (int)$message['id'] ?>">
                        <button class="btn btn-danger btn-sm" type="submit">Supprimer</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
