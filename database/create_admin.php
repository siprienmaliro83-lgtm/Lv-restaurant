<?php
/**
 * Création initiale ou réinitialisation sécurisée du compte administrateur.
 * Usage CLI uniquement :
 *   php database/create_admin.php --nom="Administration LV" --telephone="+243970000001" \
 *        --email="admin@lvrestaurant.cd" --password="NouveauMotDePasse" [--force]
 * Le mot de passe peut aussi venir de LV_ADMIN_PASSWORD.
 * Le mot de passe est hashé avec password_hash() : aucun mot de passe en clair dans la base.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Ce script doit être exécuté en ligne de commande (php database/create_admin.php).\n");
}

function option(string $name, array $argv): string
{
    foreach ($argv as $i => $arg) {
        if (str_starts_with($arg, '--' . $name . '=')) {
            return substr($arg, strlen($name) + 3);
        }
        if ($arg === '--' . $name && isset($argv[$i + 1])) {
            return (string)$argv[$i + 1];
        }
    }
    return '';
}

function demander(string $label, string $valeur, bool $secret = false): string
{
    if ($valeur !== '') {
        return $valeur;
    }
    if ($secret) {
        $env = getenv('LV_ADMIN_PASSWORD');
        if ($env !== false && $env !== '') {
            return (string)$env;
        }
    }
    echo $label . ' : ';
    $ligne = fgets(STDIN);
    return $ligne === false ? '' : trim($ligne);
}

$nom = option('nom', $argv);
$telephone = option('telephone', $argv);
$email = option('email', $argv);
$password = option('password', $argv);
$force = in_array('--force', $argv, true);

echo "=== LV-RESTAURANT : compte administrateur ===\n";
$nom = demander('Nom complet', $nom);
$telephone = demander('Téléphone (ex. +243970000001)', $telephone);
$email = demander('Email (facultatif)', $email);
$password = demander('Mot de passe (6 caractères minimum)', $password, true);

$erreurs = [];
if (mb_strlen($nom) < 2) {
    $erreurs[] = 'Le nom est trop court.';
}
if (!preg_match('/^\+?[0-9][0-9\s\-\.()]{7,24}$/', $telephone)) {
    $erreurs[] = 'Le numéro de téléphone est invalide.';
}
if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    $erreurs[] = 'L’adresse email est invalide.';
}
if (strlen($password) < 6) {
    $erreurs[] = 'Le mot de passe doit contenir au moins 6 caractères.';
}
if ($erreurs) {
    foreach ($erreurs as $erreur) {
        echo "ERREUR : " . $erreur . "\n";
    }
    exit(1);
}

try {
    $stmt = db()->prepare("SELECT id FROM utilisateurs WHERE role = 'admin' ORDER BY id ASC LIMIT 1");
    $stmt->execute();
    $adminId = (int)$stmt->fetchColumn();

    if ($adminId > 0 && !$force) {
        echo "Un administrateur existe déjà (id $adminId).\n";
        echo "Ajoutez --force pour le réinitialiser avec les nouvelles valeurs.\n";
        exit(1);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $emailFinal = $email !== '' ? $email : null;

    if ($adminId > 0) {
        $stmt = db()->prepare("UPDATE utilisateurs SET nom = :nom, telephone = :tel, email = :email,
                               mot_de_passe = :mdp, role = 'admin', actif = 1 WHERE id = :id");
        $stmt->execute([':nom'=>$nom, ':tel'=>$telephone, ':email'=>$emailFinal, ':mdp'=>$hash, ':id'=>$adminId]);
        echo "Compte administrateur id $adminId réinitialisé avec succès.\n";
    } else {
        $stmt = db()->prepare("INSERT INTO utilisateurs (nom, telephone, adresse, email, mot_de_passe, role, actif)
                               VALUES (:nom, :tel, :adresse, :email, :mdp, 'admin', 1)");
        $stmt->execute([
            ':nom'=>$nom, ':tel'=>$telephone, ':adresse'=>'Butembo, RDC',
            ':email'=>$emailFinal, ':mdp'=>$hash,
        ]);
        echo "Compte administrateur créé avec succès (id " . db()->lastInsertId() . ").\n";
    }

    echo "Identifiant de connexion : " . ($emailFinal ?: $telephone) . "\n";
    echo "Le mot de passe a été hashé avant stockage.\n";
} catch (PDOException $e) {
    error_log('Erreur création admin : ' . $e->getMessage());
    echo "ERREUR : impossible de créer le compte (téléphone ou email déjà utilisé ?).\n";
    exit(1);
}
