<?php declare(strict_types=1);
/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

/**
 * @copyright       2000-2026 XOOPS Project (https://xoops.org)
 * @license         https://www.fsf.org/copyleft/gpl.html GNU public license
 * @since           1.0
 * @author          trabis <lusopoemas@gmail.com>
 * @author          The SmartFactory <www.smartfactory.ca>
 */

use Xmf\Request;
use XoopsModules\Publisher\MimetypesUtility;
use XoopsModules\Publisher\Utility;

require_once __DIR__ . '/admin_header.php';
xoops_load('XoopsPagenav');

$start = Request::getInt('start', 0, 'GET');
$limit = Request::getInt('limit', Request::getInt('limit', 15, 'GET'), 'POST');

$aSortBy   = [
    'mime_id'    => _AM_PUBLISHER_MIME_ID,
    'mime_name'  => _AM_PUBLISHER_MIME_NAME,
    'mime_ext'   => _AM_PUBLISHER_MIME_EXT,
    'mime_admin' => _AM_PUBLISHER_MIME_ADMIN,
    'mime_user'  => _AM_PUBLISHER_MIME_USER,
];
$aOrderBy  = ['ASC' => _AM_PUBLISHER_TEXT_ASCENDING, 'DESC' => _AM_PUBLISHER_TEXT_DESCENDING];
$aLimitBy  = ['10' => 10, '15' => 15, '20' => 20, '25' => 25, '50' => 50, '100' => 100];
$aSearchBy = [
    'mime_id'   => _AM_PUBLISHER_MIME_ID,
    'mime_name' => _AM_PUBLISHER_MIME_NAME,
    'mime_ext'  => _AM_PUBLISHER_MIME_EXT,
];

$error = [];

$op = Request::getString('op', Request::getString('op', 'default', 'GET'), 'POST');

$post = 'POST' === Request::getMethod();
$confirm = [
    'delete' => _AM_PUBLISHER_DELETE,
    'clearAddSession' => _AM_PUBLISHER_TEXT_SESSION_RESET,
    'clearEditSession' => _AM_PUBLISHER_TEXT_SESSION_RESET,
];
if (!$post && isset($confirm[$op])) {
    Utility::cpHeader();
    xoops_confirm([
        'op' => $op,
        'id' => Request::getInt('id', 0, 'GET'),
        'limit' => Request::getInt('limit', 15, 'GET'),
        'start' => Request::getInt('start', 0, 'GET'),
    ], 'mimetypes.php', $confirm[$op]);
    require_once __DIR__ . '/admin_footer.php';
    return;
}
if ($post || 'confirmUpdateMimeValue' === $op) {
    Utility::requireFormToken();
}

match ($op) {
    'add' => MimetypesUtility::add(),
    'delete' => MimetypesUtility::delete(),
    'edit' => MimetypesUtility::edit(),
    'search' => MimetypesUtility::search($icons),
    'updateMimeValue' => MimetypesUtility::updateMimeValue(),
    'confirmUpdateMimeValue' => MimetypesUtility::confirmUpdateMimeValue(),
    'clearAddSession' => MimetypesUtility::clearAddSession(),
    'clearEditSession' => MimetypesUtility::clearEditSession(),
    default => MimetypesUtility::manage($icons),
};
