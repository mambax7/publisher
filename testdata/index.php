<?php declare(strict_types=1);

/**
 * You may not change or alter any portion of this comment or credits
 * of supporting developers from this source code or any supporting source code
 * which is considered copyrighted (c) material of the original comment or credit authors.
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 *
 * @copyright       2000-2026 XOOPS Project (https://xoops.org)
 * @license         GNU GPL 2 (https://www.gnu.org/licenses/old-licenses/gpl-2.0.html)
 * @since           2.5.9
 * @author          Michael Beck (aka Mamba): https://github.com/mambax7
 */

use Xmf\Database\TableLoad;
use Xoops\ModuleTools\Internal\SampleDataStore;
use Xoops\ModuleTools\Internal\SampleSetForm;
use Xmf\Request;
use Xmf\Yaml;
use Xoops\ModuleTools\Common\TestdataSample;
use XoopsModules\Publisher\{
    ClubSample,
    Helper,
    Common\Configurator,
    Utility
};
/** @var Helper $helper */
/** @var Utility $utility */
/** @var Configurator $configurator */
require \dirname(__DIR__, 3) . '/include/cp_header.php';
require \dirname(__DIR__) . '/preloads/autoloader.php';

$op = Request::getCmd('op', '');

$moduleDirName      = \basename(\dirname(__DIR__));
$moduleDirNameUpper = \mb_strtoupper($moduleDirName);

$helper = Helper::getInstance();
// Load language files
$helper->loadLanguage('common');

$module = $helper->getModule();
$mid = (int) $module->getVar('mid');
if (empty($GLOBALS['xoopsUserIsAdmin']) || !$GLOBALS['xoopsUser']->isAdmin($mid)) {
    redirect_header($helper->url('admin/index.php'), 3, _NOPERM);
    return;
}

$confirmed = $_SERVER['REQUEST_METHOD'] === 'POST' && Request::getInt('ok', 0, 'POST') === 1;
$dataset = $_POST['dataset'] ?? null;
$import = $op === 'datasets' && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['task'] ?? '') === 'import'
    && isset($_POST['confirm']) && is_string($dataset) && ($dataset === 'english' || str_contains($dataset, '/Exports-'));
$language = $GLOBALS['xoopsConfig']['language'];
$loadClub = $op === 'load' && $confirmed
    && ($language === 'english' || !is_file(__DIR__ . '/' . $language . '/publisher_items.yml'));
