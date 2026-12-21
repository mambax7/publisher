<?php declare(strict_types=1);

use XoopsModules\Publisher\Utility;

if (PHP_SAPI !== 'cli') {
    exit;
}

define('XOOPS_ROOT_PATH', $argv[1] ?? dirname(__DIR__, 3));
define('PUBLISHER_URL', 'https://example.invalid/site/modules/publisher');
define('XOOPS_UPLOAD_URL', 'https://example.invalid/site/uploads');
define('XOOPS_UPLOAD_PATH', dirname(__DIR__) . '/assets/images');
require XOOPS_ROOT_PATH . '/xoops_lib/vendor/autoload.php';
require dirname(__DIR__) . '/preloads/autoloader.php';

$image = realpath(XOOPS_UPLOAD_PATH . '/default_image.jpg');
if (!$image) {
    throw new RuntimeException('Missing fixture.');
}
foreach ([XOOPS_UPLOAD_URL, '/site/uploads'] as $base) {
    if (Utility::thumbnailSource($base . '/default_image.jpg') !== $image) {
        throw new RuntimeException('Expected an upload.');
    }
}
foreach (['', 'https://other.invalid/site/uploads/default_image.jpg', '/site/assets/images/default_image.jpg',
    '/site/uploads/missing.jpg', '/site/uploads/../css/rating.css'] as $source) {
    if (Utility::thumbnailSource($source) !== null) {
        throw new RuntimeException('Expected a local upload only.');
    }
}
if (Utility::thumbnailUrl('') !== PUBLISHER_URL . '/assets/images/default_image.jpg') {
    throw new RuntimeException('Expected the static placeholder.');
}
echo "Thumbnail source checks passed.\n";
