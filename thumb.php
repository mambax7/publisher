<?php declare(strict_types=1);
/**
 * TimThumb by Ben Gillbanks and Mark Maunder
 * Based on work done by Tim McDaniels and Darren Hoyt
 * https://code.google.com/p/timthumb/
 *
 * GNU General Public License, version 2
 * https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 *
 * Examples and documentation available on the project homepage
 * https://www.binarymoon.co.uk/projects/timthumb/
 *
 * $Rev$
 */

/*
 * --- TimThumb CONFIGURATION ---
 * To edit the configs it is best to create a file called timthumb-config.php
 * and define variables you want to customize in there. It will automatically be
 * loaded by timthumb. This will save you having to re-edit these variables
 * everytime you download a new version
*/

use Xmf\Request;
use XoopsModules\Publisher\Utility;

require_once __DIR__ . '/header.php';

if (isset($GLOBALS['xoopsLogger']) && $GLOBALS['xoopsLogger'] instanceof \XoopsLogger) {
    $GLOBALS['xoopsLogger']->activated = false;
}
if (class_exists(\XoopsModules\Debugbar\DebugbarLogger::class, false)) {
    $debugbar = \XoopsModules\Debugbar\DebugbarLogger::getInstance();
    if ($debugbar->isEnabled()) {
        $debugbar->disable();
    }
}

define('VERSION', '2.8.14');                                                                        // Version of this script
//Load a config file if it exists. Otherwise, use the values below
if (file_exists(__DIR__ . '/timthumb-config.php')) {
    require_once __DIR__ . '/timthumb-config.php';
}
if (!defined('DEBUG_ON')) {
    define('DEBUG_ON', false);
}                                // Enable debug logging to web server error log (STDERR)
if (!defined('DEBUG_LEVEL')) {
    define('DEBUG_LEVEL', 1);
}                                // Debug level 1 is less noisy and 3 is the most noisy
if (!defined('MEMORY_LIMIT')) {
    define('MEMORY_LIMIT', '30M');
}                            // Set PHP memory limit
if (!defined('BLOCK_EXTERNAL_LEECHERS')) {
    define('BLOCK_EXTERNAL_LEECHERS', false);
}                // If the image is being loaded on an external site, display a red "No Hotlinking" gif.
if (!defined('DISPLAY_ERROR_MESSAGES')) {
    define('DISPLAY_ERROR_MESSAGES', true);
}                // Display error messages. Set to false to turn off errors (good for production websites)
//Image fetching and caching
if (!defined('FILE_CACHE_ENABLED')) {
    define('FILE_CACHE_ENABLED', true);
}                    // Should we store resized/modified images on disk to speed things up?
if (!defined('FILE_CACHE_TIME_BETWEEN_CLEANS')) {
    define('FILE_CACHE_TIME_BETWEEN_CLEANS', 86400);
}    // How often the cache is cleaned

if (!defined('FILE_CACHE_MAX_FILE_AGE')) {
    define('FILE_CACHE_MAX_FILE_AGE', 86400);
}                // How old does a file have to be to be deleted from the cache
if (!defined('FILE_CACHE_SUFFIX')) {
    define('FILE_CACHE_SUFFIX', '.timthumb.txt');
}            // What to put at the end of all files in the cache directory so we can identify them
if (!defined('FILE_CACHE_PREFIX')) {
    define('FILE_CACHE_PREFIX', 'timthumb');
}                // What to put at the beg of all files in the cache directory so we can identify them
if (!defined('FILE_CACHE_DIRECTORY')) {
    define('FILE_CACHE_DIRECTORY', '../../cache');
} // Directory where images are cached. Left blank it will use the system temporary directory (which is better for security)
if (!defined('MAX_FILE_SIZE')) {
    define('MAX_FILE_SIZE', 10485760);
}                        // 10 Megs is 10485760. This is the max file size that we'll process.

//Browser caching
if (!defined('BROWSER_CACHE_MAX_AGE')) {
    define('BROWSER_CACHE_MAX_AGE', 864000);
}                // Time to cache in the browser
if (!defined('BROWSER_CACHE_DISABLE')) {
    define('BROWSER_CACHE_DISABLE', false);
}                // Use for testing if you want to disable all browser caching

