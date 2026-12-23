<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    meta_toolkit
 */

// This legacy URL now provides a read-only inventory. Never accept a
// password, purge list or confirmation from an old cleanup form.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit('Only the read-only preview is available.');
}

$FILE_BASE = dirname(__DIR__);
$RELATIVE_PATH = basename(__DIR__);
$NON_PAGE_SCRIPT = true;
$FORCE_INVISIBLE_GUEST = false;
$EXTERNAL_CALL = false;
require $FILE_BASE . '/sources/global.php';

header('Cache-Control: no-store');
header('Content-Type: text/plain; charset=' . get_charset());
if (!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member())) {
    http_response_code(403);
    exit('Administrator access required.');
}

require_code('database_relations');
echo cleanout_preview(get_param_string('scope', 'help'));

/**
 * Historical flags are hints, never instructions for deletion.
 */
function cleanout_preview($scope)
{
    $out = "Read-only cleanup preview. No data will be removed.\n";
    $out .= "Verify an independent database and file restore before manual maintenance. Preserve translations and attachment references.\n";
    if ($scope === 'attachments') {
        $tables = array('attachments', 'attachment_refs');
    } elseif (($scope === 'logs') || ($scope === 'aggressive')) {
        $tables = array();
        foreach (get_table_purpose_flags() as $table => $flags) {
            // FLUSHABLE includes the aggressive bit. Match the complete mask.
            $normal = (($flags & TABLE_PURPOSE__FLUSHABLE) === TABLE_PURPOSE__FLUSHABLE);
            $aggressive = (($flags & TABLE_PURPOSE__FLUSHABLE_AGGRESSIVE) !== 0);
            if (($scope === 'logs') ? $normal : ($aggressive && !$normal)) {
                $tables[] = $table;
            }
        }
    } else {
        return $out . "Select ?scope=logs for the historical flushable group, ?scope=aggressive for additional tables or ?scope=attachments for attachment metadata.\n";
    }
    sort($tables, SORT_STRING);
    $out .= "Site database tables in " . $scope . " (historical classifications may be incomplete)\n";
    foreach ($tables as $table) {
        if ($GLOBALS['SITE_DB']->table_exists($table)) {
            $out .= '  ' . $table . "\n";
        }
    }
    return $out;
}
