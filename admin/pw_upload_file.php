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
use XoopsModules\Publisher\{
    Helper,
    Utility
};

require_once __DIR__ . '/admin_header.php';
Utility::requireFormToken();

$errors = [];
$itemId = Request::getInt('itemid', 0, 'POST');
$return = $itemId > 0 ? 'item.php?op=mod&itemid=' . $itemId : 'item.php';

if (publisher_pagewrap_upload($errors)) {
    redirect_header($return, 2, _AM_PUBLISHER_FILEUPLOAD_SUCCESS);
} else {
    $errorstxt = implode('<br>', $errors);
    $message   = sprintf(_CO_PUBLISHER_MESSAGE_FILE_ERROR, $errorstxt);
    redirect_header($return, 5, $message);
}

/**
 * @param $errors
 *
 * @return bool
 */
function publisher_pagewrap_upload(&$errors)
{
    //    require_once PUBLISHER_ROOT_PATH . '/class/uploader.php';
    xoops_load('XoopsMediaUploader');

    $helper    = Helper::getInstance();
    $postField = 'fileupload';

    $maxFileSize    = $helper->getConfig('maximum_filesize');
    $maxImageWidth  = $helper->getConfig('maximum_image_width');
    $maxImageHeight = $helper->getConfig('maximum_image_height');

    $upload = Request::getVar($postField, [], 'FILES', 'none', Request::MASK_ALLOW_RAW | Request::MASK_NO_TRIM);
    if (!Utility::isPageWrapFilename($upload['name'] ?? null)
        || !Utility::isPageWrapFilename($upload['full_path'] ?? $upload['name'])) {
        $errors[] = _AM_PUBLISHER_FILEUPLOAD_ERROR;

        return false;
    }

    $dir = Utility::getPageWrapDirectory(true);
    if (null === $dir || !@mkdir($stage = $dir . DIRECTORY_SEPARATOR . '.upload-' . bin2hex(random_bytes(16)), 0700)) {
        $errors[] = _AM_PUBLISHER_PERMERROR;

        return false;
    }

    // Let the Core uploader normalize the name before checking the final destination.
    $allowedMimeTypes = ['text/html', 'text/plain', 'application/xhtml+xml'];
    $uploader = new \XoopsMediaUploader($stage, $allowedMimeTypes, $maxFileSize, $maxImageWidth, $maxImageHeight);
    try {
        if (!$uploader->fetchMedia($postField)) {
            $errors = $uploader->getErrors(false);

            return false;
        }
        $uploader->setTargetFileName($uploader->getMediaName());
        if (!$uploader->upload()) {
            $errors = $uploader->getErrors(false);

            return false;
        }

        $staged = $uploader->getSavedDestination();
        $destination = Utility::getPageWrapFile($uploader->getSavedFileName(), true);
        if (null !== $destination && @rename($staged, $destination)) {
            return true;
        }
        $errors[] = _AM_PUBLISHER_PERMERROR;

        return false;
    } finally {
        if (isset($staged) && is_file($staged)) {
            unlink($staged);
        }
        rmdir($stage);
    }
}
