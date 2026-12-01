<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Inscription';
$active = 'inscription';
$erreurs = [];
$values = ['nom'=>'', 'telephone'=>'', 'email'=>'', 'adresse'=>''];

if (current_user() !== null) {
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $values = [
        'nom' => post('nom', '', 120),
        'telephone' => post('telephone', '', 30),
        'email' => post('email', '', 150),
        'adresse' => post('adresse', '', 255),
    ];
    $motDePasse = isset($_POST['mot_de_passe']) && is_string($_POST['mot_de_passe']) ? $_POST['mot_de_passe'] : '';
    $confirmation = isset($_POST['confirmation']) && is_string($_POST['confirmation']) ? $_POST['confirmation'] : '';

    if (mb_strlen($values['nom']) < 2) $erreurs[] = 'Le nom doit contenir au moins 2 caractères.';
    if (!valider_telephone($values['telephone'])) $erreurs[] = 'Le numéro de téléphone est invalide.';
    if ($values['email'] !== '' && !valider_email($values['email'])) $erreurs[] = 'L’adresse email est invalide.';
    if (mb_strlen($values['adresse']) < 5) $erreurs[] = 'L’adresse doit contenir au moins 5 caractères.';
    if (strlen($motDePasse) < 8) $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    if ($motDePasse !== $confirmation) $erreurs[] = 'Les deux mots de passe ne correspondent pas.';

    if (!$erreurs) {
        try {
            $stmt = db()->prepare('SELECT 1 FROM utilisateurs WHERE telephone = :tel OR email = :email LIMIT 1');
            $stmt->execute([':tel'=>$values['telephone'], ':email'=>$values['email'] !== '' ? $values['email'] : null]);
            if ($stmt->fetchColumn()) {
                $erreurs[] = 'Ce téléphone ou cet email est déjà utilisé.';
            } else {
                $stmt = db()->prepare('INSERT INTO utilisateurs (nom, telephone, adresse, email, mot_de_passe, role, actif)
                                       VALUES (:nom, :tel, :adresse, :email, :mdp, :client, 1)');
                $stmt->execute([
                    ':nom'=>$values['nom'], ':tel'=>$values['telephone'], ':adresse'=>$values['adresse'],
                    ':email'=>$values['email'] !== '' ? $values['email'] : null,
                    ':mdp'=>password_hash($motDePasse, PASSWORD_DEFAULT),
                    ':client'=>'client',
                ]);
                $stmt = db()->prepare('SELECT * FROM utilisateurs WHERE id = :id');
                $stmt->execute([':id'=>db()->lastInsertId()]);
                connecter_utilisateur($stmt->fetch());
                flash_add('success', 'Votre compte a été créé. Bienvenue chez LV-RESTAURANT !');
                redirect('index.php');
            }
        } catch (PDOException $e) {
            error_log('Erreur inscription : ' . $e->getMessage());
            $erreurs[] = 'Impossible de créer le compte. Réessayez plus tard.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:2.5rem">
    <div class="container">
        <div class="card auth-card mx-auto" style="margin-inline:auto">
            <span class="hero-kicker"><?= icon('user', '', 15) ?> Nouveau client</span>
            <h1 class="mt-1">Créer un compte</h1>
            <p class="muted">Quelques informations suffisent pour commencer à commander.</p>

            <?php if ($erreurs): ?>
                <div class="alert alert-error mb-2"><div><?= icon('close', '', 16) ?><span><?= e(implode(' ', $erreurs)) ?></span></div></div>
            <?php endif; ?>

            <form method="post" action="<?= e(BASE_URL) ?>inscription.php" class="form-grid mt-2">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="field-label required" for="nom">Nom complet</label>
                    <input id="nom" name="nom" type="text" required maxlength="120" value="<?= e($values['nom']) ?>">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="field-label required" for="telephone">Téléphone</label>
                        <input id="telephone" name="telephone" type="tel" required maxlength="30" value="<?= e($values['telephone']) ?>" placeholder="+243 97 000 00 00">
                    </div>
                    <div class="form-group">
                        <label class="field-label" for="email">Email (facultatif)</label>
                        <input id="email" name="email" type="email" maxlength="150" value="<?= e($values['email']) ?>" placeholder="vous@exemple.cd">
                    </div>
                </div>
                <div class="form-group">
                    <label class="field-label required" for="adresse">Adresse habituelle</label>
                    <input id="adresse" name="adresse" type="text" required maxlength="255" value="<?= e($values['adresse']) ?>" placeholder="Quartier, avenue, numéro…">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="field-label required" for="mot_de_passe">Mot de passe</label>
                        <input id="mot_de_passe" name="mot_de_passe" type="password" required minlength="8" maxlength="255" autocomplete="new-password">
                        <span class="form-hint">8 caractères minimum.</span>
                    </div>
                    <div class="form-group">
                        <label class="field-label required" for="confirmation">Confirmer le mot de passe</label>
                        <input id="confirmation" name="confirmation" type="password" required maxlength="255" autocomplete="new-password">
                    </div>
                </div>
                <label class="checkbox"><input type="checkbox" required> <span>J’accepte d’utiliser mes informations pour la gestion de mes commandes.</span></label>
                <button class="btn btn-primary btn-block" type="submit"><?= icon('check', '', 17) ?> Créer mon compte</button>
            </form>

            <p class="small muted text-center mt-2 mb-0">Déjà inscrit ? <a href="<?= e(BASE_URL) ?>connexion.php"><strong>Connectez-vous</strong></a></p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
