<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/Database.php';
require BASE_PATH . '/app/Models/User.php';

$db = Database::connection();
$users = new User();
$playerRoleId = $users->roleIdByName('player');
$masterRoleId = $users->roleIdByName('mestre');
if ($playerRoleId === null || $masterRoleId === null || $playerRoleId === $masterRoleId) {
    throw new RuntimeException('Player and master roles must both exist and be distinct.');
}
if (!User::passwordMeetsPolicy('ValidPass9') || User::passwordMeetsPolicy('lowercase9')) {
    throw new RuntimeException('User password policy did not enforce mixed case and a number.');
}

$db->beginTransaction();
try {
    $email = 'icc-user-' . bin2hex(random_bytes(8)) . '@example.invalid';
    $users->create('Unique email test', $email, 'ValidPass9', $playerRoleId);
    if (!$users->emailExists(strtoupper($email))) {
        throw new RuntimeException('Email uniqueness lookup is not case-insensitive.');
    }

    try {
        $users->create('Duplicate email test', $email, 'ValidPass9', $playerRoleId);
        throw new RuntimeException('The database accepted a duplicate email.');
    } catch (PDOException $exception) {
        if (($exception->errorInfo[1] ?? null) !== 1062) {
            throw $exception;
        }
    }

    echo "UserAccountTest: OK\n";
} finally {
    $db->rollBack();
}
