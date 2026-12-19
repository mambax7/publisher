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
use Xoops\Helpers\Utility\Filesystem;
use Xoops\ModuleTools\Internal\SampleDataStore;
use XoopsModules\Publisher\ClubSample;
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
if ($manifest['label'] !== 'نادي الميناء للتصوير' || $manifest['module_version'] !== '2.0.0 Final') {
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
        if ($language === 'arabic' && $table === 'publisher_mimetypes'
            && count(preg_grep('/\p{Arabic}/u', array_column($records, 'mime_name'))) !== 121) {
            throw new RuntimeException('Missing Arabic file type descriptions.');
        }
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
    if ($rows != $manifest['rows'] || array_sum($rows) !== ($language === 'english' ? 231 : 232)
        || $rows['publisher_files'] !== 1
        || $checksums != $manifest['checksums'] || $manifest['module_version'] !== '2.0.0 Final') {
        throw new RuntimeException('Sample counts differ for ' . $language);
    }
}
require $root . '/class/ClubSample.php';
foreach (['english', 'arabic'] as $language) {
    $dir = $root . '/testdata/' . $language . '/';
    $club = json_decode(file_get_contents($dir . 'manifest.json'), true, flags: JSON_THROW_ON_ERROR);
    $items = array_column(Yaml::readWrapped($dir . 'publisher_items.yml'), null, 'itemid');
    $categories = Yaml::readWrapped($dir . 'publisher_categories.yml');
    $photos = Yaml::readWrapped($dir . 'image.yml');
    $files = Yaml::readWrapped($dir . 'publisher_files.yml');
    $authors = ['Grace', 'Susan', 'Susan', 'Susan', 'Grace', 'Grace', 'Yuki', 'Grace', 'Grace', 'Astrid', 'Grace', 'Astrid', 'Grace', 'Grace', 'Grace'];
    if ($language === 'arabic') {
        $authors = array_map(static fn ($name) => ['Grace' => 'غريس', 'Susan' => 'سوزان', 'Yuki' => 'يوكي', 'Astrid' => 'أستريد'][$name], $authors);
        if (array_column($items, 'datesub') !== $offsets || $club['assets'] !== $hashes) {
            throw new RuntimeException('Arabic club offsets or files changed.');
        }
    } else {
        $offsets = array_column($items, 'datesub');
        $hashes = $club['assets'];
    }
    if (array_column($items, 'author_alias') !== $authors || array_column($categories, 'parentid') !== [0, 1, 0, 3, 0, 0]) {
        throw new RuntimeException('Club authors or category hierarchy changed.');
    }
    $counts = array_count_values(array_column($items, 'categoryid'));
    foreach ($categories as $category) {
        if ($category['total'] !== $counts[$category['categoryid']]) {
            throw new RuntimeException('Incorrect category total.');
        }
    }
    foreach (['2026-12-18' => '2026-12-17', '2026-12-25' => '2026-12-24'] as $day => $yesterday) {
        $today = new DateTimeImmutable($day, new DateTimeZone('UTC'));
        $times = [];
        foreach ($items as $item) {
            $time = ClubSample::timestamp($item['datesub'], $today);
            if ($item['uid'] !== 0 || $item['status'] !== 2 || $time >= $today->getTimestamp()) {
                throw new RuntimeException('Expected published, named guest articles before the load day.');
            }
            $times[$item['itemid']] = $time;
        }
        if ($times[14] !== max($times) || gmdate('Y-m-d H:i', $times[14]) !== $yesterday . ' 21:30'
            || $times[14] - $times[15] !== 3600) {
            throw new RuntimeException('Club sample does not follow the import day.');
        }
    }
    if (array_column($photos, 'image_id') !== [3, 7, 8] || $files[0]['itemid'] !== 4
        || $files[0]['filename'] !== 'publisher-sample-harbor-walk.zip' || $files[0]['datesub'] !== $items[4]['datesub']) {
        throw new RuntimeException('Incorrect photo or guide assignment.');
    }
    $assets = [$files[0]['filename']];
    foreach ($photos as $photo) {
        $item = $items[$photo['image_id']];
        if ($item['image'] !== $photo['image_id'] || $item['images'] !== (string) $item['image']
            || $photo['image_created'] !== $item['datesub']) {
            throw new RuntimeException('Incorrect article photo.');
        }
        $assets[] = basename($photo['image_name']);
    }
    foreach ($assets as $asset) {
        if (hash_file('sha256', $root . '/testdata/uploads/' . $asset) !== $club['assets'][$asset]) {
            throw new RuntimeException('Missing or changed club upload.');
        }
    }
}

