<?php

declare(strict_types=1);

define('BASE_PATH', __DIR__);

require_once BASE_PATH . '/config/app.php';
require_once BASE_PATH . '/app/Core/Database.php';
require_once BASE_PATH . '/app/Core/Session.php';
require_once BASE_PATH . '/app/Core/Csrf.php';
require_once BASE_PATH . '/app/Core/Auth.php';
require_once BASE_PATH . '/app/Core/View.php';
require_once BASE_PATH . '/app/Core/Controller.php';
require_once BASE_PATH . '/app/Core/Router.php';
require_once BASE_PATH . '/app/Services/DiceExpression.php';
require_once BASE_PATH . '/app/Services/FactionRoleCatalog.php';
require_once BASE_PATH . '/app/Services/PortraitUploadService.php';
require_once BASE_PATH . '/app/Services/StaticFactionCatalog.php';

require_once BASE_PATH . '/app/Models/User.php';
require_once BASE_PATH . '/app/Models/Campaign.php';
require_once BASE_PATH . '/app/Models/DiceRoll.php';
require_once BASE_PATH . '/app/Models/CampaignCharacter.php';
require_once BASE_PATH . '/app/Models/CampaignMission.php';
require_once BASE_PATH . '/app/Models/CampaignNpc.php';
require_once BASE_PATH . '/app/Models/CampaignInventory.php';
require_once BASE_PATH . '/app/Models/CampaignRecord.php';
require_once BASE_PATH . '/app/Models/CampaignMember.php';
require_once BASE_PATH . '/app/Models/CampaignSecretMessage.php';

require_once BASE_PATH . '/app/Controllers/HomeController.php';
require_once BASE_PATH . '/app/Controllers/AuthController.php';
require_once BASE_PATH . '/app/Controllers/AdminController.php';
require_once BASE_PATH . '/app/Controllers/FactionController.php';
require_once BASE_PATH . '/app/Controllers/RollController.php';
require_once BASE_PATH . '/app/Controllers/AdminCampaignController.php';
require_once BASE_PATH . '/app/Controllers/AdminCharacterController.php';
require_once BASE_PATH . '/app/Controllers/AdminMissionController.php';
require_once BASE_PATH . '/app/Controllers/AdminNpcController.php';
require_once BASE_PATH . '/app/Controllers/AdminInventoryController.php';
require_once BASE_PATH . '/app/Controllers/AdminRecordController.php';
require_once BASE_PATH . '/app/Controllers/AdminPlayerController.php';
require_once BASE_PATH . '/app/Controllers/AdminSettingsController.php';
require_once BASE_PATH . '/app/Controllers/AdminDiceController.php';
require_once BASE_PATH . '/app/Controllers/CampaignInviteController.php';
require_once BASE_PATH . '/app/Controllers/PlayerController.php';

require_once BASE_PATH . '/routes/web.php';

Session::start();

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: DENY');
header('Content-Security-Policy: default-src \'self\'; img-src \'self\' data:; style-src \'self\' \'unsafe-inline\'; script-src \'self\' \'unsafe-inline\'; frame-ancestors \'none\'; base-uri \'self\'; form-action \'self\'');
if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

try {
    $router->dispatch(
        parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH),
        $_SERVER['REQUEST_METHOD'] ?? 'GET'
    );
} catch (Throwable $exception) {
    error_log('Application: ' . $exception::class . ': ' . $exception->getMessage());
    http_response_code(500);
    if (!headers_sent()) {
        header('Content-Type: text/html; charset=utf-8');
    }
    if (APP_DEBUG) {
        echo '<pre>' . htmlspecialchars($exception::class . ': ' . $exception->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
    } else {
        echo 'Ocorreu um erro interno. Tente novamente.';
    }
}
