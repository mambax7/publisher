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
 * @author          luciorota <lucio.rota@gmail.com>
 */

use Xmf\Yaml;
use Xoops\ModuleTools\Testdata\FieldMap;

if (PHP_SAPI !== 'cli') {
    exit;
}

require $argv[1];
$root = dirname(__DIR__);
require $root . '/include/oninstall.php';

class XoopsModule
{
    public string $error = '';

    public function getInfo(string $field): string
    {
        if ($field !== 'min_xoops') {
            throw new RuntimeException('Unexpected module lookup before refusal.');
        }
        return '2.7.5';
    }

    public function setErrors(string $error): void
    {
        $this->error = $error;
    }
}

define('XOOPS_VERSION', 'XOOPS 2.5.11.5');
$module = new XoopsModule();
if (xoops_module_pre_install_publisher($module) !== false || !str_contains($module->error, '2.7.5')) {
    throw new RuntimeException('Older XOOPS was not cleanly refused.');
}
$tables = ['publisher_categories', 'publisher_items', 'publisher_files', 'publisher_meta', 'publisher_mimetypes', 'publisher_rating'];
$map = FieldMap::load($root, 'publisher', $tables);
if ($map->locales() != ['english' => 'en_US', 'arabic' => 'ar_EG']) {
    throw new RuntimeException('Expected English and Arabic locales.');
}
$manifest = json_decode(file_get_contents($root . '/testdata/arabic/manifest.json'), true, flags: JSON_THROW_ON_ERROR);
if (!str_contains($manifest['label'], 'machine-translated') || $manifest['module_version'] !== '2.0.0 RC3') {
    throw new RuntimeException('Incorrect Arabic sample label or version.');
}
foreach (['english', 'arabic'] as $language) {
    $manifest = json_decode(file_get_contents($root . '/testdata/' . $language . '/manifest.json'), true, flags: JSON_THROW_ON_ERROR);
    $rows = [];
    $checksums = [];
    foreach (glob($root . '/testdata/' . $language . '/*.yml') as $file) {
        $records = Yaml::readWrapped($file);
        $table = basename($file, '.yml');
        $rows[$table] = count($records);
        $checksums[basename($file)] = hash_file('sha256', $file);
        if ($table === 'image') {
            foreach ($records as $image) {
                if (!is_file($root . '/testdata/uploads/' . basename($image['image_name']))) {
                    throw new RuntimeException('Missing image in ' . $language);
                }
            }
        }
        if ($language === 'arabic' && $table === 'publisher_items' && !preg_match('/\p{Arabic}/u', $records[0]['title'])) {
            throw new RuntimeException('Expected Arabic articles.');
        }
    }
    if ($rows != $manifest['rows'] || array_sum($rows) !== 356 || $rows['publisher_files'] !== 0
        || $checksums != $manifest['checksums'] || $manifest['module_version'] !== '2.0.0 RC3') {
        throw new RuntimeException('Sample counts differ for ' . $language);
    }
}
class XoopsUser
{
    public function isAdmin(): bool
    {
        return true;
    }
}

define('XOOPS_ROOT_PATH', $root);
define('XOOPS_UPLOAD_PATH', sys_get_temp_dir() . '/publisher-' . bin2hex(random_bytes(8)));
$xoopsUser = new XoopsUser();
require $root . '/include/onupdate.php';
$xoopsDB = new class {
    public object $conn;
    public int $affected_rows = 0;
    public bool $record = true;

    public function prefix(string $name): string
    {
        return 'test_' . $name;
    }

    public function execute_query(string $sql, array $params): bool
    {
        if ($sql !== 'DELETE FROM test_publisher_files WHERE BINARY filename = ?' || $params !== ['7_XoopsHappyBirthday2015a.jpg']) {
            throw new RuntimeException('Unexpected repair query.');
        }
        $this->affected_rows = (int) $this->record;
        $this->record = false;
        return true;
    }
};
$xoopsDB->conn = $xoopsDB;
$folder = XOOPS_UPLOAD_PATH . '/publisher';
$file = $folder . '/7_XoopsHappyBirthday2015a.jpg';
mkdir($folder, 0700, true);
try {
    touch($file);
    $module = new XoopsModule();
    if (!publisher_repair_sample_file($module) || !$xoopsDB->record || $module->error !== '') {
        throw new RuntimeException('Existing upload was not preserved.');
    }
    unlink($file);
    if (!publisher_repair_sample_file($module) || $xoopsDB->record || !str_contains($module->error, basename($file))) {
        throw new RuntimeException('Missing upload was not repaired.');
    }
    $module = new XoopsModule();
    if (!publisher_repair_sample_file($module) || $module->error !== '') {
        throw new RuntimeException('Empty table should be a silent no-op.');
    }
} finally {
    rmdir($folder);
    rmdir(XOOPS_UPLOAD_PATH);
}
echo "Publisher minimum, map, samples and update repair verified.\n";
