<?php
/** Connexion PDO à la base MySQL lv_restaurant (identifiants XAMPP par défaut). */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

// Valeurs par défaut XAMPP. En hébergement, définissez les variables d'environnement
// DB_HOST, DB_NAME, DB_USER, DB_PASS (ou modifiez les valeurs ci-dessous).
define('DB_HOST', getenv('DB_HOST') !== false && getenv('DB_HOST') !== '' ? getenv('DB_HOST') : 'localhost');
define('DB_NAME', getenv('DB_NAME') !== false && getenv('DB_NAME') !== '' ? getenv('DB_NAME') : 'lv_restaurant');
define('DB_USER', getenv('DB_USER') !== false && getenv('DB_USER') !== '' ? getenv('DB_USER') : 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    error_log('Erreur de connexion à la base de données : ' . $e->getMessage());
    http_response_code(500);
    echo '<!doctype html><html lang="fr"><meta charset="utf-8">'
        . '<title>Erreur de connexion - LV-RESTAURANT</title>'
        . '<body style="font-family:Segoe UI,Arial,sans-serif;background:#faf5ee;color:#3a2525;padding:60px;text-align:center">'
        . '<h1 style="color:#7b1626">LV-RESTAURANT</h1>'
        . '<h2>La base de données est indisponible</h2>'
        . '<p>Vérifiez que MySQL est démarré dans XAMPP et que la base <strong>lv_restaurant</strong> a bien été importée.</p>'
        . '<p>Voir <code>database/lv_restaurant.sql</code> et <code>logs/php_errors.log</code>.</p>'
        . '</body></html>';
    exit;
}

function db(): PDO
{
    global $pdo;
    return $pdo;
}
