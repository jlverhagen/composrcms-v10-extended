<?php

/**
 * @package    thumbnail_editor
 */

/*
* http://www.webmotionuk.com/php-jquery-image-upload-and-crop/
* Copyright (c) 2008 http://www.webmotionuk.com / http://www.webmotionuk.co.uk
* "PHP & Jquery image upload & crop"
* Date: 2008-11-21
* Ver 1.2
* Redistributions of source code must retain the above copyright notice, this list of conditions and the following disclaimer.
* Redistributions in binary form must reproduce the above copyright notice, this list of conditions and the following disclaimer in the documentation and/or other materials provided with the distribution.
*
* THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS "AS IS" AND
* ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT LIMITED TO, THE IMPLIED
* WARRANTIES OF MERCHANTABILITY AND FITNESS FOR A PARTICULAR PURPOSE ARE DISCLAIMED.
* IN NO EVENT SHALL THE COPYRIGHT OWNER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT, INDIRECT,
* INCIDENTAL, SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING, BUT NOT LIMITED TO,
* PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES; LOSS OF USE, DATA, OR PROFITS; OR BUSINESS
* INTERRUPTION) HOWEVER CAUSED AND ON ANY THEORY OF LIABILITY, WHETHER IN CONTRACT,
* STRICT LIABILITY, OR TORT (INCLUDING NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF
* THE USE OF THIS SOFTWARE, EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.
*
*/
$FILE_BASE = dirname(__DIR__, 2);
$RELATIVE_PATH = '';
$EXTERNAL_CALL = false;
chdir($FILE_BASE);
require $FILE_BASE . '/sources/global.php';

// Thumbnail Editor 217. Resolve an exact local pair before reading image bytes.
function thumbnail_editor_number($value, $min, $max)
{
    if ((!is_int($value) && !is_string($value)) || !preg_match('/^(0|[1-9][0-9]{0,8})$/D', (string)$value) || intval($value) < $min || intval($value) > $max) {
        warn_exit('Invalid crop or thumbnail dimensions.');
    }
    return intval($value);
}

function thumbnail_editor_path($value, $folder)
{
    // Only direct, unambiguous local filenames in the matching upload directory.
    $prefix = 'uploads/' . $folder . '/';
    if (!is_string($value) || !preg_match('~^' . $prefix . '[A-Za-z0-9_][A-Za-z0-9_.-]{0,239}\\.(?:png|jpe?g)$~iD', $value) || !str_starts_with($value, $prefix)) {
        warn_exit('This image is not available for manual cropping.');
    }
    return $value;
}

function thumbnail_editor_pair($source, $target)
{
    $db = $GLOBALS['SITE_DB'];
    if (str_starts_with($source, 'uploads/filedump/')) {
        $relative = substr($source, strlen('uploads/filedump'));
        $path = substr($relative, 0, strrpos($relative, '/') + 1);
        $name = basename($source);
        if (strlen($path) > 80 || strlen($name) > 80 || !has_actual_page_access(get_member(), 'filedump', 'cms') || !has_privilege(get_member(), 'upload_filedump')) {
            access_denied('ACCESS_DENIED');
        }
        $owners = $db->query_select('filedump', array('id', 'path', 'name', 'the_member'), array('path' => $path, 'name' => $name), '', 2);
        if (count($owners) !== 1 || $owners[0]['path'] !== $path || $owners[0]['name'] !== $name || $owners[0]['the_member'] !== get_member()) {
            access_denied('ACCESS_DENIED');
        }
        if ($db->query_select('attachments', array('id'), array('a_thumb_url' => $target), '', 1)) {
            warn_exit('This thumbnail is shared with an attachment.');
        }
        return $owners[0];
    }
    if ($db->query_select('attachments', array('id'), array('a_url' => $target), '', 1)) {
        warn_exit('An original cannot be used as the output.');
    }
    $rows = $db->query_select('attachments', array('id', 'a_member_id', 'a_url', 'a_thumb_url'), array('a_thumb_url' => $target), '', 2);
    if (count($rows) !== 1 || $rows[0]['a_url'] !== $source || $rows[0]['a_thumb_url'] !== $target) {
        warn_exit('A unique attachment and separate thumbnail are required.');
    }
    $row = $rows[0];
    $member = get_member();
    if (!$GLOBALS['FORUM_DRIVER']->is_super_admin($member) && (($row['a_member_id'] !== $member) || !has_attachment_access($member, $row['id'], $db))) {
        access_denied('ACCESS_DENIED');
    }
    return $row;
}

