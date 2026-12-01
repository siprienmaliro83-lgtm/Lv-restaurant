<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Connexion';
$active = 'connexion';
$erreurs = [];
$identifiant = '';

if (current_user() !== null) {
    redirect(is_admin() ? 'admin/dashboard.php' : 'index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $identifiant = post('identifiant', '', 150);
    $motDePasse = isset($_POST['mot_de_passe']) && is_string($_POST['mot_de_passe']) ? $_POST['mot_de_passe'] : '';

    if ($identifiant === '' || $motDePasse === '') {
        $erreurs[] = 'Renseignez votre identifiant et votre mot de passe.';
    } else {
        $stmt = db()->prepare('SELECT * FROM utilisateurs WHERE email = :email OR telephone = :tel LIMIT 1');
        $stmt->execute([':email' => $identifiant, ':tel' => $identifiant]);
        $utilisateur = $stmt->fetch();

        if (!$utilisateur || !password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
            $erreurs[] = 'Identifiant ou mot de passe incorrect.';
        } elseif (!(int)$utilisateur['actif']) {
            $erreurs[] = 'Ce compte a été désactivé. Contactez l’administrateur.';
        } else {
            connecter_utilisateur($utilisateur);

            $redirect = $_SESSION['redirect_after_login'] ?? '';
            unset($_SESSION['redirect_after_login']);
            if (!is_string($redirect) || !preg_match('#^[A-Za-z0-9_./?=&%-]+$#', $redirect)) {
                $redirect = $utilisateur['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php';
            }
            flash_add('success', 'Bon retour parmi nous, ' . $utilisateur['nom'] . ' !');
            redirect($redirect);
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:2.5rem">
    <div class="container auth-layout">
        <div class="card auth-card">
            <span class="hero-kicker"><?= icon('user', '', 15) ?> Espace client</span>
            <h1 class="mt-1">Connexion</h1>
            <p class="muted">Connectez-vous pour commander et suivre vos commandes.</p>

            <?php if ($erreurs): ?>
                <div class="alert alert-error mb-2"><div><?= icon('close', '', 16) ?><span><?= e(implode(' ', $erreurs)) ?></span></div></div>
            <?php endif; ?>

            <form method="post" action="<?= e(BASE_URL) ?>connexion.php" class="form-grid mt-2">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="field-label required" for="identifiant">Email ou téléphone</label>
                    <input id="identifiant" type="text" name="identifiant" required autocomplete="username" maxlength="150" value="<?= e($identifiant) ?>" placeholder="client@lvrestaurant.cd">
                </div>
                <div class="form-group">
                    <label class="field-label required" for="mot_de_passe">Mot de passe</label>
                    <input id="mot_de_passe" type="password" name="mot_de_passe" required autocomplete="current-password" maxlength="255">
                </div>
                <button class="btn btn-primary btn-block" type="submit"><?= icon('logout', '', 17) ?> Se connecter</button>
            </form>

            <div class="card-flat mt-2" style="background:#fffaf4">
                <strong>Compte de démonstration</strong>
                <p class="small mb-0">client@lvrestaurant.cd / client123</p>
            </div>

            <p class="small muted text-center mt-2 mb-0">Pas encore de compte ? <a href="<?= e(BASE_URL) ?>inscription.php"><strong>Inscrivez-vous</strong></a></p>
        </div>

        <div class="auth-art">
            <h1>Une commande, trois clics.</h1>
            <p>Retrouvez vos plats favoris, votre adresse de livraison et tout l’historique de vos commandes en un seul endroit.</p>
            <ul>
                <li><?= icon('check', '', 18) ?> Commande rapide et sécurisée</li>
                <li><?= icon('check', '', 18) ?> Suivi en temps réel de vos plats</li>
                <li><?= icon('check', '', 18) ?> Paiement à la livraison ou au retrait</li>
            </ul>
            <a class="btn btn-light mt-2" href="<?= e(BASE_URL) ?>menu.php">Parcourir le menu</a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
