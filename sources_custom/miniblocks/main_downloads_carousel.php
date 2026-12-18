<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    downloads_carousel
 */

i_solemnly_declare(I_UNDERSTAND_SQL_INJECTION | I_UNDERSTAND_XSS | I_UNDERSTAND_PATH_INJECTION);

if (!isset($map['id'])) {
    $map['id'] = strval(db_get_first_id());
}
$id = $map['id'];

require_code('images');
require_code('downloads');
require_lang('downloads');
require_javascript('dyn_comcode');
require_css('carousels');

$subdownloads = new Tempcode();
require_code('selectcode');
$viewer = get_member();
$zone = get_module_zone('downloads');
if (addon_installed('galleries') && has_actual_page_access($viewer, 'downloads', $zone)) {
    $filter = selectcode_to_sqlfragment($id . '*', 'd.id', 'download_categories', 'parent_id', 'd.category_id', 'id');
    $where = '(' . $filter . ')';
    $validate = addon_installed('unvalidated');
    if ($validate) {
        $where .= ' AND d.validated=1';
    }

    // Apply grants before the limit so inaccessible categories cannot crowd out visible rows.
    $groups = _get_where_clause_groups($viewer);
    if ($groups !== null) {
        $category = db_string_equal_to('module_the_name', 'downloads') . ' AND category_name=' . db_cast('d.category_id', 'CHAR');
        $where .= ' AND (EXISTS(SELECT 1 FROM ' . get_table_prefix() . 'group_category_access WHERE ' . $category . ' AND (' . $groups . '))'
            . ' OR EXISTS(SELECT 1 FROM ' . get_table_prefix() . 'member_category_access WHERE ' . $category . ' AND member_id=' . strval($viewer)
            . ' AND (active_until IS NULL OR active_until>' . strval(time()) . ')))';
    }

    $privacy = addon_installed('content_privacy');
    $join = '';
    if ($privacy) {
        require_code('content_privacy');
        list($join, $privacy_where) = get_privacy_where_clause('download', 'd', $viewer);
        $where .= $privacy_where;
    }

    $all_rows = $GLOBALS['SITE_DB']->query('SELECT d.* FROM ' . get_table_prefix() . 'download_downloads d' . $join . ' WHERE ' . $where, 20, null, false, true, array('name' => 'SHORT_TRANS', 'description' => 'LONG_TRANS__COMCODE'));
    shuffle($all_rows);
    foreach ($all_rows as $d_row) {
        if (!has_category_access($viewer, 'downloads', strval($d_row['category_id']))) {
            continue;
        }

        // Check the configured picture itself, without shifting its offset to another image.
        $images = $GLOBALS['SITE_DB']->query_select('images', array('url', 'thumb_url', 'id', 'validated'), array('cat' => 'download_' . strval($d_row['id'])), 'ORDER BY id', 1, $d_row['default_pic'] - 1);
        if (empty($images) || ($validate && ($images[0]['validated'] == 0))) {
            continue;
        }
        $image = $images[0];
        if ($privacy && !has_privacy_access('image', strval($image['id']), $viewer)) {
            continue;
        }
        $d_url = build_url(array('page' => 'downloads', 'type' => 'entry', 'id' => $d_row['id']), $zone);
        $thumb_url = ensure_thumbnail($image['url'], $image['thumb_url'], 'galleries', 'images', $image['id']);
        $subdownloads->attach(hyperlink($d_url, do_image_thumb($thumb_url, render_download_box($d_row, false, false/*breadcrumbs?*/, '_SEARCH', null, false/*context?*/)), false, false));
    }
}

if ($subdownloads->is_empty()) {
    $content = static_evaluate_tempcode(paragraph(do_lang('NO_ENTRIES'), '', 'nothing_here'));
} else {
    $carousel_id = strval(mt_rand(0, mt_getrandmax()));

    $content = '
        <div id="carousel_' . $carousel_id . '" class="carousel" style="display: none">
            <div class="move_left" onkeypress="this.onmousedown(event);" onmousedown="carousel_move(' . $carousel_id . ',-100); return false;"></div>
            <div class="move_right" onkeypress="this.onmousedown(event);" onmousedown="carousel_move(' . $carousel_id . ',+100); return false;"></div>

            <div class="main">
            </div>
        </div>

        <div class="carousel_temp" id="carousel_ns_' . $carousel_id . '">
            ' . $subdownloads->evaluate() . '
        </div>

        <script>// <![CDATA[
            add_event_listener_abstract(window,\'load\',function() {
                initialise_carousel(' . $carousel_id . ');
            });
        //]]></script>
    ';
}

$tpl = put_in_standard_box(make_string_tempcode($content), do_lang('RANDOM_20_DOWNLOADS'));
$tpl->evaluate_echo();
