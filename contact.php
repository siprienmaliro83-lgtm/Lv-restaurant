<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Contact';
$active = 'contact';
$erreurs = [];
$envoye = false;
$user = current_user();

$values = [
    'nom' => $user['nom'] ?? '',
    'telephone' => $user['telephone'] ?? '',
    'email' => $user['email'] ?? '',
    'message' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $values = [
        'nom' => post('nom', '', 120),
        'telephone' => post('telephone', '', 30),
        'email' => post('email', '', 150),
        'message' => post('message', '', 2000),
    ];

    if (mb_strlen($values['nom']) < 2) $erreurs[] = 'Votre nom est invalide.';
    if (!valider_telephone($values['telephone'])) $erreurs[] = 'Votre numéro de téléphone est invalide.';
    if (!valider_email($values['email'])) $erreurs[] = 'Votre adresse email est invalide.';
    if (mb_strlen($values['message']) < 10) $erreurs[] = 'Votre message doit contenir au moins 10 caractères.';

    if (!$erreurs) {
        try {
            $stmt = db()->prepare('INSERT INTO messages_contact (nom, telephone, email, message) VALUES (:nom, :tel, :email, :message)');
            $stmt->execute([
                ':nom'=>$values['nom'], ':tel'=>$values['telephone'],
                ':email'=>$values['email'] !== '' ? $values['email'] : null,
                ':message'=>$values['message'],
            ]);
            $envoye = true;
            $values['message'] = '';
            flash_add('success', 'Votre message a été envoyé. Nous vous répondrons rapidement.');
        } catch (PDOException $e) {
            error_log('Erreur contact : ' . $e->getMessage());
            $erreurs[] = 'Impossible d’envoyer le message pour le moment.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:2.5rem">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="hero-kicker"><?= icon('phone', '', 15) ?> Nous joindre</span>
                <h1 class="section-title">Contact</h1>
                <p>Une question, une suggestion ou une commande particulière ? Écrivez-nous.</p>
            </div>
        </div>

        <div class="contact-grid">
            <div>
                <div class="card mb-2">
                    <h2>Nos coordonnées</h2>
                    <ul class="contact-info">
                        <li><?= icon('location', '', 20) ?><div><strong>Adresse</strong><br>Butembo, République Démocratique du Congo</div></li>
                        <li><?= icon('phone', '', 20) ?><div><strong>Téléphone</strong><br>+243 97 000 00 01</div></li>
                        <li><?= icon('mail', '', 20) ?><div><strong>Email</strong><br>contact@lvrestaurant.cd</div></li>
                        <li><?= icon('clock', '', 20) ?><div><strong>Horaires</strong><br>Tous les jours de 08h00 à 22h00</div></li>
                    </ul>
                </div>
                <div class="card-flat" style="background:#fffaf4">
                    <h3><?= icon('info', '', 18) ?> Livraison & retrait</h3>
                    <p class="mb-0">Nous livrons dans les principaux quartiers de Butembo. Vous pouvez aussi retirer votre commande au restaurant, sans frais supplémentaires.</p>
                </div>
            </div>

            <div class="card">
                <h2>Envoyer un message</h2>
                <?php if ($erreurs): ?>
                    <div class="alert alert-error mb-2"><div><?= icon('close', '', 16) ?><span><?= e(implode(' ', $erreurs)) ?></span></div></div>
                <?php endif; ?>
                <?php if ($envoye): ?>
                    <div class="alert alert-success mb-2"><div><?= icon('check', '', 16) ?><span>Message envoyé avec succès.</span></div></div>
                <?php endif; ?>
                <form method="post" action="<?= e(BASE_URL) ?>contact.php" class="form-grid">
                    <?= csrf_field() ?>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="field-label required" for="nom">Nom complet</label>
                            <input id="nom" name="nom" type="text" required maxlength="120" value="<?= e($values['nom']) ?>">
                        </div>
                        <div class="form-group">
                            <label class="field-label required" for="telephone">Téléphone</label>
                            <input id="telephone" name="telephone" type="tel" required maxlength="30" value="<?= e($values['telephone']) ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="field-label" for="email">Email (facultatif)</label>
                        <input id="email" name="email" type="email" maxlength="150" value="<?= e($values['email']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="field-label required" for="message">Votre message</label>
                        <textarea id="message" name="message" required minlength="10" maxlength="2000" rows="6" placeholder="Bonjour, je souhaiterais…"><?= e($values['message']) ?></textarea>
                    </div>
                    <button class="btn btn-primary" type="submit"><?= icon('mail', '', 17) ?> Envoyer le message</button>
                </form>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