//Image size and defaults
if (!defined('MAX_WIDTH')) {
    define('MAX_WIDTH', 1500);
}                                // Maximum image width
if (!defined('MAX_HEIGHT')) {
    define('MAX_HEIGHT', 1500);
}                            // Maximum image height
if (!defined('PNG_IS_TRANSPARENT')) {
    define('PNG_IS_TRANSPARENT', false);
}                    // Define if a png image should have a transparent background color. Use False value if you want to display a custom coloured canvas_colour
if (!defined('DEFAULT_Q')) {
    define('DEFAULT_Q', 90);
}                                // Default image quality. Allows overrid in timthumb-config.php
if (!defined('DEFAULT_ZC')) {
    define('DEFAULT_ZC', 1);
}                                // Default zoom/crop setting. Allows overrid in timthumb-config.php
if (!defined('DEFAULT_F')) {
    define('DEFAULT_F', '');
}                                // Default image filters. Allows overrid in timthumb-config.php
if (!defined('DEFAULT_S')) {
    define('DEFAULT_S', 0);
}                                // Default sharpen value. Allows overrid in timthumb-config.php
if (!defined('DEFAULT_CC')) {
    define('DEFAULT_CC', 'ffffff');
}                        // Default canvas colour. Allows overrid in timthumb-config.php
if (!defined('DEFAULT_WIDTH')) {
    define('DEFAULT_WIDTH', 100);
}                            // Default thumbnail width. Allows overrid in timthumb-config.php
if (!defined('DEFAULT_HEIGHT')) {
    define('DEFAULT_HEIGHT', 100);
}                            // Default thumbnail height. Allows overrid in timthumb-config.php

//Image compression is enabled if either of these point to valid paths

//These are now disabled by default because the file sizes of PNGs (and GIFs) are much smaller than we used to generate.
//They only work for PNGs. GIFs and JPEGs are not affected.
if (!defined('OPTIPNG_ENABLED')) {
    define('OPTIPNG_ENABLED', false);
}
if (!defined('OPTIPNG_PATH')) {
    define('OPTIPNG_PATH', '/usr/bin/optipng');
} //This will run first because it gives better compression than pngcrush.
if (!defined('PNGCRUSH_ENABLED')) {
    define('PNGCRUSH_ENABLED', false);
}
if (!defined('PNGCRUSH_PATH')) {
    define('PNGCRUSH_PATH', '/usr/bin/pngcrush');
} //This will only run if OPTIPNG_PATH is not set or is not valid

Timthumb::start();

/**
 * Class timthumb
 */
class Timthumb
{
    protected        $localImage               = '';
    protected        $localImageMTime          = 0.0;
    protected        $cachefile                = '';
    protected        $errors                   = [];
    protected        $cacheDirectory           = '';
    protected        $startTime                = 0.0;
    protected        $lastBenchTime            = 0.0;
    protected        $cropTop                  = false;
    protected        $salt                     = '';
    protected        $fileCacheVersion         = 1; //Generally if timthumb.php is modifed (upgraded) then the salt changes and all cache files are recreated. This is a backup mechanism to force regen.
    protected        $filePrependSecurityBlock = "<?php exit('Execution denied!'); //"; //Designed to have three letter mime type, space, question mark and greater than symbol appended. 6 bytes total.

    public static function start()
    {
        $tim = new self();
        $tim->handleErrors();
        if ($tim->tryBrowserCache()) {
            exit(0);
        }
        $tim->handleErrors();
        if (FILE_CACHE_ENABLED && $tim->tryServerCache()) {
            exit(0);
        }
        $tim->handleErrors();
        $tim->serveInternalImage();
        $tim->handleErrors();
        exit(0);
    }

