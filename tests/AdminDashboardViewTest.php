<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/config/app.php';
require BASE_PATH . '/app/Core/Session.php';
require BASE_PATH . '/app/Core/View.php';
require BASE_PATH . '/app/Core/Auth.php';
require BASE_PATH . '/app/Core/Csrf.php';

Session::start();
ob_start();
View::render('admin/dashboard', [
    'campaigns' => [],
    'selectedCampaign' => null,
    'stats' => null,
    'activity' => [],
    'rolls' => [],
], null);
$html = ob_get_clean();

if (!str_contains($html, 'Imperial Command Center') || !str_contains($html, 'Cadastrar uma nova mesa')) {
    throw new RuntimeException('The empty command center view did not render as expected.');
}

$selectedCampaignHtml = null;
ob_start();
View::render('admin/dashboard', [
    'campaigns' => [['id' => 7, 'name' => 'Mesa teste', 'status' => 'active', 'player_count' => 1]],
    'selectedCampaign' => [
        'id' => 7,
        'name' => 'Mesa teste',
        'status' => 'active',
        'description' => 'Descrição de teste',
    ],
    'stats' => [
        'player_count' => 1,
        'active_characters' => 2,
        'injured_characters' => 1,
        'missing_characters' => 0,
        'dead_characters' => 0,
        'active_missions' => 1,
        'completed_missions' => 0,
        'next_session' => null,
    ],
    'activity' => [],
    'rolls' => [],
], null);
$selectedCampaignHtml = ob_get_clean();
if (!str_contains($selectedCampaignHtml, 'Mesa teste') || !str_contains($selectedCampaignHtml, 'Operações em andamento')) {
    throw new RuntimeException('The selected campaign dashboard did not render as expected.');
}

echo "AdminDashboardViewTest: OK\n";
