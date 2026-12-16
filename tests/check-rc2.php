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
if (!str_contains($manifest['label'], 'machine-translated') || $manifest['module_version'] !== '2.0.0 RC2') {
    throw new RuntimeException('Incorrect Arabic sample label or version.');
}
foreach (['english', 'arabic'] as $language) {
    $rows = [];
    foreach (glob($root . '/testdata/' . $language . '/*.yml') as $file) {
        $records = Yaml::readWrapped($file);
        $table = basename($file, '.yml');
        $rows[$table] = count($records);
        if ($language === 'arabic' && $table === 'publisher_items' && !preg_match('/\p{Arabic}/u', $records[0]['title'])) {
            throw new RuntimeException('Expected Arabic articles.');
        }
    }
    if ($rows != $manifest['rows'] || array_sum($rows) !== 357) {
        throw new RuntimeException('Sample counts differ for ' . $language);
    }
}
echo "Publisher minimum, map and both samples verified.\n";
