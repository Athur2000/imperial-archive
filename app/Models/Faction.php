<?php

declare(strict_types=1);

final class Faction
{
    public function all(?string $category = null): array
    {
        $sql = 'SELECT * FROM factions';
        $params = [];
        if ($category !== null) {
            $sql .= ' WHERE category = :category';
            $params['category'] = $category;
        }
        $sql .= ' ORDER BY category, name';
        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = Database::connection()->prepare('SELECT * FROM factions WHERE id = :id');
        $statement->execute(['id' => $id]);
        $faction = $statement->fetch();
        return $faction ?: null;
    }

    public function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO factions
             (name, category, description, history, ideology, abilities, specialties, equipment, strengths, limitations, image_path, status)
             VALUES
             (:name, :category, :description, :history, :ideology, :abilities, :specialties, :equipment, :strengths, :limitations, :image_path, :status)'
        );
        $statement->execute([
            'name' => trim($data['name']),
            'category' => $data['category'],
            'description' => trim($data['description']),
            'history' => trim($data['history'] ?? ''),
            'ideology' => trim($data['ideology'] ?? ''),
            'abilities' => trim($data['abilities'] ?? ''),
            'specialties' => trim($data['specialties'] ?? ''),
            'equipment' => trim($data['equipment'] ?? ''),
            'strengths' => trim($data['strengths'] ?? ''),
            'limitations' => trim($data['limitations'] ?? ''),
            'image_path' => trim($data['image_path'] ?? ''),
            'status' => $data['status'] ?? 'available',
        ]);
        return (int) Database::connection()->lastInsertId();
    }
}