function thumbnail_editor_local($relative)
{
    $root = realpath(get_custom_file_base());
    $path = $root . '/' . $relative;
    clearstatcache(true);
    if ($root === false || realpath($path) !== $path || !is_file($path) || !is_readable($path) || (@stat($path)['nlink'] ?? 0) !== 1) {
        warn_exit('A regular local image is required.');
    }
    return $path;
}

// Work from one bounded snapshot. No CMS repair, conversion or save helper runs on the original.
function thumbnail_editor_decode($path)
{
    $limit = 12 * 1024 * 1024;
    $size = filesize($path);
    if ($size === false || $size < 1 || $size > $limit) {
        warn_exit('Invalid source image size.');
    }
    $meta = @getimagesize($path);
    $type = strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'png' ? IMAGETYPE_PNG : IMAGETYPE_JPEG;
    if (!$meta || $meta[2] !== $type || min($meta[0], $meta[1]) < 1 || max($meta[0], $meta[1]) > 8192 || $meta[0] * $meta[1] > 12000000) {
        warn_exit('Use a static PNG or JPEG up to 12 megapixels.');
    }
    $memory = trim(ini_get('memory_limit'));
    $factor = array('k' => 1024, 'm' => 1048576, 'g' => 1073741824);
    $budget = intval($memory) * ($factor[strtolower(substr($memory, -1))] ?? 1);
    if ($budget > 0 && memory_get_usage(true) + 2 * $size + 8 * $meta[0] * $meta[1] + 24000000 > $budget) {
        warn_exit('Insufficient memory for this image.');
    }
    $bytes = @file_get_contents($path, false, null, 0, $limit + 1);
    if ($bytes === false || strlen($bytes) !== $size || @getimagesizefromstring($bytes) !== $meta) {
        warn_exit('The image changed or is unreadable.');
    }
    if ($type === IMAGETYPE_PNG) {
        for ($pos = 8; $pos + 12 <= $size; $pos += 12 + $length) {
            $length = unpack('N', substr($bytes, $pos, 4))[1];
            if ($length > $size - $pos - 12 || substr($bytes, $pos + 4, 4) === 'acTL') {
                warn_exit('Animated or malformed PNG files cannot be cropped.');
            }
        }
    }
    $image = @imagecreatefromstring($bytes);
    if (!$image || imagesx($image) !== $meta[0] || imagesy($image) !== $meta[1]) {
        warn_exit('Invalid source image.');
    }
    return $image;
}

function thumbnail_editor_render($image, $x, $y, $w, $h, $out_width, $out_height)
{
    if ($x < 0 || $y < 0 || min($w, $h, $out_width, $out_height) < 1 || max($out_width, $out_height) > 1024 ||
        $x + $w > imagesx($image) || $y + $h > imagesy($image)) {
        warn_exit('The crop must fit inside the original image.');
    }
    $canvas = imagecreatetruecolor($out_width, $out_height);
    imagealphablending($canvas, false);
    imagesavealpha($canvas, true);
    if (!imagecopyresampled($canvas, $image, 0, 0, $x, $y, $out_width, $out_height, $w, $h)) {
        warn_exit('Could not render the crop.');
    }
    return $canvas;
}

function thumbnail_editor_preview($image)
{
    ob_start();
    $ok = imagepng($image);
    $data = ob_get_clean();
    if (!$ok || $data === '') {
        warn_exit('Could not render the preview.');
    }
    return 'data:image/png;base64,' . base64_encode($data);
}

function thumbnail_editor_revision($record, $original, $destination)
{
    $old = hash_file('sha256', $destination);
    $source_hash = hash_file('sha256', $original);
    if (!$old || !$source_hash) {
        warn_exit('Could not verify the image files.');
    }
    return hash('sha256', serialize(array($record, $original, $destination, $source_hash, $old)));
}

