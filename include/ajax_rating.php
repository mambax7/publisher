<?php declare(strict_types=1);
/*
 Page:           rpc.php
 Created:        Aug 2006
 Last Mod:       Mar 18 2007
 This page handles the 'AJAX' type response if the user
 has Javascript enabled.
 ---------------------------------------------------------
 ryan masuga, masugadesign.com
 ryan@masugadesign.com
 Licensed under a Creative Commons Attribution 3.0 License.
 https://creativecommons.org/licenses/by/3.0/
 See ajaxrating.txt for full credit details.
 --------------------------------------------------------- */

//  Author: Trabis
//  URL: https://www.xoops.org
//  E-Mail: lusopoemas@gmail.com

use Xmf\Request;
use XoopsModules\Publisher\{
    Constants,
    Helper,
    Rating,
    Utility
};

require_once \dirname(__DIR__) . '/header.php';
$GLOBALS['xoopsLogger']->activated = false;
header('Cache-Control: no-store');

$itemId = Request::getInt('itemid', 0, 'POST');
$rating = Request::getInt('rating', 0, 'POST');
if (!Utility::verifyFormToken()) {
    echo "unit_long$itemId|" . _NOPERM;
    return;
}

$helper = Helper::getInstance();
$helper->loadLanguage('main');
$groups = $GLOBALS['xoopsUser'] ? $GLOBALS['xoopsUser']->getGroups() : [XOOPS_GROUP_ANONYMOUS];
$moduleId = $helper->getModule()->getVar('mid');
if (!$helper->getConfig('perm_rating')
    || !$helper->getHandler('GroupPerm')->checkRight('global', Constants::PUBLISHER_RATE, $groups, $moduleId)) {
    echo "unit_long$itemId|" . _NOPERM;
    return;
}

$ratingUnitWidth = 30;
$units = 5;
if ($itemId < 1 || $rating < 1 || $rating > $units) {
    echo "unit_long$itemId|" . _MD_PUBLISHER_VOTE_BAD;
    return;
}

$criteria = new \Criteria('itemid', $itemId);
$ratingHandler = $helper->getHandler('Rating');
$ratingObjs = $ratingHandler->getObjects($criteria);

$uid           = is_object($GLOBALS['xoopsUser']) ? $GLOBALS['xoopsUser']->getVar('uid') : 0;
$count         = count($ratingObjs);
$currentRating = 0;
$voted         = false;
$ip            = getenv('REMOTE_ADDR');

/** @var Rating $ratingObj */
foreach ($ratingObjs as $ratingObj) {
    $currentRating += $ratingObj->getVar('rate');
    if ($ratingObj->getVar('ip') == $ip || ($uid > 0 && $uid == $ratingObj->getVar('uid'))) {
        $voted = true;
    }
}

if ($voted) {
    echo "unit_long$itemId|" . _MD_PUBLISHER_VOTE_ALREADY;
    return;
}

$newRatingObj = $ratingHandler->create();
$newRatingObj->setVar('itemid', $itemId);
$newRatingObj->setVar('ip', $ip);
$newRatingObj->setVar('uid', $uid);
$newRatingObj->setVar('rate', $rating);
$newRatingObj->setVar('date', time());
if (!$ratingHandler->insert($newRatingObj)) {
    echo "unit_long$itemId|" . _MD_PUBLISHER_VOTE_BAD;
    return;
}

$currentRating += $rating;
++$count;

$itemHandler = $helper->getHandler('Item');
if (!$itemHandler->updateAll('rating', number_format($currentRating / $count, 4), $criteria, true)
    || !$itemHandler->updateAll('votes', $count, $criteria, true)) {
    echo "unit_long$itemId|" . _MA_PUBLISHER_RATING_ERROR1;
    return;
}

$average = number_format($currentRating / $count, 2);
$tense = 1 === $count ? _MD_PUBLISHER_VOTE_VOTE : _MD_PUBLISHER_VOTE_VOTES; //plural form votes/vote

// $newBack is what gets 'drawn' on your page after a successful 'AJAX/Javascript' vote
$newBack = [];

$newBack[] = '<div class="publisher_unit-rating" style="width:' . $units * $ratingUnitWidth . 'px;">';
$newBack[] = '<div class="publisher_current-rating" style="width:' . $average * $ratingUnitWidth . 'px;">' . _MD_PUBLISHER_VOTE_RATING . '</div>';
for ($unit = 1; $unit <= $units; ++$unit) {
    $newBack[] = '<div class="publisher_r' . $unit . '-unit">' . $unit . '</div>';
}
$newBack[] = '</div>';
$newBack[] = '<div class="publisher_voted">' . _MD_PUBLISHER_VOTE_RATING . ' <strong>' . $average . '</strong>/' . $units . ' (' . $count . ' ' . $tense . ')</div>';
$newBack[] = '<div class="publisher_thanks">' . _MD_PUBLISHER_VOTE_THANKS . '</div>';

$allnewback = implode("\n", $newBack);

// ========================

//name of the div id to be updated | the html that needs to be changed
$output = "unit_long$itemId|$allnewback";
echo $output;
