<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/config/app.php';
require BASE_PATH . '/app/Core/Session.php';
require BASE_PATH . '/app/Core/View.php';
require BASE_PATH . '/app/Core/Auth.php';
require BASE_PATH . '/app/Core/Csrf.php';
require BASE_PATH . '/app/Services/FactionRoleCatalog.php';
require BASE_PATH . '/app/Services/PortraitUploadService.php';

Session::start();
set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

$campaign = ['id' => 7, 'name' => 'View smoke test', 'status' => 'active', 'description' => ''];
$modules = [
    'admin/characters' => ['characters' => [], 'players' => [], 'factions' => [], 'filters' => ['search' => '', 'status' => '', 'approval' => '']],
    'admin/missions' => ['missions' => [], 'factions' => [], 'npcs' => [], 'characters' => []],
    'admin/npcs' => ['npcs' => [], 'factions' => []],
    'admin/inventory' => ['items' => [], 'characters' => [], 'inventory' => [], 'history' => []],
    'admin/records' => ['records' => [], 'sessions' => [], 'logs' => []],
    'admin/sessions' => ['sessions' => [], 'logs' => []],
    'admin/secrets' => ['records' => [], 'players' => [], 'messages' => []],
    'admin/players' => ['players' => []],
    'admin/settings' => [
        'settings' => ['allowed_factions' => [], 'editable_fields' => []],
        'factions' => [['id' => 11, 'name' => 'Thousand Sons']],
    ],
    'admin/dice' => ['history' => []],
];

foreach ($modules as $view => $data) {
    ob_start();
    View::render($view, $data + ['selectedCampaign' => $campaign, 'activeModule' => 'overview'], 'command-center');
    $html = ob_get_clean();
    if (!is_string($html) || $html === '') {
        throw new RuntimeException('Command Center view did not render: ' . $view);
    }
    if ($view === 'admin/settings' && str_contains($html, 'vital_dice')) {
        throw new RuntimeException('The master settings view still renders automatic vital dice configuration.');
    }
    if ($view === 'admin/characters'
        && (str_contains($html, 'Criar ficha de personagem')
            || str_contains($html, '/admin/characters/create'))) {
        throw new RuntimeException('The master character creation option is still rendered.');
    }
    if ($view === 'admin/players'
        && (str_contains($html, 'Criar usuário')
            || str_contains($html, '/admin/players/create-user'))) {
        throw new RuntimeException('The master user creation option is still rendered.');
    }
    if ($view === 'admin/players'
        && (str_contains($html, 'expira em 7 dias')
            || str_contains($html, 'Gerar código'))) {
        throw new RuntimeException('The invite panel is still showing extra invitation text.');
    }
    if ($view === 'admin/dice'
        && (!str_contains($html, 'Zerar histórico')
            || !str_contains($html, '/roll/clear'))) {
        throw new RuntimeException('The dice terminal did not render the clear-history button.');
    }
}

ob_start();
View::render('admin/secrets', [
    'records' => [],
    'players' => [['id' => 12, 'name' => '<Jogador>']],
    'messages' => [],
    'selectedCampaign' => $campaign,
]);
$secretsHtml = ob_get_clean();
if (!is_string($secretsHtml)
    || !str_contains($secretsHtml, '/admin/secrets/message')
    || !str_contains($secretsHtml, '&lt;Jogador&gt;')) {
    throw new RuntimeException('The master secret-message form did not render or escape its recipient.');
}

ob_start();
View::render('player/dashboard', [
    'campaigns' => [],
    'charactersByCampaign' => [],
]);
$playerHtml = ob_get_clean();
if (!is_string($playerHtml) || !str_contains($playerHtml, 'Minhas campanhas')) {
    throw new RuntimeException('Player dashboard did not render.');
}

