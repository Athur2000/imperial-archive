<?php

declare(strict_types=1);

date_default_timezone_set('America/Sao_Paulo');

const APP_NAME = 'Imperial Archives';
$appBase = getenv('APP_BASE');
if (!is_string($appBase) || trim($appBase) === '') {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
    $scriptDirectory = rtrim(str_replace('/index.php', '', $scriptName), '/');
    $appBase = $scriptDirectory === '' ? '' : $scriptDirectory;
}

$appUrl = getenv('APP_URL');
if (!is_string($appUrl) || trim($appUrl) === '') {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $appUrl = $scheme . '://' . $host . $appBase;
}
$appDebug = getenv('APP_DEBUG');
define('APP_BASE', $appBase);
define('APP_URL', $appUrl);
define('APP_DEBUG', $appDebug === '1');

error_reporting(APP_DEBUG ? E_ALL : 0);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