class XoopsUser
{
    public function getGroups(): array
    {
        return [2];
    }

    public function isAdmin(): bool
    {
        return true;
    }
}

define('XOOPS_GROUP_ADMIN', 1);
define('XOOPS_ROOT_PATH', $root);
define('XOOPS_UPLOAD_PATH', sys_get_temp_dir() . '/publisher-' . bin2hex(random_bytes(8)));
$xoopsUser = new XoopsUser();
require $root . '/include/onupdate.php';
foreach ([null, '', '104', '105', '1.04', '1.05'] as $version) {
    if (!publisher_needs_105_update($version)) {
        throw new RuntimeException('Skipped a required 1.05 update.');
    }
}
foreach (['106', '107', '200', '1.06', '2.0.0-RC3', '2.0.0'] as $version) {
    if (publisher_needs_105_update($version)) {
        throw new RuntimeException('Repeated a legacy update for ' . $version);
    }
}
$xoopsDB = new class {
    public object $conn;
    public int $affected_rows = 0;
    public bool $record = true;

    public function prefix(string $name): string
    {
        return 'test_' . $name;
    }

    public function quote(string $value): string
    {
        return "'$value'";
    }

    public function query(string $sql): bool
    {
        return true; // A successful statement without a result set.
    }

    public function isResultSet(mixed $result): bool
    {
        return false;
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
$module = new XoopsModule();
if (!publisher_repair_sample_file($module) || !$xoopsDB->record) {
    throw new RuntimeException('An unavailable folder cannot prove the file is absent.');
}
mkdir($folder, 0700, true);
try {
    // A Publisher administrator can manage the module without being a webmaster.
    define('XOOPS_VAR_PATH', XOOPS_UPLOAD_PATH);
    $sample = XOOPS_UPLOAD_PATH . '/modules/publisher/testdata';
    $export = $sample . '/english/Exports-2026-12-18-10-00-00-12345678';
    $guide = 'publisher-sample-harbor-walk.zip';
    mkdir($export . '/uploads', 0700, true);
    try {
        file_put_contents($export . '/uploads/' . $guide, 'saved guide');
        Yaml::save([], $export . '/publisher_meta.yml');
        Yaml::save([['filename' => $guide]], $export . '/publisher_files.yml');
        try {
            ClubSample::load(new SampleDataStore($xoopsDB, 1, []), $sample, $export);
            throw new RuntimeException('Guide-only import accepted a module administrator.');
        } catch (RuntimeException $error) {
            if (!str_contains($error->getMessage(), 'webmaster') || file_exists($folder . '/' . $guide)) {
                throw $error;
            }
        }
    } finally {
        Filesystem::deleteDirectory(XOOPS_UPLOAD_PATH . '/modules');
    }
    $photo = ClubSample::PHOTOS[0];
    if (ClubSample::removeUnused([$photo => 1], true) !== [$photo]) {
        throw new RuntimeException('Unverified image cleanup should be reported.');
    }
    touch($file);
    $module = new XoopsModule();
    if (!publisher_repair_sample_file($module) || !$xoopsDB->record || $module->error !== '') {
        throw new RuntimeException('Existing upload was not preserved.');
    }
    if (DIRECTORY_SEPARATOR === '/') {
        try {
            chmod($folder, 0400);
            clearstatcache();
            if (!file_exists($file) && (!publisher_repair_sample_file($module) || !$xoopsDB->record)) {
                throw new RuntimeException('An unsearchable folder hid the upload.');
            }
        } finally {
            chmod($folder, 0700);
        }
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
