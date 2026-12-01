<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Mon panier';
$active = 'panier';
$ajax = isset($_GET['ajax']) && $_GET['ajax'] === '1';

function reponse_panier(bool $ok, string $message): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => $ok,
        'message' => $message,
        'count' => panier_nb_articles(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!hash_equals(csrf_token(), $token)) {
        if ($ajax) {
            http_response_code(403);
            reponse_panier(false, 'Jeton de sécurité invalide.');
        }
        verifier_csrf();
    }

    $action = post('action');
    $message = '';
    $success = true;

    switch ($action) {
        case 'ajouter':
            $result = panier_ajouter((int)post('repas_id'), (int)post('quantite', '1'));
            $success = (bool)$result['ok'];
            $message = (string)$result['message'];
            break;

        case 'modifier':
            panier_modifier((int)post('repas_id'), (int)post('quantite'));
            $message = 'Quantité mise à jour.';
            break;

        case 'retirer':
            panier_retirer((int)post('repas_id'));
            $message = 'Repas retiré du panier.';
            break;

        case 'vider':
            panier_vider();
            $message = 'Le panier a été vidé.';
            break;

        default:
            $success = false;
            $message = 'Action inconnue.';
    }

    if ($ajax) {
        reponse_panier($success, $message);
    }

    flash_add($success ? 'success' : 'error', $message);
    redirect('panier.php');
}

$lignes = panier_lignes();
$total = panier_total();
$nbArticles = panier_nb_articles();
$indisponible = panier_a_indisponible();

require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:2.5rem">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="hero-kicker"><?= icon('cart', '', 15) ?> Votre sélection</span>
                <h1 class="section-title">Mon panier</h1>
                <p><?= (int)$nbArticles ?> article<?= $nbArticles > 1 ? 's' : '' ?> · Total estimé : <strong><?= e(prix($total)) ?></strong></p>
            </div>
            <a class="btn btn-outline btn-sm" href="<?= e(BASE_URL) ?>menu.php">Continuer mes achats</a>
        </div>

        <?php if (!$lignes): ?>
            <div class="card empty-state">
                <?= icon('cart', '', 46) ?>
                <h2>Votre panier est vide</h2>
                <p>Découvrez notre menu et ajoutez vos plats préférés pour commencer votre commande.</p>
                <a class="btn btn-primary" href="<?= e(BASE_URL) ?>menu.php">Voir le menu</a>
            </div>
        <?php else: ?>
            <?php if ($indisponible): ?>
                <div class="alert alert-error mb-2"><div><?= icon('close', '', 16) ?><span>Un ou plusieurs repas de votre panier sont devenus indisponibles. Retirez-les pour finaliser votre commande.</span></div></div>
            <?php endif; ?>

            <div class="cart-layout">
                <div class="card" style="padding:0">
                    <?php foreach ($lignes as $ligne): ?>
                        <div class="cart-item">
                            <img src="<?= e(image_url($ligne['image'])) ?>" alt="<?= e($ligne['nom']) ?>">
                            <div>
                                <h3><a href="<?= e(BASE_URL) ?>repas.php?id=<?= (int)$ligne['id'] ?>"><?= e($ligne['nom']) ?></a></h3>
                                <div class="muted"><?= e($ligne['categorie'] ?? 'Repas') ?></div>
                                <?php if (!$ligne['disponible']): ?><span class="badge badge-annulee">Indisponible</span><?php endif; ?>
                                <div class="price"><?= e(prix($ligne['prix'])) ?></div>
                            </div>
                            <form method="post" action="<?= e(BASE_URL) ?>panier.php" class="form-qty">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="modifier">
                                <input type="hidden" name="repas_id" value="<?= (int)$ligne['id'] ?>">
                                <div class="qty-control" data-qty-group>
                                    <button type="button" data-qty-action="minus" aria-label="Diminuer">−</button>
                                    <input type="number" name="quantite" value="<?= (int)$ligne['quantite'] ?>" min="1" max="20" aria-label="Quantité de <?= e($ligne['nom']) ?>">
                                    <button type="button" data-qty-action="plus" aria-label="Augmenter">+</button>
                                </div>
                                <button class="btn btn-light btn-sm" type="submit" title="Valider la quantité">✓</button>
                            </form>
                            <div style="text-align:right">
                                <strong><?= e(prix($ligne['sous_total'])) ?></strong>
                                <form method="post" action="<?= e(BASE_URL) ?>panier.php" class="mt-1" data-confirm="Retirer <?= e($ligne['nom']) ?> du panier ?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="retirer">
                                    <input type="hidden" name="repas_id" value="<?= (int)$ligne['id'] ?>">
                                    <button class="icon-btn danger" type="submit" title="Retirer"><?= icon('trash', '', 16) ?></button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <aside class="card summary">
                    <h2>Récapitulatif</h2>
                    <div class="summary-row"><span>Articles</span><strong><?= (int)$nbArticles ?></strong></div>
                    <div class="summary-row"><span>Sous-total</span><strong><?= e(prix($total)) ?></strong></div>
                    <div class="summary-row"><span>Livraison</span><span class="muted">Selon votre zone</span></div>
                    <div class="summary-row total"><span>Total estimé</span><span><?= e(prix($total)) ?></span></div>
                    <?php if (!$indisponible): ?>
                        <a class="btn btn-primary btn-block mt-2" href="<?= e(BASE_URL) ?>commander.php"><?= icon('arrow', '', 17) ?> Passer commande</a>
                    <?php else: ?>
                        <button class="btn btn-primary btn-block mt-2" type="button" disabled>Commande impossible</button>
                    <?php endif; ?>
                    <form method="post" action="<?= e(BASE_URL) ?>panier.php" class="mt-2" data-confirm="Vider complètement le panier ?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="vider">
                        <button class="btn btn-light btn-block" type="submit"><?= icon('trash', '', 16) ?> Vider le panier</button>
                    </form>
                    <p class="small muted mt-2 mb-0">Les prix sont confirmés au moment de la commande. Le paiement s’effectue à la livraison ou au retrait.</p>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
