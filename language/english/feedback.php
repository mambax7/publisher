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
 * feedback plugin for xoops modules
 *
 * @copyright       module for xoops
 * @license         GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @since           1.0
 * @min_xoops       2.5.9
 * @author          XOOPS - Website:<https://xoops.org>
 */
$moduleDirName      = \basename(\dirname(__DIR__, 2));
$moduleDirNameUpper = \mb_strtoupper($moduleDirName);

define('_CO_' . $moduleDirNameUpper . '_' . 'FB_FORM_TITLE', 'Send a feedback');
define('_CO_' . $moduleDirNameUpper . '_' . 'FB_RECIPIENT', 'Recipient');
define('_CO_' . $moduleDirNameUpper . '_' . 'FB_NAME', 'Name');
define('_CO_' . $moduleDirNameUpper . '_' . 'FB_NAME_PLACEHOLER', 'Please enter your name');
define('_CO_' . $moduleDirNameUpper . '_' . 'FB_SITE', 'Website');
define('_CO_' . $moduleDirNameUpper . '_' . 'FB_SITE_PLACEHOLER', 'Please enter your website');
define('_CO_' . $moduleDirNameUpper . '_' . 'FB_MAIL', 'Email');
define('_CO_' . $moduleDirNameUpper . '_' . 'FB_MAIL_PLACEHOLER', 'Please enter your email');
define('_CO_' . $moduleDirNameUpper . '_' . 'FB_TYPE', 'Type of feedback');
define('_CO_' . $moduleDirNameUpper . '_' . 'FB_TYPE_SUGGESTION', 'Suggestions');
define('_CO_' . $moduleDirNameUpper . '_' . 'FB_TYPE_BUGS', 'Bugs');
define('_CO_' . $moduleDirNameUpper . '_' . 'FB_TYPE_TESTIMONIAL', 'Testimonials');
define('_CO_' . $moduleDirNameUpper . '_' . 'FB_TYPE_FEATURES', 'Features');
define('_CO_' . $moduleDirNameUpper . '_' . 'FB_TYPE_OTHERS', 'Misc');
define('_CO_' . $moduleDirNameUpper . '_' . 'FB_TYPE_CONTENT', 'Feedback content');
define('_CO_' . $moduleDirNameUpper . '_' . 'FB_SEND_FOR', 'Feedback for module ');
define('_CO_' . $moduleDirNameUpper . '_' . 'FB_SEND_SUCCESS', 'Feedback successfully sent');
define('_CO_' . $moduleDirNameUpper . '_' . 'FB_SEND_ERROR', 'An errror occurred when feedback was sent!');