if ($import || $loadClub) {
    try {
        $store = new SampleDataStore($GLOBALS['xoopsDB'], $mid, $module->getInfo('tables'));
        $store->withModuleLock(static function () use ($store, $module, $dataset, $import): void {
            $catalog = SampleDataStore::catalog(__DIR__);
            if ($import) {
                $form = new SampleSetForm('publisher', $GLOBALS['xoopsSecurity']);
                $form->confirm($catalog, $dataset, 'import', (string) $module->getVar('version'), $_POST);
            } elseif (!$GLOBALS['xoopsSecurity']->check()) {
                throw new RuntimeException(_NOPERM);
            }
            $set = $catalog->resolve($import ? $dataset : 'english');
            if (!$import) {
                $catalog->importFingerprint($set);
            }
            ClubSample::load($store, __DIR__, $set['path']);
        });
        redirect_header($helper->url('admin/index.php'), 1, _CO_PUBLISHER_LOAD_SAMPLEDATA_SUCCESS);
    } catch (Throwable $error) {
        redirect_header($helper->url('admin/index.php'), 3, htmlspecialchars($error->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    }
    return;
}

switch ($op) {
    case 'generate':
    case 'datasets':
        $sample = new TestdataSample($helper);
        $html = 'generate' === $op ? $sample->generateData() : $sample->dataSets();
        xoops_cp_header();
        echo $html;
        xoops_cp_footer();
        break;
    case 'load':
        if ($confirmed) {
            if (!$GLOBALS['xoopsSecurity']->check()) {
                redirect_header($helper->url('admin/index.php'), 3, implode(',', $GLOBALS['xoopsSecurity']->getErrors()));
            }
            loadSampleData();
        } else {
            xoops_cp_header();
            xoops_confirm(['ok' => 1, 'op' => 'load'], 'index.php', constant('_CO_' . $moduleDirNameUpper . '_' . 'LOAD_SAMPLEDATA_CONFIRM'), constant('_CO_' . $moduleDirNameUpper . '_' . 'CONFIRM'));
            xoops_cp_footer();
        }
        break;
    case 'save':
        if ('POST' === $_SERVER['REQUEST_METHOD'] && $GLOBALS['xoopsSecurity']->check()) {
            saveSampleData();
        } else {
            xoops_cp_header();
            xoops_confirm(['op' => 'save'], 'index.php', constant('_CO_' . $moduleDirNameUpper . '_SAVE_SAMPLEDATA'));
            xoops_cp_footer();
        }
        break;
    case 'clear':
        if ($confirmed) {
            if (!$GLOBALS['xoopsSecurity']->check()) {
                redirect_header($helper->url('admin/index.php'), 3, implode(',', $GLOBALS['xoopsSecurity']->getErrors()));
            }
            try {
                $store = new SampleDataStore($GLOBALS['xoopsDB'], $mid, $module->getInfo('tables'));
                $store->clear();
                $failed = $store->withModuleLock(static function (): array {
                    clearImages();
                    return ClubSample::removeUnused();
                });
                $message = _CO_PUBLISHER_CLEAR_SAMPLEDATA_OK;
                if ($failed) {
                    $message .= ' Could not remove ' . implode(', ', $failed) . '.';
                }
            } catch (Throwable $error) {
                $message = $error->getMessage();
            }
            redirect_header($helper->url('admin/index.php'), 3, htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        } else {
            xoops_cp_header();
            xoops_confirm(['ok' => 1, 'op' => 'clear'], 'index.php', sprintf(constant('_CO_' . $moduleDirNameUpper . '_' . 'CLEAR_SAMPLEDATA')), constant('_CO_' . $moduleDirNameUpper . '_' . 'CONFIRM'));
            xoops_cp_footer();
        }
        break;
}

// XMF TableLoad for SAMPLE data

function loadSampleData(): void
{
    global $xoopsConfig;
    $moduleDirName      = \basename(\dirname(__DIR__));
    $moduleDirNameUpper = \mb_strtoupper($moduleDirName);

    $utility      = new Utility();
    $configurator = new Configurator();

    $tables = \Xmf\Module\Helper::getHelper($moduleDirName)
                                ->getModule()
                                ->getInfo('tables');

    $language = 'english/';
    if (is_dir(__DIR__ . '/' . $xoopsConfig['language'])) {
        $language = $xoopsConfig['language'] . '/';
    }

    clearImages();
    // load module tables
    foreach ($tables as $table) {
        $tabledata = Yaml::readWrapped($language . $table . '.yml');
        TableLoad::truncateTable($table);
        TableLoad::loadTableFromArray($table, $tabledata);
    }

    // load permissions
    $table     = 'group_permission';
    $tabledata = Yaml::readWrapped($language . $table . '.yml');
    $mid       = \Xmf\Module\Helper::getHelper($moduleDirName)
                                   ->getModule()
                                   ->getVar('mid');
    loadTableFromArrayWithReplace($table, $tabledata, 'gperm_modid', $mid);

    if (1 === $configurator->testimages['images']) {
        // load test image categories
        $table     = 'imagecategory';
        $tabledata = Yaml::readWrapped($language . $table . '.yml');
        $mid       = \Xmf\Module\Helper::getHelper($moduleDirName)
                                       ->getModule()
                                       ->getVar('mid');
        loadTableFromArrayWithReplace($table, $tabledata, 'gperm_modid', $mid);

        // load test images
        $table     = 'image';
        $tabledata = Yaml::readWrapped($language . $table . '.yml');
        $mid       = \Xmf\Module\Helper::getHelper($moduleDirName)
                                       ->getModule()
                                       ->getVar('mid');
        loadTableFromArrayWithReplace($table, $tabledata, 'gperm_modid', $mid);
    }

    //  ---  COPY test folder files ---------------
    if ($configurator->copyTestFolders && \is_array($configurator->copyTestFolders)) {
        //        $file =  \dirname(__DIR__) . '/testdata/images/';
        foreach (array_keys($configurator->copyTestFolders) as $i) {
            $src  = $configurator->copyTestFolders[$i][0];
            $dest = $configurator->copyTestFolders[$i][1];
            $utility::rcopy($src, $dest);
        }
    }
    \redirect_header('../admin/index.php', 1, \constant('_CO_' . $moduleDirNameUpper . '_' . 'LOAD_SAMPLEDATA_SUCCESS'));
}

function saveSampleData(): void
{
    global $xoopsConfig;
    $moduleDirName      = \basename(\dirname(__DIR__));
    $moduleDirNameUpper = \mb_strtoupper($moduleDirName);
    $helper             = Helper::getInstance();
    $tables             = $helper->getModule()
                                 ->getInfo('tables');
    $configurator       = new Configurator();

    $languageFolder = __DIR__ . '/' . $xoopsConfig['language'];
    if (!file_exists($languageFolder . '/')) {
        Utility::createFolder($languageFolder . '/');
    }
    $exportFolder = $languageFolder . '/Exports-' . date('Y-m-d-H-i-s') . '/';
    Utility::createFolder($exportFolder);

    // save module tables
    foreach ($tables as $table) {
        TableLoad::saveTableToYamlFile($table, $exportFolder . $table . '.yml');
    }

    // save permissions
    $criteria = new \CriteriaCompo();
    $criteria->add(
        new \Criteria(
            'gperm_modid', $helper->getModule()
                                  ->getVar('mid')
        )
    );
    $skipColumns[] = 'gperm_id';
    TableLoad::saveTableToYamlFile('group_permission', $exportFolder . 'group_permission.yml', $criteria, $skipColumns);
    unset($criteria);

    // save test image category
    if (1 === $configurator->testimages['images']) {
        // The Image Manager list hides categories without a system group grant.
        $club = TableLoad::extractRows('publisher_meta', new \Criteria('metakey', ClubSample::PHOTOS, 'IN'));
        $name = $club ? ClubSample::CATEGORY : $configurator->testimages['imgcat_name'];
        $criteria = new \CriteriaCompo(new \Criteria('imgcat_name', $name));
        if (!$club) {
            $criteria->add(new \Criteria('imgcat_id', $configurator->testimages['imgcat_id']));
        }
        $categories = TableLoad::extractRows('imagecategory', $criteria);
        $images = [];
        if ($categories) {
            $criteria = new \CriteriaCompo(new \Criteria('imgcat_id', (int) $categories[0]['imgcat_id']));
            if ($club) {
                $ids = array_map('intval', array_column($club, 'metavalue'));
                $criteria->add(new \Criteria('image_id', $ids, 'IN'));
            }
            $images = TableLoad::extractRows('image', $criteria);
        }
        if ($club === false || $categories === false || $images === false || ($club && count($images) !== count($club))
            || !Yaml::save($categories, $exportFolder . 'imagecategory.yml') || !Yaml::save($images, $exportFolder . 'image.yml')) {
            redirect_header($helper->url('admin/index.php'), 3, 'Could not export the Publisher sample images.');
        }
    }

    \redirect_header('../admin/index.php', 1, \constant('_CO_' . $moduleDirNameUpper . '_' . 'SAVE_SAMPLEDATA_SUCCESS'));
}

function exportSchema(): void
{
    $moduleDirName      = \basename(\dirname(__DIR__));
    $moduleDirNameUpper = \mb_strtoupper($moduleDirName);

    try {
        // TODO set exportSchema
        //        $migrate = new Migrate($moduleDirName);
        //        $migrate->saveCurrentSchema();
        //
        //        redirect_header('../admin/index.php', 1, constant('_CO_' . $moduleDirNameUpper . '_' . 'EXPORT_SCHEMA_SUCCESS'));
    } catch (\Throwable) {
        exit(constant('_CO_' . $moduleDirNameUpper . '_' . 'EXPORT_SCHEMA_ERROR'));
    }
}

/**
 * loadTableFromArrayWithReplace
 *
 * @param string $table  value with should be used insead of original value of $search
 *
 * @param array  $data   array of rows to insert
 *                       Each element of the outer array represents a single table row.
 *                       Each row is an associative array in 'column' => 'value' format.
 * @param string $search name of column for which the value should be replaced
 * @param        $replace
 * @return int number of rows inserted
 */
function loadTableFromArrayWithReplace($table, $data, $search, $replace)
{
    /** @var \XoopsMySQLDatabase $db */
    $db = \XoopsDatabaseFactory::getDatabaseConnection();

    $prefixedTable = $db->prefix($table);
    $count         = 0;

    $sql = 'DELETE FROM ' . $prefixedTable . ' WHERE `' . $search . '`=' . $db->quote($replace);

    $result = $db->exec($sql);

    foreach ($data as $row) {
        $insertInto  = 'INSERT INTO ' . $prefixedTable . ' (';
        $valueClause = ' VALUES (';
        $first       = true;
        foreach ($row as $column => $value) {
            if ($first) {
                $first = false;
            } else {
                $insertInto  .= ', ';
                $valueClause .= ', ';
            }

            $insertInto .= $column;
            if ($search === $column) {
                $valueClause .= $db->quote($replace);
            } else {
                $valueClause .= $db->quote($value);
            }
        }

        $sql = $insertInto . ') ' . $valueClause . ')';

        $result = $db->exec($sql);
        if (false !== $result) {
            ++$count;
        }
    }

    return $count;
}

function clearImages(): void
{
    // The old sample and Arabic set use fixed IDs. Never clear a site's unrelated category 999.
    $db = $GLOBALS['xoopsDB'];
    $images = $db->prefix('image');
    $categories = $db->prefix('imagecategory');
    $rows = Yaml::readWrapped(__DIR__ . '/arabic/image.yml');
    $names = implode(',', array_map([$db, 'quote'], array_column($rows, 'image_name')));
    $sample = "c.imgcat_id = 999 AND BINARY c.imgcat_name = 'Publisher-Test'";
    $db->exec("DELETE i FROM $images i JOIN $categories c ON i.imgcat_id = c.imgcat_id
        WHERE $sample AND BINARY i.image_name IN ($names)");
    $db->exec("DELETE c FROM $categories c LEFT JOIN $images i ON i.imgcat_id = c.imgcat_id
        WHERE $sample AND i.image_id IS NULL");
}
