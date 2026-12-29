<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/Database.php';
require BASE_PATH . '/app/Models/Campaign.php';
require BASE_PATH . '/app/Models/CampaignSecretMessage.php';

$db = Database::connection();
$masterId = (int) $db->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn();
$playerRoleId = (int) $db->query('SELECT id FROM roles WHERE name = "player"')->fetchColumn();
if ($masterId < 1 || $playerRoleId < 1) {
    throw new RuntimeException('Seed a master user and the player role before running this test.');
}

$db->beginTransaction();
try {
    $createPlayer = static function (string $name) use ($db, $playerRoleId): int {
        $statement = $db->prepare(
            'INSERT INTO users (name, email, password_hash, role_id)
             VALUES (:name, :email, :password_hash, :role_id)'
        );
        $statement->execute([
            'name' => $name,
            'email' => 'icc-secret-' . bin2hex(random_bytes(8)) . '@example.invalid',
            'password_hash' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
            'role_id' => $playerRoleId,
        ]);
        return (int) $db->lastInsertId();
    };

    $recipientId = $createPlayer('Secret message recipient');
    $otherPlayerId = $createPlayer('Other campaign player');
    $unrelatedPlayerId = $createPlayer('Unrelated player');
    $campaignModel = new Campaign();
    $campaignId = $campaignModel->create('Secret message test', '', $masterId);
    $otherCampaignId = $campaignModel->create('Other secret campaign', '', $masterId);
    $membership = $db->prepare(
        'INSERT INTO campaign_players (campaign_id, user_id) VALUES (:campaign_id, :user_id)'
    );
    foreach ([$recipientId, $otherPlayerId] as $userId) {
        $membership->execute(['campaign_id' => $campaignId, 'user_id' => $userId]);
    }
    $membership->execute(['campaign_id' => $otherCampaignId, 'user_id' => $recipientId]);

    $model = new CampaignSecretMessage();
    $model->create($campaignId, $masterId, $recipientId, 'Aviso reservado', 'Encontre-me no arsenal.');

    $received = $model->receivedForPlayer($campaignId, $recipientId);
    if (count($received) !== 1 || $received[0]['title'] !== 'Aviso reservado') {
        throw new RuntimeException('The intended player did not receive the campaign message.');
    }
    if ($model->receivedForPlayer($campaignId, $otherPlayerId) !== []
        || $model->receivedForPlayer($otherCampaignId, $recipientId) !== []) {
        throw new RuntimeException('A secret message leaked to another player or campaign.');
    }

    $sent = $model->sentInCampaign($campaignId);
    if (count($sent) !== 1 || (int) $sent[0]['recipient_id'] !== $recipientId) {
        throw new RuntimeException('The campaign master could not see the sent-message record.');
    }

    try {
        $model->create($campaignId, $masterId, $unrelatedPlayerId, 'Invalid recipient', 'Not in this campaign.');
        throw new RuntimeException('A message was sent to someone outside the campaign.');
    } catch (DomainException) {
    }

    echo "CampaignSecretMessageTest: OK\n";
} finally {
    $db->rollBack();
}
