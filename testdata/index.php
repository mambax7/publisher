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
use Xoops\Helpers\Utility\Filesystem;
use Xoops\ModuleTools\Internal\PathContainment;
use Xoops\ModuleTools\Internal\SampleDataStore;
use Xoops\ModuleTools\Internal\SampleSetForm;
use Xmf\Request;
use Xmf\Yaml;
use Xoops\ModuleTools\Common\TestdataSample;
use XoopsModules\Publisher\{
    ClubSample,
    Helper,
    Common\Configurator
};
/** @var Helper $helper */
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
    && isset($_POST['confirm']) && is_string($dataset) && (in_array($dataset, ['english', 'arabic'], true) || str_contains($dataset, '/Exports-'));
if ($import || ($op === 'load' && $confirmed)) {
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
            $language = $GLOBALS['xoopsConfig']['language'] === 'arabic' ? 'arabic' : 'english';
            $set = $catalog->resolve($import ? $dataset : $language);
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

// Only club snapshots need Image Manager rows in addition to the module tables.
$clubExport = $op === 'datasets' && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['task'] ?? '') === 'export'
    && TableLoad::extractRows('publisher_meta', new Criteria('metakey', ClubSample::PHOTOS, 'IN'));
if ($clubExport || ($op === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST')) {
    try {
        if ($clubExport) {
            (new SampleSetForm('publisher', $GLOBALS['xoopsSecurity']))->authorize($_POST);
        } elseif (!$GLOBALS['xoopsSecurity']->check()) {
            throw new RuntimeException(_NOPERM);
        }
        $label = $_POST['label'] ?? '';
        if (!is_string($label) || mb_strlen($label) > 100 || preg_match('/[\x00-\x1F]/', $label)) {
            throw new RuntimeException('Invalid export label.');
        }
        $store = new SampleDataStore($GLOBALS['xoopsDB'], $mid, $module->getInfo('tables'));
        $store->withModuleLock(static fn () => saveSampleData($module, $label));
        redirect_header($helper->url('admin/index.php'), 1, _CO_PUBLISHER_SAVE_SAMPLEDATA_SUCCESS);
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
        xoops_cp_header();
        xoops_confirm(['ok' => 1, 'op' => 'load'], 'index.php', constant('_CO_' . $moduleDirNameUpper . '_' . 'LOAD_SAMPLEDATA_CONFIRM'), constant('_CO_' . $moduleDirNameUpper . '_' . 'CONFIRM'));
        xoops_cp_footer();
        break;
    case 'save':
        xoops_cp_header();
        xoops_confirm(['op' => 'save'], 'index.php', constant('_CO_' . $moduleDirNameUpper . '_SAVE_SAMPLEDATA'));
        xoops_cp_footer();
        break;
    case 'clear':
        if ($confirmed) {
            if (!$GLOBALS['xoopsSecurity']->check()) {
                redirect_header($helper->url('admin/index.php'), 3, implode(',', $GLOBALS['xoopsSecurity']->getErrors()));
            }
            try {
                $store = new SampleDataStore($GLOBALS['xoopsDB'], $mid, $module->getInfo('tables'));
                $owned = $store->withModuleLock(ClubSample::ownedRecords(...));
                $store->clear();
                $failed = $store->withModuleLock(static fn (): array => ClubSample::removeUnused($owned));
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

function saveSampleData(XoopsModule $module, string $label): void
{
    $catalog = SampleDataStore::catalog(__DIR__);
    $language = $GLOBALS['xoopsConfig']['language'];
    $folder = __DIR__ . '/' . $language;
    if (!preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/D', $language) || PathContainment::isLink($folder)
        || (!is_dir($folder) && !mkdir($folder, 0755)) || !Filesystem::isWithin($folder, __DIR__)) {
        throw new RuntimeException('Invalid Publisher sample directory.');
    }
    $suffix = date('Y-m-d-H-i-s') . '-' . bin2hex(random_bytes(4));
    $stage = $folder . '/.partial-' . $suffix;
    if (!mkdir($stage, 0755)) {
        throw new RuntimeException('Cannot stage the Publisher export.');
    }
    try {
        $tables = $module->getInfo('tables');
        $db = $GLOBALS['xoopsDB'];
        // Include Image Manager in the same snapshot as the MyISAM module tables.
        $locks = array_map(static fn ($name) => '`' . str_replace('`', '``', $db->prefix($name)) . '`' . ' READ',
            [...$tables, 'group_permission', 'imagecategory', 'image']);
        if (!$db->exec('LOCK TABLES ' . implode(', ', $locks))) {
            throw new RuntimeException('Cannot lock the Publisher export tables.');
        }
        try {
            foreach ($tables as $table) {
                if (!TableLoad::saveTableToYamlFile($table, "$stage/$table.yml")) {
                    throw new RuntimeException('Cannot export the Publisher tables.');
                }
            }
            $criteria = new Criteria('gperm_modid', $module->getVar('mid'));
            if (!TableLoad::saveTableToYamlFile('group_permission', "$stage/group_permission.yml", $criteria, ['gperm_id'])) {
                throw new RuntimeException('Cannot export the Publisher permissions.');
            }
            saveSampleImages($stage . '/');
            foreach (\Xoops\ModuleTools\Internal\SampleSets::fixtureFiles($stage) as $file) {
                if (filesize($file) > 2097152) {
                    throw new RuntimeException('The Publisher export exceeds the sample import size limit.');
                }
            }
            $hash = $catalog->stageManifest($stage, $label, (string) $module->getVar('version'), $module->getInfo('testdata_uploads') ?: []);
        } finally {
            if (!$db->exec('UNLOCK TABLES')) {
                throw new RuntimeException('Cannot unlock the Publisher export tables.');
            }
        }
        $catalog->publish($stage, $folder . '/Exports-' . $suffix, $hash);
    } catch (Throwable $error) {
        Filesystem::deleteDirectory($stage);
        throw $error;
    }
}

function saveSampleImages(string $exportFolder): void
{
    $configurator = new Configurator();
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
            throw new RuntimeException('Could not export the Publisher sample images.');
        }
    }
}
