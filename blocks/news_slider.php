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
 * News Slider block — shows the latest published articles as responsive cards.
 *
 * Replaces the former theme-level news-slider.tpl, which fetched Publisher items
 * with an inline-PHP block (removed: the PHP-in-template tag no longer compiles
 * under Smarty 4/5). Data fetching now lives here; the template only iterates.
 *
 * @copyright       2000-2026 XOOPS Project (https://xoops.org)
 * @license         https://www.fsf.org/copyleft/gpl.html GNU public license
 */

use XoopsModules\Publisher\{
    BlockForm,
    Constants,
    Helper,
    ItemHandler
};

require_once \dirname(__DIR__) . '/include/common.php';

/**
 * @param array $options array(0 => number of items to show)
 *
 * @return array
 */
function publisher_news_slider_show($options)
{
    $helper = Helper::getInstance();
    /** @var ItemHandler $itemHandler */
    $itemHandler = $helper->getHandler('Item');

    $limit = (int) ($options[0] ?? 3);
    if ($limit < 1) {
        $limit = 3;
    }

    // Non-admins only see items whose publish date has passed (mirrors items_new).
    $criteria = null;
    if (!$helper->isUserAdmin()) {
        $criteria = new \CriteriaCompo();
        $criteria->add(new \Criteria('datesub', time(), '<='));
    }

    $itemsObj = $itemHandler->getItems($limit, 0, [Constants::PUBLISHER_STATUS_PUBLISHED], -1, 'datesub', 'DESC', '', true, $criteria, 'none');

    $block = ['items' => []];
    foreach ($itemsObj as $itemObj) {
        // Main image, falling back to the shared placeholder (parity with the old template).
        $image  = XOOPS_URL . '/uploads/blank.gif';
        $images = $itemObj->getImages();
        if (isset($images['main']) && is_object($images['main'])) {
            $image = XOOPS_URL . '/uploads/' . $images['main']->getVar('image_name');
        }

        $block['items'][] = [
            'itemid' => $itemObj->itemid(),
            'title'  => $itemObj->getTitle(),
            'body'   => $itemObj->body(),
            'votes'  => $itemObj->votes(),
            'image'  => $image,
        ];
    }

    return $block;
}

/**
 * @param array $options
 *
 * @return string
 */
function publisher_news_slider_edit($options)
{
    xoops_load('XoopsFormLoader');

    $form     = new BlockForm();
    $limitEle = new \XoopsFormText(_MB_PUBLISHER_DISP, 'options[0]', 10, 255, (int) ($options[0] ?? 3));
    $form->addElement($limitEle);

    return $form->render();
}
