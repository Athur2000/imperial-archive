<?php

declare(strict_types=1);

final class PortraitUploadService
{
    private const MAX_BYTES = 5 * 1024 * 1024;
    private const MAX_DIMENSION = 8000;
    private const RELATIVE_DIR = 'assets/uploads/characters';
    private const EXTENSION_BY_MIME = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public static function store(string $fieldName = 'portrait'): string|false|null
    {
        if (!isset($_FILES[$fieldName]) || !is_array($_FILES[$fieldName])) {
            return null;
        }
        $file = $_FILES[$fieldName];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (!isset($file['error'], $file['tmp_name'], $file['size'])
            || !is_string($file['tmp_name']) || !is_numeric($file['size'])
            || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return false;
        }
        if ((int) $file['size'] < 1 || (int) $file['size'] > self::MAX_BYTES) {
            return false;
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!is_string($mime) || !isset(self::EXTENSION_BY_MIME[$mime])) {
            return false;
        }
        $imageInfo = @getimagesize($file['tmp_name']);
        if ($imageInfo === false
            || (int) ($imageInfo[0] ?? 0) < 1 || (int) ($imageInfo[1] ?? 0) < 1
            || (int) $imageInfo[0] > self::MAX_DIMENSION || (int) $imageInfo[1] > self::MAX_DIMENSION) {
            return false;
        }

        $filename = bin2hex(random_bytes(16)) . '.' . self::EXTENSION_BY_MIME[$mime];
        $directory = BASE_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, self::RELATIVE_DIR);
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Não foi possível preparar o armazenamento da foto.');
        }
        $destination = $directory . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('Não foi possível armazenar a foto.');
        }

        return self::RELATIVE_DIR . '/' . $filename;
    }

    public static function delete(?string $portraitPath): void
    {
        if (!is_string($portraitPath) || $portraitPath === '') {
            return;
        }
        if (!preg_match('#assets/uploads/characters/([a-f0-9]{32}\.(?:jpg|png|webp))$#', $portraitPath, $matches)) {
            return;
        }
        $fullPath = BASE_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, self::RELATIVE_DIR)
            . DIRECTORY_SEPARATOR . $matches[1];
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    public static function resolveUrl(?string $portraitPath): ?string
    {
        if (!is_string($portraitPath) || trim($portraitPath) === '') {
            return null;
        }
        $trimmed = trim($portraitPath);
        if (preg_match('#assets/uploads/characters/([a-f0-9]{32}\.(?:jpg|png|webp))$#', $trimmed, $matches)) {
            return APP_BASE . '/' . self::RELATIVE_DIR . '/' . $matches[1];
        }
        if (str_starts_with($trimmed, '/')) {
            return $trimmed;
        }
        return APP_BASE . '/' . ltrim($trimmed, '/');
    }
}
