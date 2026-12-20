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
    Utility
};

require_once __DIR__ . '/admin_header.php';

$filename = Request::getVar('address', null, 'POST', 'none', Request::MASK_ALLOW_RAW | Request::MASK_NO_TRIM);

if ('delfileok' === Request::getString('op', '', 'POST')) {
    if (!$GLOBALS['xoopsSecurity']->check()) {
        redirect_header(XOOPS_URL . '/modules/publisher/admin/item.php', 3, _AM_PUBLISHER_FILE_DELETE_ERROR);
    }

    $path = Utility::getPageWrapFile($filename);
    if (null === $path || !@unlink($path)) {
        redirect_header(XOOPS_URL . '/modules/publisher/admin/item.php', 2, _AM_PUBLISHER_FILE_DELETE_ERROR);
    }
    redirect_header(Request::getString('backto', '', 'POST'), 2, _AM_PUBLISHER_FDELETED);
} else {
    if (null !== $filename && null === Utility::getPageWrapFile($filename)) {
        redirect_header(XOOPS_URL . '/modules/publisher/admin/item.php', 2, _AM_PUBLISHER_FILE_DELETE_ERROR);
    }
    xoops_cp_header();
    xoops_confirm(['backto' => Request::getString('backto', '', 'POST'), 'address' => $filename ?? '', 'op' => 'delfileok'], 'pw_delete_file.php', _AM_PUBLISHER_RUSUREDELF, _YES);
    xoops_cp_footer();
}