$playerCampaign = [
    'id' => 7,
    'name' => 'Player campaign test',
    'description' => '',
    'game_master_name' => 'Test master',
];
ob_start();
View::render('player/campaign', [
    'campaign' => $playerCampaign,
    'character' => null,
    'factions' => [],
]);
$newCharacterHtml = ob_get_clean();
if (!is_string($newCharacterHtml) || !str_contains($newCharacterHtml, 'Crie seu personagem')) {
    throw new RuntimeException('The player campaign did not show the required character form.');
}
if (!str_contains($newCharacterHtml, 'Mensagens do mestre')) {
    throw new RuntimeException('The player campaign did not render its private-message inbox.');
}
if (!str_contains($newCharacterHtml, 'name="portrait"')
    || !str_contains($newCharacterHtml, 'Foto do personagem (opcional)')
    || !str_contains($newCharacterHtml, 'enctype="multipart/form-data"')) {
    throw new RuntimeException('The player character form did not render the optional portrait upload.');
}

$thousandSonsRoles = FactionRoleCatalog::forFaction('Thousand Sons');
ob_start();
View::render('player/campaign', [
    'campaign' => $playerCampaign,
    'character' => null,
    'factions' => [[
        'id' => 11,
        'name' => 'Thousand Sons',
        'roles' => $thousandSonsRoles,
    ]],
]);
$factionRoleHtml = ob_get_clean();
if (!is_string($factionRoleHtml)
    || !str_contains($factionRoleHtml, 'data-faction-role-form')
    || !str_contains($factionRoleHtml, 'Dano — Feiticeiro')
    || !str_contains($factionRoleHtml, 'data-faction-select')
    || !str_contains($factionRoleHtml, 'data-role-select')) {
    throw new RuntimeException('Faction-specific class options did not render for the player.');
}

ob_start();
View::render('player/campaign', [
    'campaign' => $playerCampaign,
    'character' => [
        'id' => 4,
        'name' => 'Pending vitals',
        'status' => 'active',
        'approval_status' => 'pending',
        'faction_id' => 11,
        'faction_name' => 'Thousand Sons',
        'origin' => '',
        'role_name' => 'Dano — Feiticeiro',
        'rank_name' => '',
        'age' => '',
        'backstory' => '',
        'personality' => '',
        'objectives' => '',
        'wound_points' => 0,
        'corruption_points' => 0,
        'experience_points' => 0,
        'life_current' => 9,
        'life_max' => 9,
        'vigor_current' => 5,
        'vigor_max' => 5,
    ],
    'factions' => [],
    'secretMessages' => [[
        'title' => 'Mensagem reservada',
        'content' => 'Encontre-me ao anoitecer.',
        'created_at' => '2026-12-11 12:00:00',
    ]],
]);
$vitalsHtml = ob_get_clean();
if (!is_string($vitalsHtml)
    || !str_contains($vitalsHtml, '9/9')
    || !str_contains($vitalsHtml, '5/5')
    || str_contains($vitalsHtml, 'Rolar novamente Vida')
    || str_contains($vitalsHtml, 'Rolar novamente Vigor')
    || !str_contains($vitalsHtml, 'Mensagem reservada')
    || !str_contains($vitalsHtml, 'Encontre-me ao anoitecer.')) {
    throw new RuntimeException('The player sheet did not render current/max vitals and pending reroll actions.');
}

ob_start();
View::render('player/campaign', [
    'campaign' => $playerCampaign,
    'character' => [
        'id' => 3,
        'name' => 'Rejected character',
        'status' => 'active',
        'approval_status' => 'rejected',
        'faction_id' => null,
        'faction_name' => null,
        'origin' => '',
        'role_name' => '',
        'rank_name' => '',
        'age' => '',
        'backstory' => '',
        'personality' => '',
        'objectives' => '',
        'wound_points' => 0,
        'corruption_points' => 0,
        'experience_points' => 0,
    ],
    'factions' => [],
]);
$rejectedCharacterHtml = ob_get_clean();
if (!is_string($rejectedCharacterHtml)
    || !str_contains($rejectedCharacterHtml, 'Corrigir e reenviar ficha')
    || str_contains($rejectedCharacterHtml, 'Entrar na mesa e rolar dados')) {
    throw new RuntimeException('Rejected character retry or play restriction did not render.');
}

restore_error_handler();
echo "AdminModuleViewsTest: OK\n";
