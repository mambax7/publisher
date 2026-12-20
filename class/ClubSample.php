<?php declare(strict_types=1);

/**
 * You may not change or alter any portion of this comment or credits
 * of supporting developers from this source code or any supporting source code
 * which is considered copyrighted (c) material of the original comment or credit authors.
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 *
 * @copyright       2000-2026 XOOPS Project (https://xoops.org)
 * @license         GNU GPL 2 (https://www.gnu.org/licenses/old-licenses/gpl-2.0.html)
 * @since           2.5.9
 * @author          Michael Beck (aka Mamba): https://github.com/mambax7
 */

namespace XoopsModules\Publisher;

use DateTimeImmutable;
use RuntimeException;
use Xmf\Database\TableLoad;
use Xmf\Yaml;
use Xoops\Helpers\Utility\Filesystem;
use Xoops\ModuleTools\Internal\PathContainment;
use Xoops\ModuleTools\Internal\SampleDataStore;
use Xoops\ModuleTools\Internal\SampleSets;
use Xoops\ModuleTools\Internal\Webmaster;

final class ClubSample
{
    public const CATEGORY = 'Publisher Harbor Photo Club';
    private const OWNED = 'club_owned';
    private const GUIDE = 'publisher-sample-harbor-walk.zip';
    public const PHOTOS = [
        'publisher-sample-red-rowboat.jpg',
        'publisher-sample-yellow-bicycle.jpg',
        'publisher-sample-moonrise.jpg',
    ];

    public static function timestamp(string $offset, DateTimeImmutable $today): int
    {
        if (!preg_match('/^-([1-9]\d{0,3})d ([01]\d|2[0-3]):([0-5]\d)$/D', $offset, $parts)) {
            throw new RuntimeException('Invalid sample date.');
        }
        return $today->modify("-{$parts[1]} days")->setTime((int) $parts[2], (int) $parts[3])->getTimestamp();
    }

    /** Both packaged sets have relative dates. */
    public static function load(SampleDataStore $store, string $root, string $source): void
    {
        $shipped = in_array($source, [$root . '/english', $root . '/arabic'], true);
        $pairs = $shipped ? [] : SampleDataStore::catalog($root)->uploadPairs($source);
        $files = SampleSets::fixtureFiles($source);
        $meta = isset($files['publisher_meta']) ? Yaml::readWrapped($files['publisher_meta']) : null;
        $attachments = isset($files['publisher_files']) ? Yaml::readWrapped($files['publisher_files']) : null;
        if (!is_array($meta) || !is_array($attachments)) {
            throw new RuntimeException('Missing or invalid Publisher metadata or file records.');
        }
        $photos = array_intersect(self::PHOTOS, array_column($meta, 'metakey'));
        if (($shipped || $photos || $pairs) && !Webmaster::isCurrentUser()) {
            throw new RuntimeException('A webmaster must import the club uploads.');
        }
        if (!$shipped && in_array(self::GUIDE, array_column($attachments, 'filename'), true)) {
            self::checkGuide($source);
        }
        if (!$shipped && !$photos) {
            if (in_array(self::OWNED, array_column($meta, 'metakey'), true)) {
                throw new RuntimeException('Missing club image references.');
            }
            self::loadTables($store, $source, $pairs);
            return;
        }
        $today = new DateTimeImmutable('today');
        $directory = XOOPS_VAR_PATH . '/data/publisher-' . bin2hex(random_bytes(12));
        if (!mkdir($directory, 0700)) {
            throw new RuntimeException('Cannot stage the Publisher sample.');
        }
        $created = [];
        try {
            $items = Yaml::readWrapped($files['publisher_items']);
            if ($shipped) {
                foreach ($items as $i => $row) {
                    $items[$i]['datesub'] = self::timestamp($row['datesub'], $today);
                }
                foreach ($attachments as $i => $row) {
                    $attachments[$i]['datesub'] = self::timestamp($row['datesub'], $today);
                }
                $categories = Yaml::readWrapped($files['publisher_categories']);
                foreach ($categories as $i => $row) {
                    $categories[$i]['created'] = self::timestamp($row['created'], $today);
                }
                self::write($directory, 'publisher_categories', $categories);
                self::write($directory, 'publisher_files', $attachments);
            }
            $assets = $photos;
            // A labeled export carries its own ZIP, including any changes made by the owner.
            if ($shipped) {
                $assets[] = self::GUIDE;
            }
            self::checkFiles($root, $assets);
            // A snapshot can be saved under a different site language.
            $language = (array_column($meta, 'metavalue', 'metakey')['club_language'] ?? '') === 'arabic' ? 'arabic' : 'english';
            $saved = !$shipped && isset($files['image'], $files['imagecategory']);
            if (!$shipped && !$saved && (isset($files['image']) || isset($files['imagecategory']))) {
                throw new RuntimeException('Incomplete Publisher image snapshot.');
            }
            self::mapPhotos($saved ? $source : $root . '/' . $language, $meta, $items, $created, $shipped ? $today : null);
            self::write($directory, 'publisher_items', $items);
            self::write($directory, 'publisher_meta', $meta);
            foreach ($files as $file) {
                $target = $directory . '/' . basename($file);
                if (!is_file($target) && !copy($file, $target)) {
                    throw new RuntimeException('Cannot stage a Publisher sample table.');
                }
            }
            self::loadTables($store, $directory, $pairs, $root . '/uploads', $assets);
        } catch (\Throwable $failure) {
            // Image Manager assigns IDs before ModuleTools can validate the staged rows.
            if ($created) {
                try {
                    $failed = self::removeUnused($created, true);
                } catch (\Throwable) {
                    // Verification stopped early. Include all candidates for manual review.
                    $failed = array_keys($created);
                }
                if ($failed) {
                    throw new RuntimeException(
                        $failure->getMessage() . ' Check these Image Manager records after rollback: ' . implode(', ', $failed),
                        0,
                        $failure
                    );
                }
            }
            throw $failure;
        } finally {
            Filesystem::deleteDirectory($directory);
        }
    }

