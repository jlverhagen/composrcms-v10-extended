<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    user_mappr
 */

// Legacy tooltip lookups are retired. Labels come from the same filtered result as the points.
header('Cache-Control: private, no-store');
http_response_code(410);
exit;
