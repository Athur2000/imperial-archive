<?php

declare(strict_types=1);

$host = getenv('DB_HOST');
$port = getenv('DB_PORT');
$name = getenv('DB_NAME');
$user = getenv('DB_USER');
$password = getenv('DB_PASSWORD');
$isLocalRequest = PHP_SAPI === 'cli'
    || in_array($_SERVER['SERVER_NAME'] ?? '', ['127.0.0.1', 'localhost'], true);

$defaults = [
    'host' => is_string($host) ? trim($host) : ($isLocalRequest ? '127.0.0.1' : 'sql205.infinityfree.com'),
    'port' => is_string($port) ? trim($port) : '3306',
    'name' => is_string($name) ? trim($name) : ($isLocalRequest ? 'imperial_archives' : 'if0_43682545_imperial_archives'),
    'user' => is_string($user) ? trim($user) : ($isLocalRequest ? 'root' : 'if0_43682545'),
    'password' => is_string($password) ? $password : ($isLocalRequest ? '' : ''),
    'charset' => 'utf8mb4',
];

$localConfigPath = __DIR__ . '/database.local.php';
if (is_file($localConfigPath)) {
    $localConfig = require $localConfigPath;
    if (is_array($localConfig)) {
        $defaults = array_replace($defaults, $localConfig);
    }
}

return $defaults;