    /** Track writes separately from Image Manager IDs, including partial copies. */
    private static function loadTables(SampleDataStore $store, string $directory, array $pairs, ?string $club = null, array $assets = []): void
    {
        if ($club !== null) {
            $pairs[] = [$club, XOOPS_UPLOAD_PATH . '/publisher'];
        }
        $created = [];
        try {
            $store->loadLocked($directory, xoops_getHandler('groupperm'), static function () use ($pairs, $club, $assets, &$created): void {
                foreach ($pairs as [$source, $destination]) {
                    self::copyUploads($source, $destination, $source === $club ? $assets : null, $created);
                }
            });
        } catch (\Throwable $failure) {
            $failed = false;
            foreach ($created as $path => $hash) {
                if (is_string($hash) && is_file($path) && !PathContainment::isLink($path)
                    && !PathContainment::isLink(XOOPS_UPLOAD_PATH . '/publisher')
                    && Filesystem::isWithin($path, XOOPS_UPLOAD_PATH . '/publisher')
                    && hash_file('sha256', $path) === $hash
                    && !@unlink($path) && file_exists($path)) {
                    $failed = true;
                }
            }
            if ($failed) {
                throw new RuntimeException('Could not roll back the Publisher uploads.', 0, $failure);
            }
            throw $failure;
        }
    }

    private static function copyUploads(string $source, string $destination, ?array $assets, array &$created): void
    {
        $missing = [];
        $skip = static function (string $path, bool $dir) use ($destination, $assets, &$missing): bool {
            if (!$dir && basename($path) === 'index.php') {
                return true;
            }
            if ($assets !== null && ($dir || !in_array($path, $assets, true))) {
                return true;
            }
            $target = $destination . '/' . $path;
            if (!$dir && !file_exists($target) && !PathContainment::isLink($target)) {
                $missing[str_replace('\\', '/', $target)] = true;
            }
            return false;
        };
        $record = static function (string $path) use (&$missing, &$created): void {
            if (isset($missing[str_replace('\\', '/', $path)])) {
                $created[$path] = hash_file('sha256', $path);
            }
        };
        if (!PathContainment::isSafePath($source) || !PathContainment::isSafePath($destination)
            || !Filesystem::copyDirectory($source, $destination, [
                'links' => 'fail', 'dirMode' => 0755, 'skip' => $skip, 'onFile' => $record,
            ])) {
            throw new RuntimeException('Could not copy the Publisher uploads.');
        }
    }

    private static function write(string $directory, string $table, array $rows): void
    {
        $yaml = Yaml::dump($rows);
        if (!is_string($yaml) || file_put_contents($directory . '/' . $table . '.yml', $yaml) !== strlen($yaml)) {
            throw new RuntimeException('Could not write the Publisher sample.');
        }
    }

    private static function checkGuide(string $source): void
    {
        $saved = $source . '/uploads/' . self::GUIDE;
        $target = XOOPS_UPLOAD_PATH . '/publisher/' . self::GUIDE;
        if (!is_file($saved) || PathContainment::isLink($target)
            || (file_exists($target) && (!is_file($target) || hash_file('sha256', $saved) !== hash_file('sha256', $target)))) {
            throw new RuntimeException('The saved guide is missing or conflicts with an existing upload.');
        }
    }