function thumbnail_editor_save($source, $target, $record, $revision, $crop)
{
    $destination = thumbnail_editor_local($target);
    $handle = @fopen($destination, 'rb');
    if (!$handle || !flock($handle, LOCK_EX | LOCK_NB)) {
        warn_exit('This thumbnail is busy. Reopen it and try again.');
    }
    $temporary = null;
    $saved = false;
    try {
        $original = thumbnail_editor_local($source);
        $current = thumbnail_editor_pair($source, $target);
        if ($current !== $record || thumbnail_editor_revision($current, $original, $destination) !== $revision) {
            warn_exit('The images or ownership changed. Reopen the editor.');
        }
        $png = strtolower(pathinfo($destination, PATHINFO_EXTENSION)) === 'png';
        ob_start();
        $ok = $png ? imagepng($crop) : imagejpeg($crop, null, 90);
        $encoded = ob_get_clean();
        $info = @getimagesizefromstring($encoded);
        if (!$ok || !$info || $info[0] !== imagesx($crop) || $info[1] !== imagesy($crop) || $info[2] !== ($png ? IMAGETYPE_PNG : IMAGETYPE_JPEG)) {
            warn_exit('Could not encode the requested thumbnail.');
        }
        $temporary = @tempnam(dirname($destination), '.thumb-');
        clearstatcache(true);
        if ($temporary && dirname($temporary) === dirname($destination) &&
            @file_put_contents($temporary, $encoded) === strlen($encoded) &&
            @chmod($temporary, fileperms($destination) & 0777) &&
            realpath($destination) === $destination &&
            fstat($handle)['ino'] === fileinode($destination) &&
            thumbnail_editor_revision($record, $original, $destination) === $revision) {
            $saved = @rename($temporary, $destination);
        }
    } finally {
        if (!$saved && $temporary && is_file($temporary)) {
            @unlink($temporary);
        }
        flock($handle, LOCK_UN);
        fclose($handle);
    }
    if (!$saved) {
        warn_exit('Could not safely replace the thumbnail.');
    }
    clearstatcache(true, $destination);
    sync_file($destination);
}

require_code('attachments');
if (is_guest() || !has_zone_access(get_member(), 'adminzone')) {
    access_denied('ADMIN_ONLY');
}

require_code('csrf_filter');
$method = $_SERVER['REQUEST_METHOD'] ?? '';
$action = ($method === 'GET') ? 'view' : ($_POST['action'] ?? null);
if (!in_array($method, array('GET', 'POST'), true) || !in_array($action, array('view', 'preview', 'save'), true) || isset($_POST['upload_thumbnail']) || !csrf_filter_active() || ($method === 'POST' && $action === 'view')) {
    warn_exit('Open a new thumbnail editor form.');
}
if ($method === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || $token === '' || !$GLOBALS['SITE_DB']->query_select('post_tokens', array('token'), array('token' => $token, 'member_id' => get_member(), 'session_id' => get_session_id()), '', 1)) {
        access_denied('ACCESS_DENIED');
    }
    check_csrf_token($token);
}
$width = thumbnail_editor_number($_GET['thumb_width'] ?? get_option('thumb_width'), 1, 1024);
$height = thumbnail_editor_number($_GET['thumb_height'] ?? get_option('thumb_width'), 1, 1024);
$source = $_GET['file'] ?? null;
$target = $_GET['thumb'] ?? null;
if (is_string($source) && str_starts_with($source, 'uploads/filedump/')) {
    if (!preg_match('~^uploads/filedump/(?:[A-Za-z0-9_-][A-Za-z0-9_.-]*/)*[A-Za-z0-9_-][A-Za-z0-9_.-]*\\.(?:png|jpe?g)$~iD', $source) || !is_string($target)) {
        warn_exit('Invalid File Dump image.');
    }
    $prefix = 'uploads/auto_thumbs/' . strval($width) . '__';
    $expected = $prefix . url_to_filename(get_custom_base_url() . '/' . $source);
    if ($target !== $expected && $target !== $prefix . url_to_filename($source)) {
        warn_exit('A matching File Dump thumbnail is required.');
    }
} else {
    $source = thumbnail_editor_path($source, 'attachments');
    $target = thumbnail_editor_path($target, 'attachments_thumbs');
}
$attachment = thumbnail_editor_pair($source, $target);
$original = thumbnail_editor_local($source);
$destination = thumbnail_editor_local($target);
if (filesize($destination) > 12582912 || filesize($original) > 12582912) {
    warn_exit('Invalid image size.');
}
$revision = thumbnail_editor_revision($attachment, $original, $destination);
$existing = thumbnail_editor_decode($destination);
unset($existing);
$image = thumbnail_editor_decode($original);
$iw = imagesx($image);
$ih = imagesy($image);

