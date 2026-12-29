<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/config/app.php';
require BASE_PATH . '/app/Core/Database.php';
require BASE_PATH . '/app/Core/Controller.php';
require BASE_PATH . '/app/Services/FactionRoleCatalog.php';
require BASE_PATH . '/app/Models/Campaign.php';
require BASE_PATH . '/app/Models/CampaignCharacter.php';
require BASE_PATH . '/app/Controllers/PlayerController.php';

$db = Database::connection();
$masterId = (int) $db->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn();
$thousandSonsId = null;
$astartesId = null;
foreach ($db->query('SELECT id, name FROM factions') as $faction) {
    if ($faction['name'] === 'Thousand Sons') {
        $thousandSonsId = (int) $faction['id'];
    } elseif ($faction['name'] === 'Adeptus Astartes') {
        $astartesId = (int) $faction['id'];
    }
}
if ($masterId < 1 || $thousandSonsId === null || $astartesId === null) {
    throw new RuntimeException('Seed factions and a master before running this test.');
}

$db->beginTransaction();
try {
    $campaignId = (new Campaign())->create('Faction role validation test', '', $masterId);
    $controller = new PlayerController();
    $validator = new ReflectionMethod(PlayerController::class, 'validatedCharacterFields');
    $fields = [
        'name' => 'Role validation test',
        'origin' => '',
        'rank_name' => '',
        'age' => '',
        'backstory' => '',
        'personality' => '',
        'objectives' => '',
    ];

    $_POST = $fields + [
        'faction_id' => (string) $thousandSonsId,
        'role_name' => 'Dano — Feiticeiro',
    ];
    $valid = $validator->invoke($controller, $campaignId);
    if (!is_array($valid) || $valid['role_name'] !== 'Dano — Feiticeiro') {
        throw new RuntimeException('The matching Thousand Sons role was rejected.');
    }

    $_POST = $fields + [
        'faction_id' => (string) $thousandSonsId,
        'role_name' => 'Suporte — Apotecário',
    ];
    if ($validator->invoke($controller, $campaignId) !== null) {
        throw new RuntimeException('A role belonging to another faction was accepted.');
    }

    $_POST = $fields + [
        'faction_id' => (string) $astartesId,
        'role_name' => 'Suporte — Apotecário',
    ];
    if (!is_array($validator->invoke($controller, $campaignId))) {
        throw new RuntimeException('The matching Adeptus Astartes role was rejected.');
    }

    echo "FactionRoleValidationTest: OK\n";
} finally {
    $_POST = [];
    $db->rollBack();
}
