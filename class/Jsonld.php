<?php declare(strict_types=1);

namespace XoopsModules\Publisher;

/**
 * Describes the public pages of Publisher for search engines (schema.org as JSON-LD).
 *
 * The data depends only on the page and never on the person who reads it. What is not known is left out:
 * there is no change date in the database, for example.
 */
class Jsonld
{
    public $website = [];

    /**
     * A person as shown to every visitor: the name, and nothing else.
     */
    public static function getAuthor(\XoopsUser $xoopsUser)
    {
        $realName = Helper::getInstance()
                          ->getConfig('format_realname') ? self::text((string)$xoopsUser->getVar('name')) : '';

        return ['@type' => 'Person', 'name' => '' !== $realName ? $realName : self::text((string)$xoopsUser->getVar('uname'))];
    }

    /**
     * The page with the articles of one author.
     *
     * @param \XoopsUser|null $xoopsUser the author of the articles
     */
    public static function getAuthoritem($xoopsUser, array $xoopsConfig, string $xoops_url)
    {
        if (!$xoopsUser instanceof \XoopsUser) {
            return '';
        }
        $url = Helper::getInstance()
                     ->url('author_items.php?uid=' . (int)$xoopsUser->getVar('uid'));

        return self::script([
            '@type'      => 'ProfilePage',
            '@id'        => $url . '#page',
            'url'        => $url,
            'mainEntity' => self::getAuthor($xoopsUser),
            'publisher'  => self::getOrganization($xoopsConfig, XOOPS_URL),
        ]);
    }

    public static function getCategory(Category $categoryObj)
    {
        return self::script([
            '@type'       => 'CollectionPage',
            '@id'         => $categoryObj->getCategoryUrl() . '#page',
            'url'         => $categoryObj->getCategoryUrl(),
            'name'        => self::text((string)$categoryObj->getVar('name')),
            'description' => self::text((string)$categoryObj->getVar('description'), 300),
            'publisher'   => self::getOrganization($GLOBALS['xoopsConfig'], XOOPS_URL),
        ]);
    }

    /**
     * @param \XoopsUser|null $xoopsUser no longer used: the author belongs to the article, not to the reader
     */
    public static function getArticle(Item $itemObj, Category $categoryObj, ?\XoopsUser $xoopsUser = null, ?Helper $helper = null)
    {
        $url    = $itemObj->getItemUrl();
        $date   = (int)$itemObj->getVar('datesub');
        // The name only when the page shows it too
        $showAuthor = (bool)($helper ?? Helper::getInstance())->getConfig('item_disp_who_link');
        $hasAuthor  = '' !== (string)$itemObj->author_alias() || (int)$itemObj->uid() > 0;
        $author     = $showAuthor && $hasAuthor ? self::text((string)$itemObj->posterName()) : '';

        return [
            '@type'            => 'Article',
            '@id'              => $url . '#article',
            'url'              => $url,
            'mainEntityOfPage' => $url,
            'headline'         => self::text((string)$itemObj->getTitle()),
            'description'      => self::text((string)$itemObj->getSummary(), 300),
            'articleSection'   => self::text((string)$categoryObj->getVar('name')),
            'datePublished'    => $date > 0 ? \gmdate('Y-m-d\TH:i:s\Z', $date) : null,
            'author'           => '' !== $author ? ['@type' => 'Person', 'name' => $author] : null,
            'image'            => (string)$itemObj->getMainImage()['image_path'],
            'commentCount'     => (int)$itemObj->comments() ?: null,
        ];
    }

    public static function getOrganization(array $xoopsConfig, string $xoops_url)
    {
        return [
            '@type'  => 'Organization',
            '@id'    => $xoops_url . '/#organization',
            'name'   => self::text((string)($xoopsConfig['sitename'] ?? '')),
            'slogan' => self::text((string)($xoopsConfig['slogan'] ?? '')),
            'url'    => $xoops_url . '/',
        ];
    }

    public static function getWebsite($xoopsConfig, $xoops_url)
    {
        return [
            '@type' => 'WebSite',
            '@id'   => $xoops_url . '/#website',
            'name'  => self::text((string)($xoopsConfig['sitename'] ?? '')),
            'url'   => $xoops_url . '/',
        ];
    }

    /**
     * @param \XoopsUser|null $xoopsUser no longer used
     */
    public static function getIndex($xoopsConfig, $xoopsUser, $xoops_url)
    {
        $helper = Helper::getInstance();

        return self::script([
            '@type'     => 'CollectionPage',
            '@id'       => $helper->url('index.php') . '#page',
            'url'       => $helper->url('index.php'),
            'name'      => self::text((string)$helper->getModule()
                                                     ->getVar('name')),
            'isPartOf'  => self::getWebsite($xoopsConfig, XOOPS_URL),
            'publisher' => self::getOrganization($xoopsConfig, XOOPS_URL),
        ]);
    }

    public static function getItem(Item $itemObj, Category $categoryObj): string
    {
        return self::script(self::getArticle($itemObj, $categoryObj) + ['publisher' => self::getOrganization($GLOBALS['xoopsConfig'], XOOPS_URL)]);
    }

    /**
     * One script element, or nothing when the preference is off.
     *
     * @param array<string, mixed> $node
     */
    private static function script(array $node): string
    {
        if (!Helper::getInstance()
                   ->getConfig('generate_jsonld')) {
            return '';
        }
        // JSON_HEX_TAG and JSON_HEX_AMP: a text can never end the script element.
        $json = \json_encode(
            ['@context' => 'https://schema.org'] + self::filled($node),
            \JSON_HEX_TAG | \JSON_HEX_AMP | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_INVALID_UTF8_SUBSTITUTE
        );

        return false === $json ? '' : '<script type="application/ld+json">' . $json . '</script>';
    }

    /**
     * Leave out what is empty: an empty value would be a wrong statement.
     */
    private static function filled(array $values): array
    {
        $values = \array_map(static fn($value) => \is_array($value) ? self::filled($value) : $value, $values);

        return \array_filter($values, static fn($value): bool => null !== $value && '' !== $value && [] !== $value);
    }

    /**
     * HTML for the page as plain text.
     */
    private static function text(string $html, int $maxLength = 0): string
    {
        $text = \html_entity_decode(\strip_tags((string)\preg_replace('/<(br|\/p|\/div|\/li|\/h\d)\b/i', ' $0', $html)), \ENT_QUOTES | \ENT_HTML5, 'UTF-8');
        $text = \trim((string)\preg_replace('/\s+/u', ' ', $text));

        return $maxLength > 0 && \mb_strlen($text) > $maxLength ? \rtrim(\mb_substr($text, 0, $maxLength - 1)) . '…' : $text;
    }
}
