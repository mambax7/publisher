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
 * @since           1.0
 * @author          Kazumi Ono (AKA onokazu)
 * @author          XOOPS Project
 */

use Xmf\Module\Admin;
use Xmf\Request;

use XoopsModules\Publisher\{
    Common\Migrate,
    Utility
};

/** @var Admin $adminObject */
/** @var Migrate $migrator */
require_once __DIR__ . '/admin_header.php';
$op = Request::getCmd('op', 'show', 'POST');
foreach (['show', 'migrate', 'schema'] as $button) {
    if (Request::hasVar($button, 'POST')) {
        $op = $button;
        break;
    }
}
if (in_array($op, ['migrate', 'confirmwrite'], true)) {
    Utility::requireFormToken();
}

xoops_cp_header();
$adminObject->displayNavigation(basename(__FILE__));
$token = $GLOBALS['xoopsSecurity']->getTokenHTML();
echo <<<EOF
    <form method="post" action="migrate.php" class="form-inline">
    {$token}
    <div class="form-group">
    <input name="show" class="btn btn-default" type="submit" value="Show SQL">
    </div>
    <div class="form-group">
    <input name="migrate" class="btn btn-default" type="submit" value="Do Migration">
    </div>
    <div class="form-group">
    <input name="schema" class="btn btn-default" type="submit" value="Write Schema">
    </div>
    </form>
EOF;

$migrator = new Migrate();
$message = '';

switch ($op) {
    case 'show':
    default:
        $queue = $migrator->getSynchronizeDDL();
        if (!empty($queue)) {
            echo "<pre>\n";
            foreach ($queue as $line) {
                echo $line . ";\n";
            }
            echo "</pre>\n";
        }
        break;
    case 'migrate':
        $message = $migrator->synchronizeSchema()
            ? constant('_CO_' . $moduleDirNameUpper . '_MIGRATE_OK')
            : _CO_PUBLISHER_ERROR;
        break;
    case 'schema':
        xoops_confirm(['op' => 'confirmwrite'], 'migrate.php', constant('_CO_' . $moduleDirNameUpper . '_' . 'MIGRATE_WARNING'), constant('_CO_' . $moduleDirNameUpper . '_' . 'CONFIRM'));
        break;
    case 'confirmwrite':
        $message = $migrator->saveCurrentSchema()
            ? constant('_CO_' . $moduleDirNameUpper . '_MIGRATE_SCHEMA_OK')
            : _CO_PUBLISHER_ERROR;
        break;
}

echo "<div>$message</div>";

require_once __DIR__ . '/admin_footer.php';
