<?php
require_once __DIR__ . '/includes/bootstrap.php';

require_login('commander.php');

$pageTitle = 'Passer commande';
$active = 'commande';
$user = current_user();
$erreurs = [];

$values = [
    'nom' => $user['nom'] ?? '',
    'telephone' => $user['telephone'] ?? '',
    'adresse' => $user['adresse'] ?? '',
    'mode_livraison' => 'livraison',
    'remarque' => '',
];

$lignes = panier_lignes();
if (!$lignes) {
    flash_add('error', 'Votre panier est vide. Ajoutez des repas avant de commander.');
    redirect('panier.php');
}
if (panier_a_indisponible()) {
    flash_add('error', 'Certains repas du panier sont indisponibles. Veuillez mettre à jour votre panier.');
    redirect('panier.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();

    $values = [
        'nom' => post('nom', '', 120),
        'telephone' => post('telephone', '', 30),
        'adresse' => post('adresse', '', 255),
        'mode_livraison' => post('mode_livraison', 'livraison', 20),
        'remarque' => post('remarque', '', 500),
    ];

    if (mb_strlen($values['nom']) < 2) $erreurs[] = 'Le nom du client est invalide.';
    if (!valider_telephone($values['telephone'])) $erreurs[] = 'Le numéro de téléphone est invalide.';
    if (!in_array($values['mode_livraison'], ['livraison', 'retrait'], true)) $erreurs[] = 'Choisissez un mode de réception valide.';
    if ($values['mode_livraison'] === 'livraison' && mb_strlen($values['adresse']) < 5) $erreurs[] = 'L’adresse de livraison est requise (5 caractères minimum).';

    if (!$erreurs) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            /* Relecture des prix et disponibilités : le client ne peut pas manipuler les prix */
            $details = [];
            $total = 0.0;
            foreach ($lignes as $ligne) {
                $stmt = $pdo->prepare('SELECT nom, prix, disponible FROM repas WHERE id = :id FOR UPDATE');
                $stmt->execute([':id' => $ligne['id']]);
                $repasBase = $stmt->fetch();
                if (!$repasBase || !(int)$repasBase['disponible']) {
                    throw new RuntimeException('Le repas « ' . $ligne['nom'] . ' » n’est plus disponible.');
                }
                $prix = (float)$repasBase['prix'];
                $quantite = (int)$ligne['quantite'];
                $details[] = [
                    'repas_id' => $ligne['id'],
                    'nom_repas' => $repasBase['nom'],
                    'prix_unitaire' => $prix,
                    'quantite' => $quantite,
                ];
                $total += $prix * $quantite;
            }

            if (!$details) {
                throw new RuntimeException('Votre panier est vide.');
            }

            $numero = nouveau_numero_commande();
            $stmt = $pdo->prepare('INSERT INTO commandes
                (numero, utilisateur_id, nom_client, telephone, adresse, mode_livraison, remarque, total, statut)
                VALUES (:numero, :uid, :nom, :tel, :adresse, :mode, :remarque, :total, :statut)');
            $stmt->execute([
                ':numero' => $numero,
                ':uid' => (int)$user['id'],
                ':nom' => $values['nom'],
                ':tel' => $values['telephone'],
                ':adresse' => $values['mode_livraison'] === 'retrait' ? '' : $values['adresse'],
                ':mode' => $values['mode_livraison'],
                ':remarque' => $values['remarque'] !== '' ? $values['remarque'] : null,
                ':total' => number_format($total, 2, '.', ''),
                ':statut' => 'en attente',
            ]);
            $commandeId = (int)$pdo->lastInsertId();

            $stmt = $pdo->prepare('INSERT INTO details_commande
                (commande_id, repas_id, nom_repas, prix_unitaire, quantite)
                VALUES (:cid, :rid, :nom, :prix, :qte)');
            foreach ($details as $detail) {
                $stmt->execute([
                    ':cid' => $commandeId,
                    ':rid' => $detail['repas_id'],
                    ':nom' => $detail['nom_repas'],
                    ':prix' => number_format($detail['prix_unitaire'], 2, '.', ''),
                    ':qte' => $detail['quantite'],
                ]);
            }

            $pdo->commit();
            panier_vider();
            redirect('confirmation.php?numero=' . rawurlencode($numero));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Erreur commande : ' . $e->getMessage());
            $erreurs[] = 'La commande n’a pas pu être enregistrée : ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:2.5rem">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="hero-kicker"><?= icon('receipt', '', 15) ?> Finalisation</span>
                <h1 class="section-title">Passer commande</h1>
                <p>Vérifiez vos coordonnées et vos plats avant de confirmer.</p>
            </div>
        </div>

        <?php if ($erreurs): ?>
            <div class="alert alert-error mb-2"><div><?= icon('close', '', 16) ?><span><?= e(implode(' ', $erreurs)) ?></span></div></div>
        <?php endif; ?>

        <div class="checkout-layout">
            <form method="post" action="<?= e(BASE_URL) ?>commander.php" class="card">
                <?= csrf_field() ?>
                <h2>Vos coordonnées</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="field-label required" for="nom">Nom complet</label>
                        <input id="nom" type="text" name="nom" required maxlength="120" value="<?= e($values['nom']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="field-label required" for="telephone">Téléphone</label>
                        <input id="telephone" type="tel" name="telephone" required maxlength="30" placeholder="+243 97 000 00 00" value="<?= e($values['telephone']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="field-label required">Mode de réception</label>
                        <label class="checkbox"><input type="radio" name="mode_livraison" value="livraison" <?= $values['mode_livraison'] === 'livraison' ? 'checked' : '' ?>> <span><?= icon('truck', '', 16) ?> Livraison à domicile</span></label>
                        <label class="checkbox"><input type="radio" name="mode_livraison" value="retrait" <?= $values['mode_livraison'] === 'retrait' ? 'checked' : '' ?>> <span><?= icon('store', '', 16) ?> Retrait au restaurant</span></label>
                    </div>
                    <div class="form-group" id="adresse-block">
                        <label class="field-label" for="adresse">Adresse de livraison</label>
                        <input id="adresse" type="text" name="adresse" maxlength="255" placeholder="Quartier, avenue, numéro…" value="<?= e($values['adresse']) ?>">
                        <span class="form-hint">Obligatoire pour une livraison. Inutile pour un retrait.</span>
                    </div>
                    <div class="form-group">
                        <label class="field-label" for="remarque">Remarque (facultatif)</label>
                        <textarea id="remarque" name="remarque" maxlength="500" rows="3" placeholder="Ex. : sans oignon, appeler à l’arrivée…"><?= e($values['remarque']) ?></textarea>
                    </div>
                </div>
                <button class="btn btn-primary btn-block mt-2" type="submit"><?= icon('check', '', 18) ?> Confirmer la commande</button>
                <p class="small muted text-center mt-2 mb-0">Paiement à la livraison ou au retrait. Aucun paiement en ligne.</p>
            </form>

            <aside class="card summary">
                <h2>Votre commande</h2>
                <?php foreach ($lignes as $ligne): ?>
                    <div class="order-line">
                        <span><?= (int)$ligne['quantite'] ?> × <?= e($ligne['nom']) ?></span>
                        <strong><?= e(prix($ligne['sous_total'])) ?></strong>
                    </div>
                <?php endforeach; ?>
                <div class="summary-row total"><span>Total</span><span><?= e(prix(panier_total())) ?></span></div>
                <a class="btn btn-outline btn-block mt-2" href="<?= e(BASE_URL) ?>panier.php">Modifier le panier</a>
            </aside>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
