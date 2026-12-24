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
use XoopsModules\Publisher\Constants;

require_once __DIR__ . '/header.php';

$fileid = Request::getInt('fileid', 0, 'GET');

// Creating the item object for the selected item
$fileObj = $helper->getHandler('File')
                  ->get($fileid);

if (!is_object($fileObj) || $fileObj->isNew() || Constants::PUBLISHER_STATUS_FILE_ACTIVE !== (int) $fileObj->getVar('status')) {
    redirect_header('<script>javascript:history.go(-1)</script>', 1, _NOPERM);
}

$itemObj = $helper->getHandler('Item')
                  ->get($fileObj->getVar('itemid'));

// Check user permissions to access this file
if (!is_object($itemObj) || $itemObj->isNew() || !$itemObj->accessGranted()) {
    redirect_header('<script>javascript:history.go(-1)</script>', 1, _NOPERM);
}
// Creating the category object that holds the selected ITEM
$categoryObj = $itemObj->getCategory();

// The record can outlive the uploaded file
if (!is_file($fileObj->getFilePath())) {
    redirect_header('<script>javascript:history.go(-1)</script>', 1, _NOPERM);
}

$fileObj->updateCounter();

if (!preg_match('/^ed2k*:\/\//i', (string) $fileObj->getFileUrl())) {
    header('Location: ' . $fileObj->getFileUrl());
}

echo '<html><head><meta http-equiv="Refresh" content="0; URL=' . htmlspecialchars((string) $fileObj->getFileUrl(), ENT_QUOTES | ENT_HTML5) . '"></head><body></body></html>';
exit();
