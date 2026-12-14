<?php

declare(strict_types=1);

final class User
{
    public function findByEmail(string $email): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT u.*, r.name AS role_name
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.email = :email
             LIMIT 1'
        );
        $statement->execute(['email' => self::lowerString($email)]);
        $user = $statement->fetch();
        return $user ?: null;
    }

    public function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT u.*, r.name AS role_name
             FROM users u JOIN roles r ON r.id = u.role_id
             WHERE u.id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();
        return $user ?: null;
    }

    public function create(string $name, string $email, string $password, int $roleId = 3): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO users (name, email, password_hash, role_id)
             VALUES (:name, :email, :password_hash, :role_id)'
        );
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        if (!is_string($passwordHash) || $passwordHash === '') {
            throw new RuntimeException('Não foi possível gerar o hash da senha.');
        }
        $statement->execute([
            'name' => trim($name),
            'email' => self::lowerString($email),
            'password_hash' => $passwordHash,
            'role_id' => $roleId,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function roleIdByName(string $roleName): ?int
    {
        $statement = Database::connection()->prepare('SELECT id FROM roles WHERE name = :name LIMIT 1');
        $statement->execute(['name' => $roleName]);
        $roleId = $statement->fetchColumn();
        return $roleId === false ? null : (int) $roleId;
    }

    public function ensureRoleId(string $roleName): ?int
    {
        $roleId = $this->roleIdByName($roleName);
        if ($roleId !== null) {
            return $roleId;
        }

        $id = $roleName === 'mestre' ? 2 : ($roleName === 'admin' ? 1 : 3);
        $description = $roleName === 'mestre'
            ? 'Mestre da campanha'
            : 'Jogador';
        $statement = Database::connection()->prepare(
            'INSERT INTO roles (id, name, description)
             VALUES (:id, :name, :description)
             ON DUPLICATE KEY UPDATE description = VALUES(description)'
        );
        $statement->execute([
            'id' => $id,
            'name' => $roleName,
            'description' => $description,
        ]);
        return $this->roleIdByName($roleName);
    }

    public static function passwordMeetsPolicy(string $password): bool
    {
        $length = function_exists('mb_strlen') ? mb_strlen($password) : strlen($password);
        return $length >= 8
            && preg_match('/[a-z]/', $password) === 1
            && preg_match('/[A-Z]/', $password) === 1
            && preg_match('/\d/', $password) === 1;
    }

    public function emailExists(string $email): bool
    {
        $statement = Database::connection()->prepare('SELECT 1 FROM users WHERE email = :email');
        $statement->execute(['email' => self::lowerString($email)]);
        return (bool) $statement->fetchColumn();
    }

    public function updatePassword(int $id, string $password): void
    {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        if (!is_string($passwordHash) || $passwordHash === '') {
            throw new RuntimeException('Não foi possível gerar o hash da senha.');
        }
        $statement = Database::connection()->prepare(
            'UPDATE users SET password_hash = :password_hash, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $statement->execute([
            'password_hash' => $passwordHash,
            'id' => $id,
        ]);
    }

    private static function lowerString(string $value): string
    {
        $value = trim($value);
        return function_exists('mb_strtolower')
            ? mb_strtolower($value, 'UTF-8')
            : strtolower($value);
    }
}
