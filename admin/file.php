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
    File,
    FileHandler,
    Helper,
    Utility
};

require_once __DIR__ . '/admin_header.php';

$op = Request::getString('op');
$helper = Helper::getInstance();
/** @var FileHandler $fileHandler */
$fileHandler = $helper->getHandler('File');
//$itemObj = null;
/* -- Available operations -- */
switch ($op) {
    case 'uploadfile':
        Utility::requireFormToken();
        Utility::uploadFile(false, true);
        exit;
    case 'uploadanother':
        Utility::requireFormToken();
        Utility::uploadFile(true, true);
        exit;
    case 'mod':
        $fileid = Request::getInt('fileid', 0, 'GET');
        $itemId = Request::getInt('itemid', 0, 'GET');
        if ((0 == $fileid) && (0 == $itemId)) {
            redirect_header('<script>javascript:history.go(-1)</script>', 3, _AM_PUBLISHER_NOITEMSELECTED);
        }

        Utility::cpHeader();
        require_once $GLOBALS['xoops']->path('class/xoopsformloader.php');

        Utility::editFile(true, $fileid, $itemId);
        break;
    case 'modify':
        Utility::requireFormToken();
        $fileid = Request::getInt('fileid', 0, 'POST');

        // Creating the file object
        /** @var File $fileObj */
        if (0 != $fileid) {
            $fileObj = $fileHandler->get($fileid);
        } else {
            $fileObj = $fileHandler->create();
        }

        // Putting the values in the file object
        /** @var File $fileObj */
        $fileObj->setVar('name', Request::getString('name', '', 'POST'));
        $fileObj->setVar('description', Request::getString('description', '', 'POST'));
        $fileObj->setVar('status', Request::getInt('file_status', 0, 'POST'));

        // Storing the file
        if (!$fileObj->store()) {
            redirect_header('item.php?op=mod&itemid=' . $fileObj->itemid . '#tab_2', 3, _AM_PUBLISHER_FILE_EDITING_ERROR . Utility::formatErrors($fileObj->getErrors()));
        }

        redirect_header('item.php?op=mod&itemid=' . $fileObj->itemid . '#tab_2', 2, _AM_PUBLISHER_FILE_EDITING_SUCCESS);
        break;
    case 'del':
        $fileid = Request::getInt('fileid', 0, 'POST');
        if (Request::getMethod() === 'GET') {
            $fileid = Request::getInt('fileid', 0, 'GET');
        }
        /** @var File $fileObj */
        $fileObj = $fileHandler->get($fileid);

        $confirm = Request::getInt('confirm', 0, 'POST');
        $title   = Request::getString('title', '', 'POST');

        if ($confirm && $fileObj) {
            Utility::requireFormToken();
            if (!$fileHandler->delete($fileObj)) {
                redirect_header('item.php?op=mod&itemid=' . $fileObj->itemid . '#tab_2', 2, _AM_PUBLISHER_FILE_DELETE_ERROR);
            }

            redirect_header('item.php?op=mod&itemid=' . $fileObj->itemid . '#tab_2', 2, sprintf(_AM_PUBLISHER_FILEISDELETED, $fileObj->name));
        } else {
            // no confirm: show deletion condition
            $fileid = Request::getInt('fileid', 0, 'GET');

            Utility::cpHeader();
            xoops_confirm(['op' => 'del', 'fileid' => $fileObj->fileid, 'confirm' => 1, 'name' => $fileObj->name], 'file.php', _AM_PUBLISHER_DELETETHISFILE . ' <br>' . $fileObj->name . ' <br> <br>', _AM_PUBLISHER_DELETE);
            xoops_cp_footer();
        }

        exit();
    case 'default':
    default:
        Utility::cpHeader();
        //publisher_adminMenu(2, _AM_PUBLISHER_ITEMS);
        break;
}
require_once __DIR__ . '/admin_footer.php';
