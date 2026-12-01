<?php
require_once __DIR__ . '/includes/bootstrap.php';

require_login();

$pageTitle = 'Mon profil';
$active = 'profil';
$user = current_user();
$erreurs = [];
$success = false;

$stmt = db()->prepare('SELECT * FROM utilisateurs WHERE id = :id LIMIT 1');
$stmt->execute([':id'=>(int)$user['id']]);
$utilisateur = $stmt->fetch();

$values = [
    'nom' => $utilisateur['nom'] ?? '',
    'telephone' => $utilisateur['telephone'] ?? '',
    'email' => $utilisateur['email'] ?? '',
    'adresse' => $utilisateur['adresse'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $values = [
        'nom' => post('nom', '', 120),
        'telephone' => post('telephone', '', 30),
        'email' => post('email', '', 150),
        'adresse' => post('adresse', '', 255),
    ];
    $nouveau = isset($_POST['nouveau_mot_de_passe']) && is_string($_POST['nouveau_mot_de_passe']) ? $_POST['nouveau_mot_de_passe'] : '';
    $confirmation = isset($_POST['confirmation']) && is_string($_POST['confirmation']) ? $_POST['confirmation'] : '';

    if (mb_strlen($values['nom']) < 2) $erreurs[] = 'Le nom est invalide.';
    if (!valider_telephone($values['telephone'])) $erreurs[] = 'Le téléphone est invalide.';
    if (!valider_email($values['email'])) $erreurs[] = 'L’email est invalide.';
    if (mb_strlen($values['adresse']) < 5) $erreurs[] = 'L’adresse est trop courte.';
    if ($nouveau !== '' && strlen($nouveau) < 8) $erreurs[] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
    if ($nouveau !== $confirmation) $erreurs[] = 'Les deux mots de passe ne correspondent pas.';

    if (!$erreurs) {
        try {
            $stmt = db()->prepare('SELECT 1 FROM utilisateurs WHERE (telephone = :tel OR email = :email) AND id <> :id LIMIT 1');
            $stmt->execute([':tel'=>$values['telephone'], ':email'=>$values['email'] !== '' ? $values['email'] : null, ':id'=>(int)$user['id']]);
            if ($stmt->fetchColumn()) {
                $erreurs[] = 'Ce téléphone ou cet email est déjà utilisé par un autre compte.';
            } else {
                if ($nouveau !== '') {
                    $stmt = db()->prepare('UPDATE utilisateurs SET nom=:nom, telephone=:tel, email=:email, adresse=:adresse, mot_de_passe=:mdp WHERE id=:id');
                    $stmt->execute([
                        ':nom'=>$values['nom'], ':tel'=>$values['telephone'], ':email'=>$values['email'] !== '' ? $values['email'] : null,
                        ':adresse'=>$values['adresse'], ':mdp'=>password_hash($nouveau, PASSWORD_DEFAULT), ':id'=>(int)$user['id'],
                    ]);
                } else {
                    $stmt = db()->prepare('UPDATE utilisateurs SET nom=:nom, telephone=:tel, email=:email, adresse=:adresse WHERE id=:id');
                    $stmt->execute([
                        ':nom'=>$values['nom'], ':tel'=>$values['telephone'], ':email'=>$values['email'] !== '' ? $values['email'] : null,
                        ':adresse'=>$values['adresse'], ':id'=>(int)$user['id'],
                    ]);
                }
                connecter_utilisateur(array_merge($utilisateur ?: [], $values));
                flash_add('success', 'Votre profil a été mis à jour.');
                $success = true;
            }
        } catch (PDOException $e) {
            error_log('Erreur profil : ' . $e->getMessage());
            $erreurs[] = 'Impossible d’enregistrer les modifications.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:2.5rem">
    <div class="container" style="max-width:820px">
        <div class="section-head">
            <div>
                <span class="hero-kicker"><?= icon('user', '', 15) ?> Mon compte</span>
                <h1 class="section-title">Mon profil</h1>
                <p>Modifiez vos coordonnées pour accélérer vos prochaines commandes.</p>
            </div>
            <a class="btn btn-outline btn-sm" href="<?= e(BASE_URL) ?>historique.php">Mes commandes</a>
        </div>

        <?php if ($erreurs): ?>
            <div class="alert alert-error mb-2"><div><?= icon('close', '', 16) ?><span><?= e(implode(' ', $erreurs)) ?></span></div></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success mb-2"><div><?= icon('check', '', 16) ?><span>Modifications enregistrées.</span></div></div>
        <?php endif; ?>

        <div class="card">
            <form method="post" action="<?= e(BASE_URL) ?>profil.php" class="form-grid">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="field-label required" for="nom">Nom complet</label>
                    <input id="nom" name="nom" type="text" required maxlength="120" value="<?= e($values['nom']) ?>">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="field-label required" for="telephone">Téléphone</label>
                        <input id="telephone" name="telephone" type="tel" required maxlength="30" value="<?= e($values['telephone']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="field-label" for="email">Email</label>
                        <input id="email" name="email" type="email" maxlength="150" value="<?= e($values['email']) ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="field-label required" for="adresse">Adresse</label>
                    <input id="adresse" name="adresse" type="text" required maxlength="255" value="<?= e($values['adresse']) ?>">
                </div>

                <hr style="border:0;border-top:1px solid var(--line);margin:.5rem 0">
                <h3>Changer le mot de passe</h3>
                <p class="small muted mb-0">Laissez vide pour conserver votre mot de passe actuel.</p>
                <div class="form-row">
                    <div class="form-group">
                        <label class="field-label" for="nouveau_mot_de_passe">Nouveau mot de passe</label>
                        <input id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" type="password" minlength="8" maxlength="255" autocomplete="new-password">
                    </div>
                    <div class="form-group">
                        <label class="field-label" for="confirmation">Confirmation</label>
                        <input id="confirmation" name="confirmation" type="password" maxlength="255" autocomplete="new-password">
                    </div>
                </div>
                <button class="btn btn-primary" type="submit"><?= icon('check', '', 17) ?> Enregistrer</button>
            </form>
        </div>

        <div class="card-flat mt-2" style="background:#fffaf4">
            <p class="mb-0"><strong>Membre depuis le :</strong> <?= e(date_fr($utilisateur['date_inscription'] ?? date('Y-m-d H:i:s'))) ?></p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
