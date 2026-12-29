<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/Database.php';
require BASE_PATH . '/app/Models/Campaign.php';
require BASE_PATH . '/app/Models/CampaignCharacter.php';

$db = Database::connection();
$masterId = (int) $db->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn();
$playerRoleId = (int) $db->query('SELECT id FROM roles WHERE name = "player"')->fetchColumn();
if ($masterId < 1 || $playerRoleId < 1) {
    throw new RuntimeException('Seed a master user and the player role before running this test.');
}

$db->beginTransaction();
try {
    $userInsert = $db->prepare(
        'INSERT INTO users (name, email, password_hash, role_id)
         VALUES ("Character limit test", :email, :password_hash, :role_id)'
    );
    $userInsert->execute([
        'email' => 'icc-character-' . bin2hex(random_bytes(8)) . '@example.invalid',
        'password_hash' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
        'role_id' => $playerRoleId,
    ]);
    $playerId = (int) $db->lastInsertId();
    $campaignId = (new Campaign())->create('Character limit test', '', $masterId);
    $db->prepare('INSERT INTO campaign_players (campaign_id, user_id) VALUES (:campaign_id, :user_id)')
        ->execute(['campaign_id' => $campaignId, 'user_id' => $playerId]);

    $model = new CampaignCharacter();
    $characterData = [
        'user_id' => $playerId,
        'faction_id' => null,
        'name' => 'First character',
        'origin' => '',
        'role_name' => '',
        'rank_name' => '',
        'age' => '',
        'backstory' => '',
        'personality' => '',
        'objectives' => '',
        'status' => 'active',
        'wound_points' => 0,
        'corruption_points' => 0,
        'experience_points' => 0,
    ];
    $characterId = $model->create($campaignId, $characterData);
    $character = $model->forPlayerInCampaign($campaignId, $playerId);
    if ($character === null || (int) $character['id'] !== $characterId || $character['approval_status'] !== 'pending') {
        throw new RuntimeException('The player character was not created in pending approval state.');
    }

    try {
        $model->create($campaignId, $characterData);
        throw new RuntimeException('The application allowed a second character for one player in a campaign.');
    } catch (DomainException) {
    }

    $model->setApproval($campaignId, $characterId, 'rejected');
    $characterData['name'] = 'Corrected character';
    if (!$model->updateRejectedPlayerCharacter($campaignId, $characterId, $playerId, $characterData)) {
        throw new RuntimeException('The player could not update a rejected character.');
    }
    $character = $model->forPlayerInCampaign($campaignId, $playerId);
    if ($character['name'] !== 'Corrected character' || $character['approval_status'] !== 'pending') {
        throw new RuntimeException('Character corrections did not return the sheet to pending approval.');
    }

    try {
        $db->prepare(
            'INSERT INTO characters (user_id, campaign_id, name) VALUES (:user_id, :campaign_id, "Direct duplicate")'
        )->execute(['user_id' => $playerId, 'campaign_id' => $campaignId]);
        throw new RuntimeException('The database allowed a duplicate character.');
    } catch (PDOException $exception) {
        if (($exception->errorInfo[1] ?? null) !== 1062) {
            throw $exception;
        }
    }

    echo "CampaignCharacterLimitTest: OK\n";
} finally {
    $db->rollBack();
}
