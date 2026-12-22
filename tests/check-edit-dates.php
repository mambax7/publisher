<?php

declare(strict_types=1);

use XoopsModules\Publisher\Utility;

if (PHP_SAPI !== 'cli') {
    exit;
}

define('XOOPS_ROOT_PATH', $argv[1] ?? dirname(__DIR__, 3));
define('XOOPS_TRUST_PATH', XOOPS_ROOT_PATH . '/xoops_lib');
date_default_timezone_set('UTC');
$loader = require XOOPS_TRUST_PATH . '/vendor/autoload.php';
$loader->setClassMapAuthoritative(false);
$loader->addPsr4('XoopsModules\\Publisher\\', dirname(__DIR__) . '/class');
require XOOPS_ROOT_PATH . '/include/functions.php';
require XOOPS_ROOT_PATH . '/language/english/global.php';
require XOOPS_ROOT_PATH . '/language/english/locale.php';

$GLOBALS['xoopsConfig'] = ['server_TZ' => -2, 'default_TZ' => 0, 'language' => 'english'];
$cases = [
    'midnight' => [['date' => '02/29/2028', 'time' => '0'], strtotime('2028-02-28 16:30:00')],
    'last second' => [['date' => '02/29/2028', 'time' => 86399], strtotime('2028-02-29 16:29:59')],
    'empty date' => [['date' => '', 'time' => '0'], null],
    'unparsable date' => [['date' => 'tomorrow', 'time' => '0'], null],
    'invalid calendar date' => [['date' => '02/30/2028', 'time' => '0'], null],
    'out of range' => [['date' => '02/29/2028', 'time' => '86400'], null],
    'negative' => [['date' => '02/29/2028', 'time' => -1], null],
    'fraction' => [['date' => '02/29/2028', 'time' => 1.5], null],
    'missing time' => [['date' => '02/29/2028'], null],
    'missing date' => [['time' => '0'], null],
    'nested date' => [['date' => ['02/29/2028'], 'time' => '0'], null],
    'absent field' => [null, null],
];
foreach (['datesub', 'dateexpire'] as $field) {
    foreach ($cases as $label => [$input, $expected]) {
        $_POST = $input === null ? [] : [$field => $input];
        if (Utility::articleDateFromRequest($field, 5.5, 0) !== $expected) {
            throw new RuntimeException("Unexpected result for $field ($label).");
        }
    }
}
echo "Article date parsing passed (" . (2 * count($cases)) . " cases).\n";

$expiry = ['dateexpire' => ['date' => '02/29/2028', 'time' => '0']];
$expiryCases = [
    'unauthorized edit with field omitted' => [false, [], null],
    'unauthorized clear' => [false, ['use_expire_yn' => '0'], null],
    'authorized edit with field omitted' => [true, $expiry, null],
    'authorized clear' => [true, ['use_expire_yn' => '0'] + $expiry, 0],
    'authorized update' => [true, ['use_expire_yn' => '1'] + $expiry, strtotime('2028-02-28 16:30:00')],
    'unauthorized update' => [false, ['use_expire_yn' => '1'] + $expiry, null],
    'malformed opt-in' => [true, ['use_expire_yn' => 'invalid'] + $expiry, null],
    'array opt-in' => [true, ['use_expire_yn' => ['0']] + $expiry, null],
    'authorized invalid date' => [true, ['use_expire_yn' => '1'], null],
    'new article with missing expiry date' => [true, ['use_expire_yn' => '1'], 0, null],
    'new article with invalid expiry date' => [true, ['use_expire_yn' => '1', 'dateexpire' => ['date' => 'invalid', 'time' => '0']], 0, null],
];
foreach ($expiryCases as $label => $case) {
    [$allowed, $post, $expected, $stored] = $case + [3 => 123456789];
    $_POST = $post;
    if (Utility::articleExpiryFromRequest($allowed, 5.5, $stored) !== $expected) {
        throw new RuntimeException("Unexpected expiry change ($label).");
    }
}
echo "Article expiry authorization passed (" . count($expiryCases) . " cases).\n";
