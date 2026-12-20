<?php declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

use XoopsModules\Publisher\Utility;

define('XOOPS_ROOT_PATH', $argv[1] ?? dirname(__DIR__, 3));
require XOOPS_ROOT_PATH . '/xoops_lib/vendor/autoload.php';
require_once XOOPS_ROOT_PATH . '/class/xoopslists.php';
require dirname(__DIR__) . '/preloads/autoloader.php';

$fixture = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'publisher-wrap-' . bin2hex(random_bytes(8));
define('XOOPS_UPLOAD_PATH', $fixture);
define('PUBLISHER_UPLOAD_PATH', $fixture . DIRECTORY_SEPARATOR . 'publisher');
mkdir(PUBLISHER_UPLOAD_PATH, 0700, true);

function expect(bool $result, string $label): void
{
    if (!$result) {
        throw new RuntimeException($label);
    }
}

$content = PUBLISHER_UPLOAD_PATH . DIRECTORY_SEPARATOR . 'content';
$inside = $content . DIRECTORY_SEPARATOR . 'sample page.html';
$outside = PUBLISHER_UPLOAD_PATH . DIRECTORY_SEPARATOR . 'outside.html';
$directory = $content . DIRECTORY_SEPARATOR . 'archive.html';
$link = $content . DIRECTORY_SEPARATOR . 'linked.html';
$variants = ['draft.HTM', 'layout.tpl', 'note.txt', 'preview.xhtml'];
$importDir = $fixture . DIRECTORY_SEPARATOR . 'legacy';
$importName = 'imported.html';
$importSource = $importDir . DIRECTORY_SEPARATOR . $importName;
$importTarget = $content . DIRECTORY_SEPARATOR . $importName;

try {
    expect(Utility::getPageWrapDirectory() === null, 'Missing content directory');
    expect(Utility::getPageWrapChoices() === [], 'Missing directory has no choices');
    expect(Utility::getPageWrapDirectory(true) === realpath($content), 'Create content directory');
    file_put_contents($inside, 'article fixture');
    file_put_contents($outside, 'unchanged fixture');
    mkdir($directory);
    foreach ($variants as $variant) {
        file_put_contents($content . DIRECTORY_SEPARATOR . $variant, 'fixture');
    }

    $choices = ['draft.HTM', 'layout.tpl', 'preview.xhtml', basename($inside)];
    expect(Utility::getPageWrapChoices() === $choices, 'Only supported regular files appear in the list');

    expect(Utility::getPageWrapFile(basename($inside)) === realpath($inside), 'Regular file');
    expect(Utility::getPageWrapFile('new.html') === null, 'Missing file');
    expect(Utility::getPageWrapFile('new.html', true) === realpath($content) . DIRECTORY_SEPARATOR . 'new.html', 'New upload destination');

    $invalid = [
        basename($directory),
        $outside,
        implode('/', ['..', basename($outside)]),
        implode('/', [basename($directory), '..', basename($inside)]),
        rawurlencode('..' . '/' . basename($outside)),
        basename($inside) . chr(0),
    ];
    foreach ($invalid as $index => $name) {
        expect(Utility::getPageWrapFile($name) === null, 'Existing file check ' . $index);
        expect(Utility::getPageWrapFile($name, true) === null, 'Upload destination check ' . $index);
    }

    if (@symlink($outside, $link)) {
        expect(Utility::getPageWrapFile(basename($link)) === null, 'Linked file');
        expect(Utility::getPageWrapFile(basename($link), true) === null, 'Linked upload destination');
        expect(Utility::getPageWrapChoices() === $choices, 'Linked file is excluded from choices');
        echo "Linked file checks passed.\n";
    } else {
        echo "File symlinks unavailable in this environment.\n";
    }

    mkdir($importDir, 0700);
    file_put_contents($importSource, 'legacy fixture');
    expect(Utility::importPageWrap($importDir, $importName), 'Valid legacy page copied');
    expect(file_get_contents($importTarget) === 'legacy fixture', 'Legacy file contents preserved');
    expect(!Utility::importPageWrap($importDir, $outside), 'Legacy copy requires a valid filename');

    expect(file_get_contents($outside) === 'unchanged fixture', 'Outside file changed');
    echo "Publisher page-wrap file checks passed.\n";
} finally {
    if (is_link($link)) {
        unlink($link);
    }
    foreach ([$inside, $outside, $importSource, $importTarget, ...array_map(static fn (string $file): string => $content . DIRECTORY_SEPARATOR . $file, $variants)] as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
    foreach ([$directory, $content, PUBLISHER_UPLOAD_PATH, $importDir, $fixture] as $dir) {
        if (is_dir($dir)) {
            rmdir($dir);
        }
    }
}
