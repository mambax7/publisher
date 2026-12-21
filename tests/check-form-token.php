<?php declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

use XoopsModules\Publisher\Utility;

define('XOOPS_ROOT_PATH', $argv[1] ?? dirname(__DIR__, 3));
define('_NOPERM', 'Denied');
require XOOPS_ROOT_PATH . '/xoops_lib/vendor/autoload.php';
require XOOPS_ROOT_PATH . '/class/xoopssecurity.php';
require dirname(__DIR__) . '/preloads/autoloader.php';

function redirect_header(string $url, int $delay, string $message): never
{
    throw new RuntimeException($message);
}

session_start();
$xoopsLogger = new class {
    public function addExtra(string $key, string $value): void
    {
    }
};
$xoopsSecurity = new XoopsSecurity();
$valid = $xoopsSecurity->createToken();
foreach ([['GET', $valid], ['POST', null], ['POST', 'wrong'], ['POST', $valid]] as [$method, $value]) {
    $_SERVER['REQUEST_METHOD'] = $method;
    $_POST = $value === null ? [] : ['XOOPS_TOKEN_REQUEST' => $value];
    $accepted = false;
    try {
        Utility::requireFormToken();
        $accepted = true;
    } catch (RuntimeException $error) {
        if ($error->getMessage() !== _NOPERM) {
            throw $error;
        }
    }
    if ($accepted !== ($method === 'POST' && $value === $valid)) {
        throw new RuntimeException('Unexpected form result.');
    }
}
if (Utility::verifyFormToken()) {
    throw new RuntimeException('A submitted token must be single-use.');
}
echo "Form validation passed.\n";

$module = dirname(__DIR__);
$source = file_get_contents($module . '/vote.php');
if (!preg_match("/case 'save':\s*Utility::requireFormToken\(\);/", $source)) {
    throw new RuntimeException('Rating save must use the verified POST guard.');
}
$form = file_get_contents($module . '/templates/publisher_vote.tpl');
if (!str_contains($form, 'method="post"') || !str_contains($form, '<{securityToken}>')
    || substr_count($form, 'name="rating"') !== 33 || !str_contains($form, 'name="itemid" value="<{$item2.itemid}>"')
    || str_contains($form, 'vote.php?op=save')) {
    throw new RuntimeException('Ratings must submit a verified form.');
}
echo "Rating form and handler passed.\n";

$legacy = file_get_contents($module . '/rate.php');
$bar = file_get_contents($module . '/class/Utility.php');
if (!str_contains($legacy, 'Utility::requireFormToken();') || !str_contains($bar, '/rate.php">')
    || str_contains($bar, '/rate.php?') || !str_contains($bar, '->getTokenHTML()')) {
    throw new RuntimeException('Legacy ratings must submit a verified form.');
}

$dispatcher = file_get_contents($module . '/admin/import.php');
if (!preg_match("/case 'importExecute':\s*Utility::requireFormToken\(\);/", $dispatcher)
    || !str_contains($dispatcher, "xoops_getenv('SCRIPT_NAME'), 'post', true")) {
    throw new RuntimeException('The import selector requires a verified form.');
}
foreach (['ams', 'cjaycontent', 'fmcontent', 'news', 'smartsection', 'wfsection', 'xfsection', 'xnews'] as $name) {
    $import = file_get_contents("$module/admin/import/$name.php");
    if (!preg_match('/if \(\'go\' === \$op\) \{\s*Utility::requireFormToken\(\);/', $import)
        || !preg_match('/new \\\\XoopsThemeForm\(.*\'import_form\'.*\'post\', true\);/', $import)) {
        throw new RuntimeException("Expected a verified import form for $name.");
    }
}
foreach (['ajax_rating', 'ajax_upload'] as $name) {
    $source = file_get_contents("$module/include/$name.php");
    if (!str_contains($source, 'if (!Utility::verifyFormToken())')) {
        throw new RuntimeException("Expected AJAX form verification for $name.");
    }
}
$upload = file_get_contents($module . '/class/Form/ItemForm.php');
$rating = file_get_contents($module . '/assets/js/rating.js');
if (!str_contains($upload, '"XOOPS_TOKEN_REQUEST": uploadToken')
    || !str_contains($bar, 'data-rating-url=')
    || !str_contains($rating, 'new FormData(form)')) {
    throw new RuntimeException('AJAX forms must send the form token.');
}
$migration = file_get_contents("$module/admin/migrate.php");
if (!preg_match('/in_array\(\$op, \[\'migrate\', \'confirmwrite\'\], true\)\) \{\s*Utility::requireFormToken\(\);/', $migration)
    || !str_contains($migration, '->getTokenHTML()') || !str_contains($migration, 'xoops_confirm(')) {
    throw new RuntimeException('Migration and schema writes require verified forms.');
}
echo "Import, AJAX and schema form contracts passed.\n";
