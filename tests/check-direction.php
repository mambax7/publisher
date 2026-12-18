<?php declare(strict_types=1);

use XoopsModules\Publisher\Utility;

if (PHP_SAPI !== 'cli') {
    exit;
}
define('XOOPS_ROOT_PATH', $argv[1] ?? dirname(__DIR__, 3));
require XOOPS_ROOT_PATH . '/xoops_lib/vendor/autoload.php';
require dirname(__DIR__) . '/preloads/autoloader.php';

$untouched = <<<'HTML'
<!-- <blockquote> --><textarea><blockquote></textarea><script>let s = '<blockquote>';</script>
<span title="a > <blockquote>">Text</span><blockquote-other>Text</blockquote-other>
<blockquote DIR = 'rtl'>نادي</blockquote><blockquote dir=ltr>Club</blockquote>
HTML;
$attributes = ' data-dir="ltr" title="a > b dir=rtl" cite=' . str_repeat('a', 200000);
$body = $untouched . '<BLOCKQUOTE' . $attributes . '>نادي</BLOCKQUOTE>';
$expected = $untouched . '<BLOCKQUOTE dir="auto"' . $attributes . '>نادي</BLOCKQUOTE>';
$body .= '<p>Club</p><p>نادي</p><ol><li>First</li></ol><div dir="rtl">نادي</div>';
$expected .= '<p dir="auto">Club</p><p dir="auto">نادي</p><ol><li dir="auto">First</li></ol><div dir="rtl">نادي</div>';
if (Utility::articleDirection($body) !== $expected || Utility::articleDirection($expected) !== $expected) {
    throw new RuntimeException('Direction must preserve body content and remain stable on repeated rendering.');
}
echo "Publisher direction checks passed.\n";
