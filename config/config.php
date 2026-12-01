<?php
/** Configuration globale de LV-RESTAURANT. */

declare(strict_types=1);

$root = realpath(dirname(__DIR__));
$docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');

if ($root !== false && $docRoot !== false && strpos($root, $docRoot) === 0) {
    $rel = str_replace('\\', '/', substr($root, strlen($docRoot)));
    $rel = trim($rel, '/');
    define('BASE_URL', $rel === '' ? '/' : '/' . $rel . '/');
} else {
    define('BASE_URL', '/Lv-restaurant/');
}

define('UPLOAD_PATH', dirname(__DIR__) .DIRECTORY_SEPARATOR.'uploads'.DIRECTORY_SEPARATOR);
define('UPLOAD_URL', BASE_URL . 'uploads/');
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024);

$logDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0755, true);
}

date_default_timezone_set('Africa/Kinshasa');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', $logDir . DIRECTORY_SEPARATOR . 'php_errors.log');
error_reporting(E_ALL);