    private static function checkFiles(string $root, array $assets): void
    {
        $manifest = json_decode(file_get_contents($root . '/english/manifest.json'), true, flags: JSON_THROW_ON_ERROR);
        $destination = XOOPS_UPLOAD_PATH . '/publisher';
        foreach ($assets as $name) {
            $hash = $manifest['assets'][$name] ?? null;
            $source = $root . '/uploads/' . $name;
            $target = $destination . '/' . $name;
            if (!$hash || PathContainment::isLink($destination) || PathContainment::isLink($target)
                || PathContainment::isLink($source) || !is_file($source) || hash_file('sha256', $source) !== $hash
                || (file_exists($target) && (!is_file($target) || hash_file('sha256', $target) !== $hash))) {
                throw new RuntimeException('A club file is missing or conflicts with an existing upload.');
            }
        }
    }

    /** Image Manager IDs are site-specific. Publisher metadata travels with labeled exports. */
    private static function mapPhotos(string $root, array &$meta, array &$items, array &$created, ?DateTimeImmutable $today): void
    {
        $category = Yaml::readWrapped($root . '/imagecategory.yml')[0];
        if ($category['imgcat_name'] !== self::CATEGORY || $category['imgcat_storetype'] !== 'file') {
            throw new RuntimeException('Invalid club image category.');
        }
        $categoryId = self::imageRecord('imagecategory', 'imgcat', $category, $created);
        $images = array_column(Yaml::readWrapped($root . '/image.yml'), null, 'image_name');
        $dates = array_column($items, 'datesub', 'image');
        // A saved set cannot confer ownership of IDs on the receiving site.
        $meta = array_values(array_filter($meta, static fn ($row) => $row['metakey'] !== self::OWNED));
        $registered = [self::CATEGORY => $categoryId];
        $map = [];
        foreach ($meta as $i => $row) {
            if (!in_array($row['metakey'], self::PHOTOS, true)) {
                continue;
            }
            $image = $images['publisher/' . $row['metakey']] ?? null;
            if (!$image || $image['image_mimetype'] !== 'image/jpeg' || (int) $image['imgcat_id'] !== (int) $category['imgcat_id']) {
                throw new RuntimeException('Invalid club image snapshot.');
            }
            $image['imgcat_id'] = $categoryId;
            if ($today !== null) {
                $image['image_created'] = self::timestamp($image['image_created'], $today);
            } elseif (!is_numeric($image['image_created'])) {
                // Older table-only snapshots have no Image Manager dates.
                $image['image_created'] = (int) ($dates[$row['metavalue']] ?? time());
            }
            $id = self::imageRecord('image', 'image', $image, $created);
            $registered[$row['metakey']] = $id;
            $map[(int) $row['metavalue']] = $id;
            $meta[$i]['metavalue'] = (string) $id;
        }
        $owned = $created + array_intersect_assoc(self::ownedRecords(), $registered);
        $meta[] = ['metakey' => self::OWNED, 'metavalue' => json_encode($owned, JSON_THROW_ON_ERROR)];
        foreach ($items as $i => $item) {
            $items[$i]['image'] = $map[$item['image']] ?? $item['image'];
            $ids = explode('|', (string) $item['images']);
            $items[$i]['images'] = implode('|', array_map(static fn ($id) => $map[$id] ?? $id, $ids));
        }
    }

    private static function imageRecord(string $table, string $prefix, array $row, array &$created): int
    {
        $db = $GLOBALS['xoopsDB'];
        $id = $prefix . '_id';
        $name = $prefix . '_name';
        $sql = 'SELECT * FROM ' . $db->prefix($table) . " WHERE $name = " . $db->quote($row[$name]);
        $result = $db->query($sql);
        if (!$db->isResultSet($result)) {
            throw new RuntimeException('Could not check the Image Manager records.');
        }
        if ($existing = $db->fetchArray($result)) {
            if ($existing[$name] !== $row[$name] || $db->getRowsNum($result) !== 1
                || ($table === 'image' && (int) $existing['imgcat_id'] !== $row['imgcat_id'])
                || ($table === 'imagecategory' && $existing['imgcat_storetype'] !== 'file')) {
                throw new RuntimeException('An existing image conflicts with the club sample.');
            }
            return (int) $existing[$id];
        }
        unset($row[$id]);
        if (TableLoad::loadTableFromArray($table, [$row]) !== 1) {
            throw new RuntimeException('Could not register a club image.');
        }
        $created[basename($row[$name])] = (int) $db->getInsertId();
        return $created[basename($row[$name])];
    }

