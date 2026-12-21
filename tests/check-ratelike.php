<?php declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

use XoopsModules\Publisher\Constants;

define('XOOPS_ROOT_PATH', $argv[1] ?? dirname(__DIR__, 3));
define('XOOPS_GROUP_ADMIN', 1);
define('_NOPERM', 'Denied');
define('_MA_PUBLISHER_RATING_VOTE_THANKS', 'Saved');
require XOOPS_ROOT_PATH . '/xoops_lib/vendor/autoload.php';
require XOOPS_ROOT_PATH . '/class/xoopssecurity.php';
require XOOPS_ROOT_PATH . '/class/criteria.php';
require dirname(__DIR__) . '/preloads/autoloader.php';

function redirect_header(string $url, int $delay, string $message): never
{
    throw new DomainException($message);
}

session_start();
$xoopsLogger = new class {
    public function addExtra(string $key, string $value): void
    {
    }
};
$xoopsSecurity = new XoopsSecurity();
$xoopsUser = new class {
    public function getGroups(): array
    {
        return [XOOPS_GROUP_ADMIN];
    }
};
$helper = new class {
    public array $saved = [];
    private array $fields = [];

    public function getHandler(string $name): self
    {
        return $this;
    }

    public function get(int $id): self
    {
        return $this;
    }

    public function votetype(): int
    {
        return Constants::RATING_5STARS;
    }

    public function getItemRating5(): array
    {
        return ['voted' => false, 'uid' => 2, 'ip' => '192.0.2.1'];
    }

    public function create(): self
    {
        return $this;
    }

    public function setVar(string $key, mixed $value): void
    {
        $this->fields[$key] = $value;
    }

    public function getVar(string $key): mixed
    {
        return $this->fields[$key];
    }

    public function insert(self $vote): bool
    {
        $this->saved[] = [$vote->getVar('itemid'), $vote->getVar('rate')];
        return true;
    }

    public function getCount(): int
    {
        return count($this->saved);
    }

    public function getAll(): array
    {
        return [$this];
    }
};

// Exercise the two entry scripts without bootstrapping an installed site.
$dir = sys_get_temp_dir() . '/publisher-rating-' . bin2hex(random_bytes(8));
mkdir($dir, 0700);
try {
    touch("$dir/header.php");
    touch("$dir/footer.php");
    foreach (['ratelike.php', 'vote.php'] as $script) {
        copy(dirname(__DIR__) . '/' . $script, "$dir/$script");
    }
    $_SERVER['REQUEST_METHOD'] = 'POST';
    foreach ([false, true] as $valid) {
        $_REQUEST = $_POST = [
            'op' => 'save',
            'id' => 5,
            'source' => Constants::TABLE_ARTICLE,
            'rating' => 4,
            'XOOPS_TOKEN_REQUEST' => $valid ? $xoopsSecurity->createToken() : 'wrong',
        ];
        try {
            require "$dir/ratelike.php";
            throw new RuntimeException('The rating did not finish with a redirect.');
        } catch (DomainException $result) {
            if ($result->getMessage() !== ($valid ? _MA_PUBLISHER_RATING_VOTE_THANKS : _NOPERM)
                || $helper->saved !== ($valid ? [[5, 4]] : [])) {
                throw new RuntimeException('Unexpected rating result.');
            }
        }
    }
} finally {
    foreach (['header.php', 'footer.php', 'ratelike.php', 'vote.php'] as $script) {
        if (is_file("$dir/$script")) {
            unlink("$dir/$script");
        }
    }
    rmdir($dir);
}
echo "Legacy rating refused and accepted submissions passed.\n";
