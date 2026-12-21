<?php declare(strict_types=1);

use Xmf\Request;
use XoopsModules\Publisher\Constants;
use XoopsModules\Publisher\TrelloManagement;
use XoopsModules\Publisher\Utility;

require_once __DIR__ . '/admin_header.php';
Utility::requireFormToken();

if (isset($GLOBALS['xoopsLogger']) && $GLOBALS['xoopsLogger'] instanceof \XoopsLogger) {
    $GLOBALS['xoopsLogger']->activated = false;
}
if (class_exists(\XoopsModules\Debugbar\DebugbarLogger::class, false)) {
    $debugbar = \XoopsModules\Debugbar\DebugbarLogger::getInstance();
    if ($debugbar->isEnabled()) {
        $debugbar->disable();
    }
}

$xoopsDb = \XoopsDatabaseFactory::getDatabaseConnection();

$trelloManagement = new TrelloManagement($xoopsDb);

$statusId = Request::getInt('statusId', -1, 'POST');
$itemId   = Request::getInt('itemId', 0, 'POST');
$allowed = [
    Constants::PUBLISHER_STATUS_SUBMITTED,
    Constants::PUBLISHER_STATUS_PUBLISHED,
    Constants::PUBLISHER_STATUS_OFFLINE,
    Constants::PUBLISHER_STATUS_REJECTED,
];

if ($itemId < 1 || !in_array($statusId, $allowed, true) || !$trelloManagement->editTaskStatus($statusId, $itemId)) {
    http_response_code(400);
    return;
}
header('Content-Type: application/json');
echo json_encode(['token' => $GLOBALS['xoopsSecurity']->createToken()]);
