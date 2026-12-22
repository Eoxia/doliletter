<?php
/* Copyright (C) 2026 EVARISK <technique@evarisk.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 *  \file       public/spread/stream.php
 *  \ingroup    doliletter
 *  \brief      Video of a spread, played as it comes. The player asks for ranges of bytes (HTTP 206), which
 *              document.php does not answer: it sends the whole file each time. A film of a phone keeps its
 *              index at its end, so the whole file had to come down before the first image, seeking was not
 *              possible, and Safari, which plays nothing without ranges, showed no video at all.
 *              Reached with the share key of the file, as document.php?hashp=, and for videos only.
 */

if (!defined('NOTOKENRENEWAL')) {
    define('NOTOKENRENEWAL', 1);
}
if (!defined('NOREQUIREMENU')) {
    define('NOREQUIREMENU', 1);
}
if (!defined('NOREQUIREHTML')) {
    define('NOREQUIREHTML', 1);
}
if (!defined('NOREQUIREAJAX')) {
    define('NOREQUIREAJAX', 1);
}
if (!defined('NOLOGIN')) { // A spread is read without being logged in
    define('NOLOGIN', 1);
}
if (!defined('NOCSRFCHECK')) { // The player of the public page of a spread calls it
    define('NOCSRFCHECK', 1);
}
if (!defined('NOIPCHECK')) { // Do not check IP defined into conf $dolibarr_main_restrict_ip
    define('NOIPCHECK', 1);
}
if (!defined('NOBROWSERNOTIF')) {
    define('NOBROWSERNOTIF', 1);
}

// Load Dolibarr environment: Dolibarr alone, this page is called for each range the player asks for
$res = 0;
if (file_exists('../../../main.inc.php')) {
    $res = @include '../../../main.inc.php';
}
if (!$res && file_exists('../../../../main.inc.php')) {
    $res = @include '../../../../main.inc.php';
}
if (!$res) {
    die('Include of main fails');
}

require_once DOL_DOCUMENT_ROOT . '/ecm/class/ecmfiles.class.php';

dol_include_once('/doliletter/lib/doliletter_spread.lib.php');

// Global variables definitions
global $db, $langs;

// A player asks for several ranges at the same time: the session must not hold the next ones back
session_write_close();

$langs->load('errors');

// Get parameters
$hashp = GETPOST('hashp', 'aZ09');

// The file shared under this key, as document.php finds it
$ecmFile = new EcmFiles($db);
if (empty($hashp) || $ecmFile->fetch(0, '', '', '', $hashp) <= 0) {
    httponly_accessforbidden($langs->trans('ErrorFileNotFoundWithSharedLink'), 403, 1);
}

// A video a browser plays only: any other file goes through document.php, which decides how to send it
$mimeType = doliletter_spread_get_video_mime_type($ecmFile->filename);
if ($mimeType === '') {
    httponly_accessforbidden('Only a video is played here', 403);
}

// The path of an index entry is relative to the data root, entity folder included
$filePath = DOL_DATA_ROOT . '/' . $ecmFile->filepath . '/' . $ecmFile->filename;
$osPath   = dol_osencode($filePath);
if (preg_match('/\.\./', $ecmFile->filepath . '/' . $ecmFile->filename) || !is_file($osPath)) {
    dol_syslog('Spread stream: shared file missing on disk: ' . $filePath, LOG_WARNING);
    httponly_accessforbidden($langs->trans('ErrorFileNotFoundWithSharedLink'), 404, 1);
}

$fileSize = (int) filesize($osPath);
$fileDate = (int) filemtime($osPath);
$etag     = '"' . dechex($fileSize) . '-' . dechex($fileDate) . '"';
$start    = 0;
$end      = $fileSize - 1;
$partial  = false;

// One range of bytes, as a player asks for. A range of a version of the file the player had before, or several
// ranges at once, get the whole file, which the HTTP rules allow
$range   = trim($_SERVER['HTTP_RANGE'] ?? '');
$ifRange = trim($_SERVER['HTTP_IF_RANGE'] ?? '');
if ($range !== '' && ($ifRange === '' || $ifRange === $etag) && preg_match('/^bytes=(\d*)-(\d*)$/', $range, $matches) && ($matches[1] !== '' || $matches[2] !== '')) {
    if ($matches[1] === '') {
        // The last bytes: where a film of a phone keeps its index
        $start = max(0, $fileSize - (int) $matches[2]);
    } else {
        $start = (int) $matches[1];
        if ($matches[2] !== '') {
            $end = min((int) $matches[2], $fileSize - 1);
        }
    }
    if ($start > $end) {
        http_response_code(416);
        header('Content-Range: bytes */' . $fileSize);
        exit;
    }
    $partial = true;
}

// Nothing more to ask the database: a long film must not keep a connection busy
$db->close();

@ini_set('zlib.output_compression', '0');
while (ob_get_level() > 0) {
    ob_end_clean();
}

http_response_code($partial ? 206 : 200);
header('Content-Type: ' . $mimeType);
header('Content-Disposition: inline; filename="' . dol_sanitizeFileName($ecmFile->filename) . '"');
header('Content-Length: ' . ($end - $start + 1));
if ($partial) {
    header('Content-Range: bytes ' . $start . '-' . $end . '/' . $fileSize);
}
header('Accept-Ranges: bytes');
header('ETag: ' . $etag);
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $fileDate) . ' GMT');
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] === 'HEAD') {
    exit;
}

// Sent by pieces, and stopped as soon as the player has gone: it often moves to another range
@set_time_limit(0);
$handle = fopen($osPath, 'rb');
if ($handle !== false) {
    fseek($handle, $start);
    $left = $end - $start + 1;
    while ($left > 0 && !feof($handle) && !connection_aborted()) {
        $piece = fread($handle, (int) min(1024 * 1024, $left));
        if ($piece === false || $piece === '') {
            break;
        }
        echo $piece;
        flush();
        $left -= strlen($piece);
    }
    fclose($handle);
}
exit;