// All crop coordinates are original pixels, independent of display scaling.
$default_w = min($iw, max(1, (int)round($ih * $width / $height)));
$default_h = min($ih, max(1, (int)round($iw * $height / $width)));
$defaults = array('x1' => intdiv($iw - $default_w, 2), 'y1' => intdiv($ih - $default_h, 2), 'w' => $default_w, 'h' => $default_h);
$values = array();
foreach ($defaults as $key => $default) {
    $values[$key] = thumbnail_editor_number($method === 'POST' ? ($_POST[$key] ?? null) : $default, in_array($key, array('w', 'h')) ? 1 : 0, 8192);
}
$x = $values['x1'];
$y = $values['y1'];
$w = $values['w'];
$h = $values['h'];
if (abs($w * $height - $h * $width) * 2 > max($width, $height)) {
    warn_exit('Use a crop matching the requested thumbnail aspect ratio.');
}
$crop = thumbnail_editor_render($image, $x, $y, $w, $h, $width, $height);
if (thumbnail_editor_revision($attachment, $original, $destination) !== $revision) {
    warn_exit('The images changed while rendering. Reopen the editor.');
}
$selection = hash('sha256', serialize(array($revision, $values, $width, $height)));
if ($action === 'save') {
    if (($_POST['revision'] ?? null) !== $selection || ($_POST['confirm'] ?? null) !== '1') {
        warn_exit('Preview the current image before saving.');
    }
    thumbnail_editor_save($source, $target, $attachment, $revision, $crop);
}
$form_token = htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8');
$scale = min(1, 800 / $iw, 600 / $ih);
$overview = thumbnail_editor_render($image, 0, 0, $iw, $ih, max(1, (int)round($iw * $scale)), max(1, (int)round($ih * $scale)));
header('Cache-Control: private, no-store');
header('Content-Type: text/html; charset=UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Thumbnail preview</title>
<style>
body{font:1rem/1.5 system-ui,sans-serif;margin:auto;padding:1rem;max-width:58rem;color:#192b3a;background:#fff}
img{max-width:100%;height:auto;background:#eee}fieldset{display:flex;flex-wrap:wrap;gap:1rem;border:1px solid #8294a1}
label,input{display:block}input,button{font:inherit;padding:.5rem}input{width:7rem}button{margin-top:1rem}
</style>
</head>
<body><main>
<h1>Thumbnail preview</h1>
<p>Original image, <?php echo $iw; ?> × <?php echo $ih; ?> pixels. Coordinates start at the top left of the original.</p>
<img src="<?php echo thumbnail_editor_preview($overview); ?>" alt="Full image, scaled for preview">
<form method="post">
<input type="hidden" name="csrf_token" value="<?php echo $form_token; ?>">
<fieldset><legend>Crop in original pixels</legend>
<?php foreach (array('x1' => 'Left', 'y1' => 'Top', 'w' => 'Width', 'h' => 'Height') as $key => $label) { ?>
<label><?php echo $label; ?><input type="number" required name="<?php echo $key; ?>" min="<?php echo in_array($key, array('w', 'h')) ? 1 : 0; ?>" max="<?php echo in_array($key, array('x1', 'w')) ? $iw : $ih; ?>" value="<?php echo $values[$key]; ?>"></label>
<?php } ?>
</fieldset>
<button type="submit" name="action" value="preview">Preview crop</button>
</form>
<h2>Thumbnail, <?php echo $width; ?> × <?php echo $height; ?> pixels</h2>
<img src="<?php echo thumbnail_editor_preview($crop); ?>" alt="Cropped thumbnail preview">
<?php if ($action === 'preview') { ?>
<form method="post">
<input type="hidden" name="csrf_token" value="<?php echo $form_token; ?>">
<input type="hidden" name="revision" value="<?php echo $selection; ?>">
<input type="hidden" name="confirm" value="1">
<?php foreach ($values as $key => $value) { ?>
<input type="hidden" name="<?php echo $key; ?>" value="<?php echo $value; ?>">
<?php } ?>
<button type="submit" name="action" value="save">Save this thumbnail</button>
</form>
<?php } elseif ($action === 'save') { ?>
<p role="status">Thumbnail saved. The original image was preserved.</p>
<?php } else { ?>
<p>Preview your crop before saving. The original image is never replaced.</p>
<?php } ?>
</main></body></html>
