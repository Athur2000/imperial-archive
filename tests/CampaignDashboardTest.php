<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/Database.php';
require BASE_PATH . '/app/Models/Campaign.php';

$db = Database::connection();
$gameMasterId = (int) $db->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn();
if ($gameMasterId < 1) {
    throw new RuntimeException('Create a user before running this integration test.');
}

$db->beginTransaction();
try {
    $model = new Campaign();
    $campaignId = $model->create('Dashboard test mesa', 'Temporary test record', $gameMasterId);
    $db->prepare('INSERT INTO campaign_players (campaign_id, user_id) VALUES (:campaign_id, :user_id)')
        ->execute(['campaign_id' => $campaignId, 'user_id' => $gameMasterId]);
    $db->prepare(
        'INSERT INTO characters (user_id, campaign_id, name, status)
         VALUES (:user_id, :campaign_id, "Test character", "injured")'
    )->execute(['user_id' => $gameMasterId, 'campaign_id' => $campaignId]);
    $db->prepare(
        'INSERT INTO missions (campaign_id, name, status, visibility)
         VALUES (:campaign_id, "Test operation", "active", "gm")'
    )->execute(['campaign_id' => $campaignId]);
    $sessionDate = (new DateTimeImmutable('+2 days'))->format('Y-m-d');
    $db->prepare(
        'INSERT INTO sessions (campaign_id, title, session_date, summary)
         VALUES (:campaign_id, "Test session", :session_date, "Session summary")'
    )->execute(['campaign_id' => $campaignId, 'session_date' => $sessionDate]);
    $sessionId = (int) $db->lastInsertId();
    $db->prepare(
        'INSERT INTO session_logs (session_id, log_type, description, is_secret)
         VALUES (:session_id, "event", "Test event", TRUE)'
    )->execute(['session_id' => $sessionId]);
    $db->prepare(
        'INSERT INTO dice_rolls
         (user_id, campaign_id, expression, dice_type, dice_count, individual_results, total)
         VALUES (:user_id, :campaign_id, "1d20", "d20", 1, "[12]", 12)'
    )->execute(['user_id' => $gameMasterId, 'campaign_id' => $campaignId]);

    $managed = $model->findManaged($campaignId, $gameMasterId, false);
    $stats = $model->dashboardStats($campaignId);
    $activity = $model->recentActivity($campaignId);
    $rolls = $model->recentRolls($campaignId);

    if (
        $managed === null
        || (int) $stats['player_count'] !== 1
        || (int) $stats['injured_characters'] !== 1
        || (int) $stats['active_missions'] !== 1
        || $stats['next_session'] !== $sessionDate
        || count($activity) !== 4
        || count($rolls) !== 1
    ) {
        throw new RuntimeException('Campaign dashboard query returned unexpected results.');
    }
    if ($model->findManaged($campaignId, $gameMasterId + 1000000, false) !== null) {
        throw new RuntimeException('A different user was able to resolve this managed campaign.');
    }

    echo "CampaignDashboardTest: OK\n";
} finally {
    $db->rollBack();
}
