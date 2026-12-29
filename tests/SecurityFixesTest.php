<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$auth = file_get_contents($root . '/app/Controllers/AuthController.php');
$registerView = file_get_contents($root . '/app/Views/auth/register.php');
$session = file_get_contents($root . '/app/Core/Session.php');
$campaign = file_get_contents($root . '/app/Models/Campaign.php');
$routes = file_get_contents($root . '/routes/web.php');
$settings = file_get_contents($root . '/app/Views/admin/settings.php');
$databaseConfig = file_get_contents($root . '/config/database.php');
$index = file_get_contents($root . '/index.php');
$factionView = file_get_contents($root . '/app/Views/factions/show.php');
$css = file_get_contents($root . '/assets/css/app.css');

$checks = [
    'public registration creates only players' =>
        str_contains((string) $auth, "\$roleName = 'player';")
        && !str_contains((string) $auth, "\$emailDomain === 'mestre.com'")
        && !str_contains((string) $registerView, '@mestre.com'),
    'login keeps the original password and session flow' =>
        str_contains((string) $auth, 'password_verify')
        && str_contains((string) $session, 'session_regenerate_id')
        && !str_contains((string) $session, 'login_attempt_'),
    'public campaigns are filtered' =>
        str_contains((string) $campaign, 'WHERE c.status = "active"')
        && str_contains((string) $campaign, "\$privacy !== 'private'"),
    'campaign deletion route and confirmation exist' =>
        str_contains((string) $routes, '/admin/campaign/delete')
        && str_contains((string) $settings, 'delete_confirmation')
        && str_contains((string) $settings, 'Excluir mesa'),
    'database password is not hardcoded' =>
        str_contains((string) $databaseConfig, "'password' => is_string(\$password)")
        && !str_contains((string) $databaseConfig, 'oZIV2THHgvmCjGz'),
    'security response headers are centralized' =>
        str_contains((string) $index, 'X-Content-Type-Options')
        && str_contains((string) $index, 'Content-Security-Policy')
        && str_contains((string) $index, 'Strict-Transport-Security'),
    'inquisition detail framing is corrected' =>
        str_contains((string) $factionView, 'portrait-inquisition-detail')
        && str_contains((string) $css, 'object-position: center 28%'),
];

foreach ($checks as $name => $passed) {
    if (!$passed) {
        throw new RuntimeException('SecurityFixesTest: FAILED - ' . $name);
    }
}

echo "SecurityFixesTest: OK\n";
