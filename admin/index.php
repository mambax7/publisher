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
 * Publisher
 *
 * @copyright    The XOOPS Project (https://xoops.org)
 * @license      GNU GPL (https://www.gnu.org/licenses/gpl-2.0.html/)
 * @since        1.0
 * @author       Mage, Mamba
 */

use Xmf\Module\Admin;
use Xmf\Yaml;
use Xoops\ModuleTools\Common\TestdataButtons;
use Xmf\Request;
use XoopsModules\Publisher\{
    Common\Configurator,
    Common\TestdataButtons as LocalTestdataButtons,
    Helper,
    Utility
};

require_once __DIR__ . '/admin_header.php';

$helper = Helper::getInstance();
$op = Request::getCmd('op', Request::getCmd('op', '', 'GET'), 'POST');
if (in_array($op, ['hide_buttons', 'show_buttons'], true)) {
    if ('POST' !== Request::getMethod()) {
        xoops_cp_header();
        $label = $op === 'hide_buttons' ? _CO_PUBLISHER_HIDE_SAMPLEDATA_BUTTONS : _CO_PUBLISHER_SHOW_SAMPLEDATA_BUTTONS;
        xoops_confirm(['op' => $op], 'index.php', $label);
        require __DIR__ . '/admin_footer.php';
        return;
    }
    Utility::requireFormToken();
    if ('hide_buttons' === $op) {
        LocalTestdataButtons::hideButtons();
    } else {
        LocalTestdataButtons::showButtons();
    }
    return;
}
xoops_cp_header();
/** @var Admin $adminObject */
$adminObject  = Admin::getInstance();
$utility      = new Utility();
$configurator = new Configurator();
$helper->loadLanguage('main');
$helper->loadLanguage('admin');

/*
foreach (array_keys($GLOBALS['uploadFolders']) as $i) {
    Utility::createFolder($uploadFolders[$i]);
    $adminObject->addConfigBoxLine($uploadFolders[$i], 'folder');
    //    $adminObject->addConfigBoxLine(array($folder[$i], '777'), 'chmod');
}

//copy blank.png files, if needed
$file = PUBLISHER_ROOT_PATH . '/assets/images/blank.png';
foreach (array_keys($copyFiles) as $i) {
    $dest = $copyFiles[$i] . '/blank.png';
    Utility::copyFile($file, $dest);
}
*/

if (\is_file(XOOPS_ROOT_PATH . '/class/libraries/vendor/tecnickcom/tcpdf/tcpdf.php') || \is_file(XOOPS_TRUST_PATH . '/vendor/tecnickcom/tcpdf/tcpdf.php')) {
    $adminObject->addConfigBoxLine('<span style="color:green;"><img src="' . $pathIcon16 . '/1.png" alt="!">' . _MD_PUBLISHER_PDF . '</span>', 'default');
} else {
    $adminObject->addConfigBoxLine('<span style="color:#ff0000;"><img src="' . $pathIcon16 . '/0.png" alt="!">' . _MD_PUBLISHER_ERROR_NO_PDF . '</span>', 'default');
}

$modStats    = [];
$moduleStats = $utility::getModuleStats($configurator);

$adminObject->addInfoBox(constant('_CO_' . $moduleDirNameUpper . '_' . 'STATS_SUMMARY'));
if ($moduleStats && \is_array($moduleStats)) {
    foreach ($moduleStats as $key => $value) {
        switch ($key) {
            case 'totalcategories':
                $ret = '<span style=\'font-weight: bold; color: green;\'>' . $value . '</span>';
                $adminObject->addInfoBoxLine($ret . ' ' . _AM_PUBLISHER_TOTALCAT);
                break;
            case 'totalitems':
                $ret = '<span style=\'font-weight: bold; color: green;\'>' . $value . '</span>';
                $adminObject->addInfoBoxLine($ret . ' ' . _AM_PUBLISHER_ITEMS);
                break;
            case 'totaloffline':
                $ret = '<span style=\'font-weight: bold; color: red;\'>' . $value . '</span>';
                $adminObject->addInfoBoxLine($ret . ' ' . _AM_PUBLISHER_TOTAL_OFFLINE);
                break;
            case 'totalpublished':
                $ret = '<span style=\'font-weight: bold; color: green;\'>' . $value . '</span>';
                $adminObject->addInfoBoxLine($ret . ' ' . _AM_PUBLISHER_TOTALPUBLISHED);
                break;
            case 'totalrejected':
                $ret = '<span style=\'font-weight: bold; color: red;\'>' . $value . '</span>';
                $adminObject->addInfoBoxLine($ret . ' ' . _AM_PUBLISHER_REJECTED);
                break;
            case 'totalsubmitted':
                $ret = '<span style=\'font-weight: bold; color: green;\'>' . $value . '</span>';
                $adminObject->addInfoBoxLine($ret . ' ' . _AM_PUBLISHER_TOTALSUBMITTED);
                break;
        }
    }
}

$adminObject->displayNavigation(basename(__FILE__));

//check for latest release
//$newRelease = $utility::checkVerModule($helper);
//if (null !== $newRelease) {
//    $adminObject->addItemButton($newRelease[0], $newRelease[1], 'download', 'style="color : Red"');
//}

//------------- Test Data Buttons ----------------------------
if ($helper->getConfig('displaySampleButton')) {
    $config = Yaml::readWrapped($helper->path('config/admin.yml'));
    $show = (int) ($config['displaySampleButton'] ?? 0);
    echo TestdataButtons::renderHtml($helper, $show);
    // ModuleTools 1.9.0 renders only the standard actions.
    if (1 === $show && version_compare(\Xoops\ModuleTools\Bootstrap::VERSION, '1.9.1', '<')) {
        foreach (['load' => 'LOAD', 'save' => 'SAVE'] as $op => $suffix) {
            $key = '_AM_PUBLISHER_SAMPLE_IMAGES_' . $suffix;
            // An RC2 language pack still has the full description as its label.
            if (!defined($key)) {
                continue;
            }
            $description = htmlspecialchars(constant(defined($key . '_DESC') ? $key . '_DESC' : $key), ENT_QUOTES, 'UTF-8');
            echo '<a class="xo-sd-btn" href="' . $helper->url('testdata/index.php?op=' . $op)
                . '" title="' . $description . '" aria-description="' . $description . '">'
                . htmlspecialchars(constant($key), ENT_QUOTES, 'UTF-8') . '</a> ';
        }
    }
}
//------------- End Test Data Buttons ----------------------------

$adminObject->displayIndex();
echo $utility::getServerStats();

//codeDump(__FILE__);
require_once __DIR__ . '/admin_footer.php';