    public function __construct()
    {
        $this->localImage = Utility::thumbnailSource($this->param('src'));
        if ($this->localImage === null) {
            http_response_code(404);
            exit;
        }
        $this->startTime = microtime(true);
        date_default_timezone_set('UTC');
        $this->debug(1, 'Starting new request from ' . $this->getIP() . ' to ' . Request::getString('REQUEST_URI', '', 'SERVER'));
        //On windows systems I'm assuming fileinode returns an empty string or a number that doesn't change. Check this.
        $this->salt = @filemtime(__FILE__) . '-' . @fileinode(__FILE__);
        $this->debug(3, 'Salt is: ' . $this->salt);
        if (FILE_CACHE_DIRECTORY) {
            if (!is_dir(FILE_CACHE_DIRECTORY)) {
                if (!mkdir($concurrentDirectory = FILE_CACHE_DIRECTORY) && !is_dir($concurrentDirectory)) {
                    throw new \RuntimeException(sprintf('Directory "%s" was not created', $concurrentDirectory));
                }
                if (!is_dir(FILE_CACHE_DIRECTORY)) {
                    $this->error('Could not create the file cache directory.');

                    return;
                }
            }
            $this->cacheDirectory = FILE_CACHE_DIRECTORY;
            if (!touch($this->cacheDirectory . '/index.html')) {
                $this->error('Could not create the index.html file - to fix this create an empty file named index.html file in the cache directory.');
            }
        } else {
            $this->cacheDirectory = sys_get_temp_dir();
        }
        //Clean the cache before we do anything because we don't want the first visitor after FILE_CACHE_TIME_BETWEEN_CLEANS expires to get a stale image.
        $this->cleanCache();

        $siteHost = parse_url(XOOPS_URL, PHP_URL_HOST);
        if (BLOCK_EXTERNAL_LEECHERS && isset($_SERVER['HTTP_REFERER'])
            && parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST) !== $siteHost) {
            // base64 encoded red image that says 'no hotlinkers'
            // nothing to worry about! :)
            $imgData = base64_decode("R0lGODlhUAAMAIAAAP8AAP///yH5BAAHAP8ALAAAAABQAAwAAAJpjI+py+0Po5y0OgAMjjv01YUZ\nOGplhWXfNa6JCLnWkXplrcBmW+spbwvaVr/cDyg7IoFC2KbYVC2NQ5MQ4ZNao9Ynzjl9ScNYpneb\nDULB3RP6JuPuaGfuuV4fumf8PuvqFyhYtjdoeFgAADs=", true);
            header('Content-Type: image/gif');
            header('Content-Length: ' . strlen($imgData));
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('Expires: ' . gmdate('D, d M Y H:i:s', time()));
            echo $imgData;
            exit;
        }
        $this->localImageMTime = filemtime($this->localImage);
        $key = [$this->salt, $this->localImage, $this->localImageMTime, $_SERVER['QUERY_STRING'], $this->fileCacheVersion];
        $this->cachefile = $this->cacheDirectory . '/' . FILE_CACHE_PREFIX . '_int_' . md5(serialize($key)) . FILE_CACHE_SUFFIX;
        $this->debug(2, 'Cache file is: ' . $this->cachefile);
    }

    protected function handleErrors()
    {
        if ($this->haveErrors()) {
            $this->serveErrors();
            exit(0);
        }

        return false;
    }

    /**
     * @return bool
     */
    protected function tryBrowserCache()
    {
        if (BROWSER_CACHE_DISABLE) {
            $this->debug(3, 'Browser caching is disabled');

            return false;
        }
        if (\Xmf\Request::hasVar('HTTP_IF_MODIFIED_SINCE', 'SERVER')) {
            $this->debug(3, 'Got a conditional get');
            $mtime = false;
            //We've already checked if the real file exists in the constructor
            if (!is_file($this->cachefile)) {
                //If we don't have something cached, regenerate the cached image.
                return false;
            }
            if ($this->localImageMTime) {
                $mtime = $this->localImageMTime;
                $this->debug(3, "Local real file's modification time is $mtime");
            } elseif (\is_file($this->cachefile)) {
                //If it's not a local request then use the mtime of the cached file to determine the 304
                $mtime = @filemtime($this->cachefile);
                $this->debug(3, "Cached file's modification time is $mtime");
            }
            if (false === $mtime) {
                return false;
            }

            $iftime = strtotime((string) $_SERVER['HTTP_IF_MODIFIED_SINCE']);
            $this->debug(3, "The conditional get's if-modified-since unixtime is $iftime");
            if ($iftime < 1) {
                $this->debug(3, 'Got an invalid conditional get modified since time. Returning false.');

                return false;
            }
            if ($iftime < $mtime) {
                //Real file or cache file has been modified since last request, so force refetch.
                $this->debug(3, 'File has been modified since last fetch.');

                return false;
            }
            //Otherwise serve a 304
            $this->debug(3, 'File has not been modified since last get, so serving a 304.');
            header($_SERVER['SERVER_PROTOCOL'] . ' 304 Not Modified');
            $this->debug(1, 'Returning 304 not modified');

            return true;
        }

        return false;
    }

    /**
     * @return bool
     */
    protected function tryServerCache()
    {
        $this->debug(3, 'Trying server cache');
        if (\is_file($this->cachefile)) {
            $this->debug(3, "Cachefile {$this->cachefile} exists");
            if ($this->serveCacheFile()) {
                $this->debug(3, "Succesfully served cachefile {$this->cachefile}");

                return true;
            }
            $this->debug(3, "Failed to serve cachefile {$this->cachefile} - Deleting it from cache.");
            //Image serving failed. We can't retry at this point, but lets remove it from cache so the next request recreates it
            @unlink($this->cachefile);

            return true;
        }

        return null;
    }

    /**
     * @param $err
     *
     * @return bool
     */
    protected function error($err)
    {
        $this->debug(3, "Adding error message: $err");
        $this->errors[] = $err;

        return false;
    }

    /**
     * @return bool
     */
    protected function haveErrors()
    {
        return count($this->errors) > 0;
    }

    protected function serveErrors()
    {
        header($_SERVER['SERVER_PROTOCOL'] . ' 400 Bad Request');
        if (!DISPLAY_ERROR_MESSAGES) {
            return;
        }
        $html = '<ul>';
        foreach ($this->errors as $err) {
            $html .= '<li>' . htmlentities((string) $err, ENT_QUOTES | ENT_HTML5) . '</li>';
        }
        $html .= '</ul>';
        echo '<h1>A TimThumb error has occurred</h1>The following error(s) occurred:<br>' . $html . '<br>';
        echo '<br>Query String : ' . htmlentities((string) $_SERVER['QUERY_STRING'], ENT_QUOTES | ENT_HTML5);
        echo '<br>TimThumb version : ' . VERSION . '</pre>';
    }

    /**
     * @return bool
     */
    protected function serveInternalImage()
    {
        $this->debug(3, "Local image path is $this->localImage");
        if (!$this->localImage) {
            $this->sanityFail('localImage not set after verifying it earlier in the code.');

            return false;
        }
        $fileSize = filesize($this->localImage);
        if ($fileSize > MAX_FILE_SIZE) {
            $this->error('The file you specified is greater than the maximum allowed file size.');

            return false;
        }
        if ($fileSize <= 0) {
            $this->error('The file you specified is <= 0 bytes.');

            return false;
        }
        $this->debug(3, 'Calling processImageAndWriteToCache() for local image.');
        if ($this->processImageAndWriteToCache($this->localImage)) {
            $this->serveCacheFile();

            return true;
        }

        return false;
    }

    /**
     * @return bool|void
     */
    protected function cleanCache()
    {
        if (FILE_CACHE_TIME_BETWEEN_CLEANS < 0) {
            return null;
        }
        $this->debug(3, 'cleanCache() called');
        $lastCleanFile = $this->cacheDirectory . '/timthumb_cacheLastCleanTime.touch';

        //If this is a new timthumb installation we need to create the file
        if (!is_file($lastCleanFile)) {
            $this->debug(1, "File tracking last clean doesn't exist. Creating $lastCleanFile");
            if (!touch($lastCleanFile)) {
                $this->error('Could not create cache clean timestamp file.');
            }

            return null;
        }
        if (@filemtime($lastCleanFile) < (time() - FILE_CACHE_TIME_BETWEEN_CLEANS)) {
            //Cache was last cleaned more than 1 day ago
            $this->debug(1, 'Cache was last cleaned more than ' . FILE_CACHE_TIME_BETWEEN_CLEANS . ' seconds ago. Cleaning now.');
            // Very slight race condition here, but worst case we'll have 2 or 3 servers cleaning the cache simultaneously once a day.
            if (!touch($lastCleanFile)) {
                $this->error('Could not create cache clean timestamp file.');
            }
            $files = glob($this->cacheDirectory . '/*' . FILE_CACHE_SUFFIX, GLOB_NOSORT);
            if ($files) {
                $timeAgo = time() - FILE_CACHE_MAX_FILE_AGE;
                foreach ($files as $file) {
                    if (@filemtime($file) < $timeAgo) {
                        $this->debug(3, "Deleting cache file $file older than max age: " . FILE_CACHE_MAX_FILE_AGE . ' seconds');
                        @unlink($file);
                    }
                }
            }

            return true;
        }
        $this->debug(3, 'Cache was cleaned less than ' . FILE_CACHE_TIME_BETWEEN_CLEANS . ' seconds ago so no cleaning needed.');

        return false;
    }

    /**
     * @param $localImage
     *
     * @return bool
     */
    protected function processImageAndWriteToCache($localImage)
    {
        $sData    = getimagesize($localImage);
        $origType = $sData[2];
        $mimeType = $sData['mime'];

        $this->debug(3, "Mime type of image is $mimeType");
        if (!preg_match('/^image\/(?:gif|jpg|jpeg|png)$/i', $mimeType)) {
            return $this->error('The image being resized is not a valid gif, jpg or png.');
        }

        if (!function_exists('imagecreatetruecolor')) {
            return $this->error('GD Library Error: imagecreatetruecolor does not exist - please contact your webhost and ask them to install the GD library');
        }

        if (defined('IMG_FILTER_NEGATE') && function_exists('imagefilter')) {
            $imageFilters = [
                1  => [IMG_FILTER_NEGATE, 0],
                2  => [IMG_FILTER_GRAYSCALE, 0],
                3  => [IMG_FILTER_BRIGHTNESS, 1],
                4  => [IMG_FILTER_CONTRAST, 1],
                5  => [IMG_FILTER_COLORIZE, 4],
                6  => [IMG_FILTER_EDGEDETECT, 0],
                7  => [IMG_FILTER_EMBOSS, 0],
                8  => [IMG_FILTER_GAUSSIAN_BLUR, 0],
                9  => [IMG_FILTER_SELECTIVE_BLUR, 0],
                10 => [IMG_FILTER_MEAN_REMOVAL, 0],
                11 => [IMG_FILTER_SMOOTH, 0],
            ];
        }

        // get standard input properties
        $newWidth     = (int)abs((int)$this->param('w', 0));
        $newHeight    = (int)abs((int)$this->param('h', 0));
        $zoomCrop     = (int)$this->param('zc', DEFAULT_ZC);
        $quality      = (int)abs((int)$this->param('q', DEFAULT_Q));
        $align        = $this->cropTop ? 't' : $this->param('a', 'c');
        $filters      = $this->param('f', DEFAULT_F);
        $sharpen      = (bool)$this->param('s', DEFAULT_S);
        $canvas_color = $this->param('cc', DEFAULT_CC);
        $canvas_trans = (bool)$this->param('ct', '1');

        // set default width and height if neither are set already
        if (0 == $newWidth && 0 == $newHeight) {
            $newWidth  = DEFAULT_WIDTH;
            $newHeight = DEFAULT_HEIGHT;
        }

        // ensure size limits can not be abused
        $newWidth  = min($newWidth, MAX_WIDTH);
        $newHeight = min($newHeight, MAX_HEIGHT);

        // set memory limit to be able to have enough space to resize larger images
        $this->setMemoryLimit();

        // open the existing image
        $image = $this->openImage($mimeType, $localImage);
        if (false === $image) {
            return $this->error('Unable to open image.');
        }

        // Get original width and height
        $width    = imagesx($image);
        $height   = imagesy($image);
        $origin_x = 0;
        $origin_y = 0;

        // generate new w/h if not provided
        if ($newWidth && !$newHeight) {
            $newHeight = floor($height * ($newWidth / $width));
        } elseif ($newHeight && !$newWidth) {
            $newWidth = floor($width * ($newHeight / $height));
        }

        // scale down and add borders
        if (3 == $zoomCrop) {
            $final_height = $height * ($newWidth / $width);

            if ($final_height > $newHeight) {
                $newWidth = $width * ($newHeight / $height);
            } else {
                $newHeight = $final_height;
            }
        }

        // create a new true color image
        $canvas = imagecreatetruecolor((int)$newWidth, (int)$newHeight);
        imagealphablending($canvas, false);

        if (3 == \mb_strlen($canvas_color)) {
            //if is 3-char notation, edit string into 6-char notation
            $canvas_color = str_repeat(mb_substr($canvas_color, 0, 1), 2) . str_repeat(mb_substr($canvas_color, 1, 1), 2) . str_repeat(mb_substr($canvas_color, 2, 1), 2);
        } elseif (6 != \mb_strlen($canvas_color)) {
            $canvas_color = DEFAULT_CC; // on error return default canvas color
        }

        $canvas_color_R = hexdec(mb_substr($canvas_color, 0, 2));
        $canvas_color_G = hexdec(mb_substr($canvas_color, 2, 2));
        $canvas_color_B = hexdec(mb_substr($canvas_color, 4, 2));

        // Create a new transparent color for image
        // If is a png and PNG_IS_TRANSPARENT is false then remove the alpha transparency
        // (and if is set a canvas color show it in the background)
        if (!PNG_IS_TRANSPARENT && $canvas_trans && preg_match('/^image\/png$/i', $mimeType)) {
            $color = imagecolorallocatealpha($canvas, $canvas_color_R, $canvas_color_G, $canvas_color_B, 127);
        } else {
            $color = imagecolorallocatealpha($canvas, $canvas_color_R, $canvas_color_G, $canvas_color_B, 0);
        }

        // Completely fill the background of the new image with allocated color.
        imagefill($canvas, 0, 0, $color);
        // scale down and add borders
        if (2 == $zoomCrop) {
            $final_height = $height * ($newWidth / $width);
            if ($final_height > $newHeight) {
                $origin_x = $newWidth / 2;
                $newWidth = $width * ($newHeight / $height);
                $origin_x = round($origin_x - ($newWidth / 2));
            } else {
                $origin_y  = $newHeight / 2;
                $newHeight = $final_height;
                $origin_y  = round($origin_y - ($newHeight / 2));
            }
        }

        // Restore transparency blending
        imagesavealpha($canvas, true);

        if ($zoomCrop > 0) {
            $src_x = $src_y = 0;
            $src_w = $width;
            $src_h = $height;

            $cmp_x = $width / $newWidth;
            $cmp_y = $height / $newHeight;

            // calculate x or y coordinate and width or height of source
            if ($cmp_x > $cmp_y) {
                $src_w = round($width / $cmp_x * $cmp_y);
                $src_x = round(($width - ($width / $cmp_x * $cmp_y)) / 2);
            } elseif ($cmp_y > $cmp_x) {
                $src_h = round($height / $cmp_y * $cmp_x);
                $src_y = round(($height - ($height / $cmp_y * $cmp_x)) / 2);
            }

            // positional cropping!
            if ($align) {
                if (false !== mb_strpos($align, 't')) {
                    $src_y = 0;
                }
                if (false !== mb_strpos($align, 'b')) {
                    $src_y = $height - $src_h;
                }
                if (false !== mb_strpos($align, 'l')) {
                    $src_x = 0;
                }
                if (false !== mb_strpos($align, 'r')) {
                    $src_x = $width - $src_w;
                }
            }

            imagecopyresampled($canvas, $image, (int)$origin_x, (int)$origin_y, (int)$src_x, (int)$src_y, (int)$newWidth, (int)$newHeight, (int)$src_w, (int)$src_h);
        } else {
            // copy and resize part of an image with resampling
            imagecopyresampled($canvas, $image, 0, 0, 0, 0, (int)$newWidth, (int)$newHeight, (int)$width, (int)$height);
        }

        if (defined('IMG_FILTER_NEGATE') && '' != $filters && function_exists('imagefilter')) {
            // apply filters to image
            $filterList = explode('|', $filters);
            foreach ($filterList as $fl) {
                $filterSettings = explode(',', $fl);
                if (isset($imageFilters[$filterSettings[0]])) {
                    for ($i = 0; $i < 4; ++$i) {
                        if (isset($filterSettings[$i])) {
                            $filterSettings[$i] = (int)$filterSettings[$i];
                        } else {
                            $filterSettings[$i] = null;
                        }
                    }

                    match ($imageFilters[$filterSettings[0]][1]) {
                        1 => imagefilter($canvas, $imageFilters[$filterSettings[0]][0], $filterSettings[1]),
                        2 => imagefilter($canvas, $imageFilters[$filterSettings[0]][0], $filterSettings[1], $filterSettings[2]),
                        3 => imagefilter($canvas, $imageFilters[$filterSettings[0]][0], $filterSettings[1], $filterSettings[2], $filterSettings[3]),
                        4 => imagefilter($canvas, $imageFilters[$filterSettings[0]][0], $filterSettings[1], $filterSettings[2], $filterSettings[3], $filterSettings[4]),
                        default => imagefilter($canvas, $imageFilters[$filterSettings[0]][0]),
                    };
                }
            }
        }

        // sharpen image
        if ($sharpen && function_exists('imageconvolution')) {
            $sharpenMatrix = [
                [-1, -1, -1],
                [-1, 16, -1],
                [-1, -1, -1],
            ];

            $divisor = 8;
            $offset  = 0;

            imageconvolution($canvas, $sharpenMatrix, $divisor, $offset);
        }
        //Straight from Wordpress core code. Reduces filesize by up to 70% for PNG's
        if ((IMAGETYPE_PNG == $origType || IMAGETYPE_GIF == $origType) && function_exists('imageistruecolor') && !imageistruecolor($image) && imagecolortransparent($image) > 0) {
            imagetruecolortopalette($canvas, false, imagecolorstotal($image));
        }

        $imgType  = '';
        $tempfile = tempnam($this->cacheDirectory, 'timthumb_tmpimg_');
        if (preg_match('/^image\/(?:jpg|jpeg)$/i', $mimeType)) {
            $imgType = 'jpg';
            imagejpeg($canvas, $tempfile, $quality);
        } elseif (preg_match('/^image\/png$/i', $mimeType)) {
            $imgType = 'png';
            imagepng($canvas, $tempfile, (int)floor($quality * 0.09));
        } elseif (preg_match('/^image\/gif$/i', $mimeType)) {
            $imgType = 'gif';
            imagegif($canvas, $tempfile);
        } else {
            return $this->sanityFail('Could not match mime type after verifying it previously.');
        }

        if ('png' === $imgType && OPTIPNG_ENABLED && OPTIPNG_PATH && @is_file(OPTIPNG_PATH)) {
            $exec = OPTIPNG_PATH;
            $this->debug(3, "optipng'ing $tempfile");
            $presize = filesize($tempfile);
            $out     = shell_exec('$exec -o1 $tempfile'); //you can use up to -o7 but it really slows things down
            clearstatcache();
            $aftersize = filesize($tempfile);
            $sizeDrop  = $presize - $aftersize;
            if ($sizeDrop > 0) {
                $this->debug(1, "optipng reduced size by $sizeDrop");
            } elseif ($sizeDrop < 0) {
                $this->debug(1, "optipng increased size! Difference was: $sizeDrop");
            } else {
                $this->debug(1, 'optipng did not change image size.');
            }
        } elseif ('png' === $imgType && PNGCRUSH_ENABLED && PNGCRUSH_PATH && @is_file(PNGCRUSH_PATH)) {
            $exec      = PNGCRUSH_PATH;
            $tempfile2 = tempnam($this->cacheDirectory, 'timthumb_tmpimg_');
            $this->debug(3, "pngcrush'ing $tempfile to $tempfile2");
            $out   = shell_exec('$exec $tempfile $tempfile2');
            $todel = '';
            if (\is_file($tempfile2)) {
                $sizeDrop = filesize($tempfile) - filesize($tempfile2);
                if ($sizeDrop > 0) {
                    $this->debug(1, "pngcrush was succesful and gave a $sizeDrop byte size reduction");
                    $todel    = $tempfile;
                    $tempfile = $tempfile2;
                } else {
                    $this->debug(1, "pngcrush did not reduce file size. Difference was $sizeDrop bytes.");
                    $todel = $tempfile2;
                }
            } else {
                $this->debug(3, "pngcrush failed with output: $out");
                $todel = $tempfile2;
            }
            @unlink($todel);
        }

        $this->debug(3, 'Rewriting image with security header.');
        $tempfile4 = tempnam($this->cacheDirectory, 'timthumb_tmpimg_');
        $context   = stream_context_create();
        $fp        = fopen($tempfile, 'rb', false, $context);
        file_put_contents($tempfile4, $this->filePrependSecurityBlock . $imgType . ' ?' . '>'); //6 extra bytes, first 3 being image type
        file_put_contents($tempfile4, $fp, FILE_APPEND);
        fclose($fp);
        @unlink($tempfile);
        $this->debug(3, 'Locking and replacing cache file.');
        $lockFile = $this->cachefile . '.lock';
        $fh       = fopen($lockFile, 'wb');
        if (!$fh) {
            return $this->error('Could not open the lockfile for writing an image.');
        }
        if (flock($fh, LOCK_EX)) {
            @unlink($this->cachefile); //rename generally overwrites, but doing this in case of platform specific quirks. File might not exist yet.
            rename($tempfile4, $this->cachefile);
            flock($fh, LOCK_UN);
            fclose($fh);
            @unlink($lockFile);
        } else {
            fclose($fh);
            @unlink($lockFile);
            @unlink($tempfile4);

            return $this->error('Could not get a lock for writing.');
        }
        $this->debug(3, 'Done image replace with security header. Cleaning up and running cleanCache()');
        // imagedestroy($canvas);  // no-op since PHP 8.0, deprecated 8.5
        // imagedestroy($image);  // no-op since PHP 8.0, deprecated 8.5
        return true;
    }

    protected function serveCacheFile()
    {
        $this->debug(3, "Serving {$this->cachefile}");
        if (!is_file($this->cachefile)) {
            $this->error("serveCacheFile called in timthumb but we couldn't find the cached file.");

            return false;
        }
        $fp = fopen($this->cachefile, 'rb');
        if (!$fp) {
            return $this->error('Could not open cachefile.');
        }
        fseek($fp, mb_strlen((string) $this->filePrependSecurityBlock), SEEK_SET);
        $imgType = fread($fp, 3);
        fseek($fp, 3, SEEK_CUR);
        if (ftell($fp) != \mb_strlen((string) $this->filePrependSecurityBlock) + 6) {
            @unlink($this->cachefile);

            return $this->error('The cached image file seems to be corrupt.');
        }
        $imageDataSize = filesize($this->cachefile) - (mb_strlen((string) $this->filePrependSecurityBlock) + 6);
        $this->sendImageHeaders($imgType, $imageDataSize);
        $bytesSent = @fpassthru($fp);
        fclose($fp);
        if ($bytesSent > 0) {
            return true;
        }
        $content = file_get_contents($this->cachefile);
        if (false !== $content) {
            $content = mb_substr($content, mb_strlen((string) $this->filePrependSecurityBlock) + 6);
            echo $content;
            $this->debug(3, 'Served using file_get_contents and echo');

            return true;
        }
        $this->error('Cache file could not be loaded.');

        return false;
    }

    /**
     * @param $mimeType
     * @param $dataSize
     *
     * @return bool
     */
    protected function sendImageHeaders($mimeType, $dataSize)
    {
        if (!preg_match('/^image\//i', (string) $mimeType)) {
            $mimeType = 'image/' . $mimeType;
        }
        if ('image/jpg' === \mb_strtolower((string) $mimeType)) {
            $mimeType = 'image/jpeg';
        }
        $gmdateExpires   = gmdate('D, d M Y H:i:s', strtotime('now +10 days')) . ' GMT';
        $gmdate_modified = gmdate('D, d M Y H:i:s') . ' GMT';
        // send content headers then display image
        header('Content-Type: ' . $mimeType);
        header('Accept-Ranges: none'); //Changed this because we don't accept range requests
        header('Last-Modified: ' . $gmdate_modified);
        header('Content-Length: ' . $dataSize);
        if (BROWSER_CACHE_DISABLE) {
            $this->debug(3, 'Browser cache is disabled so setting non-caching headers.');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('Expires: ' . gmdate('D, d M Y H:i:s', time()));
        } else {
            $this->debug(3, 'Browser caching is enabled');
            header('Cache-Control: max-age=' . BROWSER_CACHE_MAX_AGE . ', must-revalidate');
            header('Expires: ' . $gmdateExpires);
        }

        return true;
    }

    /**
     * @param        $property
     * @param string $default
     *
     * @return string
     */
    protected function param($property, $default = '')
    {
        if (isset($_GET[$property])) {
            return Request::getString($property, '', 'GET');
        }

        return $default;
    }

    /**
     * @param $mimeType
     * @param $src
     *
     * @return resource
     */
    protected function openImage($mimeType, $src)
    {
        $image = '';
        switch ($mimeType) {
            case 'image/jpeg':

                $image = imagecreatefromjpeg($src);

                break;
            case 'image/png':
                $image = imagecreatefrompng($src);
                imagealphablending($image, true);
                imagesavealpha($image, true);

                break;
            case 'image/gif':
                $image = imagecreatefromgif($src);

                break;
            default:
                $this->error('Unrecognised mimeType');
        }

        return $image;
    }

    /**
     * @return string
     */
    protected function getIP()
    {
        $rem = $_SERVER['REMOTE_ADDR'] ?? '';
        $ff  = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
        $ci  = $_SERVER['HTTP_CLIENT_IP'] ?? '';
        if (preg_match('/^(?:192\.168|172\.16|10\.|127\.)/', (string) $rem)) {
            if ($ff) {
                return $ff;
            }
            if ($ci) {
                return $ci;
            }

            return $rem;
        }
        if ($rem) {
            return $rem;
        }
        if ($ff) {
            return $ff;
        }
        if ($ci) {
            return $ci;
        }

        return 'UNKNOWN';
    }

    /**
     * @param $level
     * @param $msg
     */
    protected function debug($level, $msg)
    {
        if (DEBUG_ON && $level <= DEBUG_LEVEL) {
            $execTime = sprintf('%.6f', microtime(true) - $this->startTime);
            $tick     = sprintf('%.6f', 0);
            if ($this->lastBenchTime > 0) {
                $tick = sprintf('%.6f', microtime(true) - $this->lastBenchTime);
            }
            $this->lastBenchTime = microtime(true);
            error_log('TimThumb Debug line ' . __LINE__ . " [$execTime : $tick]: $msg");
        }
    }

    /**
     * @param $msg
     *
     * @return bool
     */
    protected function sanityFail($msg)
    {
        return $this->error("There is a problem in the timthumb code. Message: Please report this error at <a href='https://code.google.com/p/timthumb/issues/list'>timthumb's bug tracking page</a>: $msg");
    }

    /**
     * @param $file
     *
     * @return string
     */
    protected function getMimeType($file)
    {
        $info = getimagesize($file);
        if (is_array($info) && $info['mime']) {
            return $info['mime'];
        }

        return '';
    }

    protected function setMemoryLimit()
    {
        $inimem   = ini_get('memory_limit');
        $inibytes = self::returnBytes($inimem);
        $ourbytes = self::returnBytes(MEMORY_LIMIT);
        if ($inibytes < $ourbytes) {
            ini_set('memory_limit', MEMORY_LIMIT);
            $this->debug(3, "Increased memory from $inimem to " . MEMORY_LIMIT);
        } else {
            $this->debug(3, 'Not adjusting memory size because the current setting is ' . $inimem . ' and our size of ' . MEMORY_LIMIT . ' is smaller.');
        }
    }

    /**
     * @param $sizeString
     *
     * @return int
     */
    protected static function returnBytes($sizeString)
    {
        return match (mb_substr((string) $sizeString, -1)) {
            'M', 'm' => (int)$sizeString * 1048576,
            'K', 'k' => (int)$sizeString * 1024,
            'G', 'g' => (int)$sizeString * 1073741824,
            default => $sizeString,
        };
    }
}
