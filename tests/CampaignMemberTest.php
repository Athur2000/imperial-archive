<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/Database.php';
require BASE_PATH . '/app/Models/Campaign.php';
require BASE_PATH . '/app/Models/CampaignMember.php';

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
         VALUES ("Invite test player", :email, :password_hash, :role_id)'
    );
    $userInsert->execute([
        'email' => 'icc-invite-' . bin2hex(random_bytes(8)) . '@example.invalid',
        'password_hash' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
        'role_id' => $playerRoleId,
    ]);
    $playerId = (int) $db->lastInsertId();
    $campaignId = (new Campaign())->create('Invite test campaign', '', $masterId);
    $model = new CampaignMember();
    $token = $model->invite($campaignId, $masterId);
    if ($model->joinByInvite($token, $playerId) !== $campaignId) {
        throw new RuntimeException('Invite acceptance did not return the correct campaign.');
    }

    $campaigns = $model->campaignsForPlayer($playerId);
    if (count($campaigns) !== 1 || (int) $campaigns[0]['id'] !== $campaignId) {
        throw new RuntimeException('Player campaign listing did not include the joined campaign.');
    }
    try {
        $model->joinByInvite($token, $playerId);
        throw new RuntimeException('A used invite was accepted a second time.');
    } catch (DomainException) {
    }

    $expiredToken = $model->invite($campaignId, $masterId);
    $db->prepare('UPDATE campaign_invites SET expires_at = DATE_SUB(NOW(), INTERVAL 1 DAY) WHERE token_hash = :hash')
        ->execute(['hash' => hash('sha256', $expiredToken)]);
    try {
        $model->joinByInvite($expiredToken, $playerId);
        throw new RuntimeException('An expired invite was accepted.');
    } catch (DomainException) {
    }

    echo "CampaignMemberTest: OK\n";
} finally {
    $db->rollBack();
}
