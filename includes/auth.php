<?php
/** Gestion des sessions, de l'authentification et des rôles. */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function current_user(): ?array
{
    if (isset($_SESSION['utilisateur']) && is_array($_SESSION['utilisateur'])) {
        return $_SESSION['utilisateur'];
    }
    return null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && ($user['role'] ?? '') === 'admin';
}

function connecter_utilisateur(array $utilisateur): void
{
    session_regenerate_id(true);
    $_SESSION['utilisateur'] = [
        'id'        => (int)$utilisateur['id'],
        'nom'       => (string)$utilisateur['nom'],
        'telephone' => (string)$utilisateur['telephone'],
        'email'     => (string)($utilisateur['email'] ?? ''),
        'adresse'   => (string)($utilisateur['adresse'] ?? ''),
        'role'      => (string)$utilisateur['role'],
    ];
}

function deconnecter_utilisateur(): void
{
    $_SESSION['utilisateur'] = null;
    unset($_SESSION['utilisateur']);
}

function require_login(string $redirect = 'connexion.php'): void
{
    if (current_user() === null) {
        $_SESSION['redirect_after_login'] = $redirect;
        redirect('connexion.php');
    }
}

function require_admin(): void
{
    if (!is_admin()) {
        if (current_user() !== null) {
            flash_add('error', 'Cet espace est réservé à l’administrateur.');
        }
        redirect('admin/connexion.php');
    }
}
