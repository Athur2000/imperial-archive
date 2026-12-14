<?php

declare(strict_types=1);

final class CampaignRecord
{
    public function records(int $campaignId, bool $secretsOnly = false): array
    {
        $sql = 'SELECT cr.*, u.name AS author_name FROM campaign_records cr
                JOIN users u ON u.id = cr.created_by
                WHERE cr.campaign_id = :campaign_id';
        if ($secretsOnly) {
            $sql .= ' AND cr.visibility = "gm"';
        }
        $sql .= ' ORDER BY cr.created_at DESC';
        $statement = Database::connection()->prepare($sql);
        $statement->execute(['campaign_id' => $campaignId]);
        return $statement->fetchAll();
    }

    public function create(int $campaignId, int $userId, array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO campaign_records (campaign_id, created_by, title, category, content, visibility, attachment_path)
             VALUES (:campaign_id, :created_by, :title, :category, :content, :visibility, :attachment_path)'
        );
        $statement->execute([
            'campaign_id' => $campaignId,
            'created_by' => $userId,
            'title' => $data['title'],
            'category' => $data['category'],
            'content' => $data['content'],
            'visibility' => $data['visibility'],
            'attachment_path' => $data['attachment_path'] ?? null,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function attachment(int $campaignId, int $recordId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, title, attachment_path FROM campaign_records
             WHERE id = :record_id AND campaign_id = :campaign_id AND attachment_path IS NOT NULL'
        );
        $statement->execute(['record_id' => $recordId, 'campaign_id' => $campaignId]);
        $record = $statement->fetch();
        return $record ?: null;
    }

    public function sessions(int $campaignId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM sessions WHERE campaign_id = :campaign_id ORDER BY session_date DESC, created_at DESC'
        );
        $statement->execute(['campaign_id' => $campaignId]);
        return $statement->fetchAll();
    }

    public function createSession(int $campaignId, string $title, ?string $date, string $summary): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO sessions (campaign_id, title, session_date, summary)
             VALUES (:campaign_id, :title, :session_date, :summary)'
        );
        $statement->execute([
            'campaign_id' => $campaignId,
            'title' => $title,
            'session_date' => $date,
            'summary' => $summary,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function addSessionLog(int $campaignId, int $sessionId, int $userId, string $type, string $description, string $visibility): void
    {
        $check = Database::connection()->prepare(
            'SELECT id FROM sessions WHERE id = :session_id AND campaign_id = :campaign_id'
        );
        $check->execute(['session_id' => $sessionId, 'campaign_id' => $campaignId]);
        if (!$check->fetchColumn()) {
            throw new DomainException('A sessão não pertence a esta mesa.');
        }
        $statement = Database::connection()->prepare(
            'INSERT INTO session_logs (session_id, log_type, description, is_secret, visibility)
             VALUES (:session_id, :log_type, :description, :is_secret, :visibility)'
        );
        $statement->execute([
            'session_id' => $sessionId,
            'log_type' => $type,
            'description' => $description,
            'is_secret' => $visibility === 'gm',
            'visibility' => $visibility,
        ]);
    }

    public function sessionLogs(int $campaignId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT sl.*, s.title AS session_title FROM session_logs sl
             JOIN sessions s ON s.id = sl.session_id
             WHERE s.campaign_id = :campaign_id ORDER BY sl.created_at DESC'
        );
        $statement->execute(['campaign_id' => $campaignId]);
        return $statement->fetchAll();
    }
}
