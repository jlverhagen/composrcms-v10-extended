<?php
/** Read-only, local approval check for cached markup. @package extended_media_rendering */
$FILE_BASE = dirname(__DIR__);
$RELATIVE_PATH = 'data_custom';
chdir($FILE_BASE);
$FORCE_INVISIBLE_GUEST = true;
$EXTERNAL_CALL = true;
require $FILE_BASE . '/sources/global.php';
require_code('extended_peertube');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
$video = extended_peertube_video($_GET['video'] ?? null, get_option('peertube_origins', true));
echo json_encode(['embed' => $video['embed'] ?? null]);
exit;