    /** @return array<string, int> Local Image Manager records created by the sample. */
    public static function ownedRecords(): array
    {
        $rows = TableLoad::extractRows('publisher_meta', new \Criteria('metakey', self::OWNED));
        if ($rows === false) {
            throw new RuntimeException('Could not check club image ownership.');
        }
        return json_decode($rows[0]['metavalue'] ?? '[]', true, flags: JSON_THROW_ON_ERROR);
    }

    /** Clear metadata last so a failed or interrupted cleanup can be retried. */
    public static function finishClear(): array
    {
        $db = $GLOBALS['xoopsDB'];
        $items = $db->prefix('publisher_items');
        $files = $db->prefix('publisher_files');
        $result = $db->query("SELECT 1 FROM $items UNION ALL SELECT 1 FROM $files LIMIT 1");
        if (!$db->isResultSet($result) || $db->fetchArray($result)) {
            throw new RuntimeException('Could not confirm empty Publisher tables. Retry the clear.');
        }
        $failed = self::removeUnused(self::ownedRecords());
        $keep = $failed ? ' WHERE metakey <> ' . $db->quote(self::OWNED) : '';
        if (!$db->exec('DELETE FROM ' . $db->prefix('publisher_meta') . $keep)) {
            throw new RuntimeException('Could not clear the Publisher metadata.');
        }
        return $failed;
    }

    /** Recheck references under the module lock after the table clear. */
    public static function removeUnused(array $created, bool $rollback = false): array
    {
        $db = $GLOBALS['xoopsDB'];
        $destination = XOOPS_UPLOAD_PATH . '/publisher';
        if (PathContainment::isLink($destination)) {
            return $rollback ? array_keys($created) : ['Publisher uploads'];
        }
        $images = $db->prefix('image');
        $categories = $db->prefix('imagecategory');
        $items = $db->prefix('publisher_items');
        $files = $db->prefix('publisher_files');
        $category = $db->quote(self::CATEGORY);
        $failed = [];
        foreach ([...self::PHOTOS, self::GUIDE] as $name) {
            if ($rollback && !isset($created[$name])) {
                continue;
            }
            $path = $destination . '/' . $name;
            $original = dirname(__DIR__) . '/testdata/uploads/' . $name;
            if (PathContainment::isLink($path) || (file_exists($path) && (!is_file($path)
                || !is_string($hash = @hash_file('sha256', $original)) || @hash_file('sha256', $path) !== $hash))) {
                if ($rollback) {
                    $failed[] = $name;
                }
                continue;
            }
            $image = $db->quote('publisher/' . $name);
            $used = $db->query("SELECT 1 FROM $files WHERE filename = " . $db->quote($name) .
                " UNION ALL SELECT 1 FROM $images i JOIN $items p ON p.image = i.image_id
                OR FIND_IN_SET(i.image_id, REPLACE(p.images, '|', ',')) WHERE i.image_name = $image LIMIT 1");
            if (!$db->isResultSet($used)) {
                $failed[] = $name;
                continue;
            }
            if ($db->fetchArray($used)) {
                if ($rollback) {
                    $failed[] = $name;
                }
                continue;
            }
            $onlyCreated = ' AND i.image_id = ' . (int) ($created[$name] ?? 0);
            if (isset($created[$name]) && $name !== self::GUIDE && !$db->exec("DELETE i FROM $images i JOIN $categories c ON i.imgcat_id = c.imgcat_id
                WHERE BINARY c.imgcat_name = $category AND BINARY i.image_name = $image$onlyCreated")) {
                $failed[] = $name;
                continue;
            }
            if ($rollback) {
                if ($db->getAffectedRows() !== 1) {
                    $failed[] = $name;
                }
                continue;
            }
            $used = $db->query("SELECT 1 FROM $images WHERE image_name = $image LIMIT 1");
            if (!$db->isResultSet($used) || (!$db->fetchArray($used) && is_file($path) && !@unlink($path) && file_exists($path))) {
                $failed[] = $name;
            }
        }
        if (!isset($created[self::CATEGORY])) {
            return $failed;
        }
        $onlyCreated = ' AND c.imgcat_id = ' . (int) $created[self::CATEGORY];
        if (!$db->exec("DELETE c FROM $categories c LEFT JOIN $images i ON i.imgcat_id = c.imgcat_id
            WHERE BINARY c.imgcat_name = $category AND i.image_id IS NULL$onlyCreated") || ($rollback && $db->getAffectedRows() !== 1)) {
            $failed[] = self::CATEGORY;
        }
        return $failed;
    }
}
