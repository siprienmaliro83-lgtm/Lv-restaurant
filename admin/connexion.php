<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$pageTitle = 'Connexion administrateur';
$active = 'connexion';
$erreurs = [];
$identifiant = '';

if (is_admin()) {
    redirect('admin/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $identifiant = post('identifiant', '', 150);
    $motDePasse = isset($_POST['mot_de_passe']) && is_string($_POST['mot_de_passe']) ? $_POST['mot_de_passe'] : '';

    if ($identifiant === '' || $motDePasse === '') {
        $erreurs[] = 'Renseignez vos identifiants.';
    } else {
        $stmt = db()->prepare('SELECT * FROM utilisateurs WHERE email = :email OR telephone = :tel LIMIT 1');
        $stmt->execute([':email' => $identifiant, ':tel' => $identifiant]);
        $utilisateur = $stmt->fetch();

        if (!$utilisateur || !password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
            $erreurs[] = 'Identifiant ou mot de passe incorrect.';
        } elseif ($utilisateur['role'] !== 'admin') {
            $erreurs[] = 'Cet espace est réservé à l’administrateur.';
        } elseif (!(int)$utilisateur['actif']) {
            $erreurs[] = 'Ce compte administrateur est désactivé.';
        } else {
            connecter_utilisateur($utilisateur);
            flash_add('success', 'Bienvenue dans l’espace d’administration.');
            redirect('admin/dashboard.php');
        }
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<section class="section" style="padding-top:2.5rem">
    <div class="container">
        <div class="card auth-card mx-auto" style="margin-inline:auto">
            <span class="hero-kicker"><?= icon('shield', '', 15) ?> Accès protégé</span>
            <h1 class="mt-1">Administration</h1>
            <p class="muted">Connectez-vous avec un compte administrateur pour gérer le restaurant.</p>

            <?php if ($erreurs): ?>
                <div class="alert alert-error mb-2"><div><?= icon('close', '', 16) ?><span><?= e(implode(' ', $erreurs)) ?></span></div></div>
            <?php endif; ?>

            <form method="post" action="<?= e(BASE_URL) ?>admin/connexion.php" class="form-grid mt-2">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="field-label required" for="identifiant">Email ou téléphone</label>
                    <input id="identifiant" name="identifiant" type="text" required maxlength="150" value="<?= e($identifiant) ?>" placeholder="admin@lvrestaurant.cd">
                </div>
                <div class="form-group">
                    <label class="field-label required" for="mot_de_passe">Mot de passe</label>
                    <input id="mot_de_passe" name="mot_de_passe" type="password" required maxlength="255">
                </div>
                <button class="btn btn-primary btn-block" type="submit"><?= icon('logout', '', 17) ?> Se connecter</button>
            </form>

            <div class="card-flat mt-2" style="background:#fffaf4">
                <strong>Compte de démonstration</strong>
                <p class="small mb-0">admin@lvrestaurant.cd / admin123</p>
            </div>
            <p class="small text-center mt-2 mb-0"><a href="<?= e(BASE_URL) ?>index.php">← Retour au site</a></p>
        </div>
    </div>
</section>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
