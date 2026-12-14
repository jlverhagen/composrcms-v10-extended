<?php
// Closed private FPM clone only. Use synthetic markers and disable networking.
if (!isset($dir) || __DIR__ !== $dir || !addon_installed('user_mappr') || get_option('site_closed') !== '1') exit('fixture');
error_reporting(E_ALL);
set_error_handler(static function ($n, $s, $f, $l) {
    if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $f, $l);
    return false;
});
function map_check($ok, $label) {
    if (!$ok) throw new RuntimeException($label);
    echo "PASS $label\n";
}
function user_map_render($args = []) {
    return do_block('main_google_map_users', $args + ['geolocate_user'=>'0'], 0)->evaluate();
}
try {
    require_code('zones');
    require_code('hooks/systems/cns_cpf_filter/latitude');
    $GLOBALS['CONFIG_OPTIONS_CACHE']['google_map_key']['_cached_string_value'] = '';
    map_check(is_guest() && get_option('google_map_key') === '', 'guest fixture');
    $db = $GLOBALS['FORUM_DB'];
    $p = $db->get_table_prefix();
    $fields = (new Hook_cns_cpf_filter_latitude())->to_enable();
    map_check($fields === ['latitude'=>true,'longitude'=>true], 'GPS filter');
    $keys = [];
    foreach ($fields as $name=>$enabled) {
        $row = $db->query_select('f_custom_fields', ['id','cf_public_view','cf_owner_view','cf_type'], ['cf_name'=>'cms_'.$name])[0];
        map_check($row['cf_type'] === 'float' && !$row['cf_public_view'] && !$row['cf_owner_view'], $name);
        $keys[] = 'field_'.(int)$row['id'];
    }
    $db->query("CREATE TEMPORARY TABLE {$p}f_members (id INT PRIMARY KEY, m_username VARCHAR(40), m_primary_group INT)");
    $db->query("CREATE TEMPORARY TABLE {$p}f_member_custom_fields (mf_member_id INT PRIMARY KEY, {$keys[0]} DOUBLE, {$keys[1]} DOUBLE)");
    $empty = user_map_render();
    map_check(!str_contains($empty, 'map_canvas') && trim(strip_tags($empty)) !== '', 'empty');
    $db->query("INSERT INTO {$p}f_members VALUES (940001,'MapOne',5),(940002,'MapTwo',7),(940003,'MissingLat',5),(940004,'MissingLon',7)");
    $db->query("INSERT INTO {$p}f_member_custom_fields VALUES (940001,12.25,-45.5),(940002,0,0),(940003,NULL,7),(940004,5,NULL),(940005,88.25,99)");
    $all = user_map_render();
    map_check(str_contains($all, 'MapOne') && str_contains($all, 'MapTwo'), 'guest markers');
    map_check(str_contains($all, '12.25') && str_contains($all, '-45.5'), 'coordinates');
    map_check(!str_contains($all, 'Missing') && !str_contains($all, '88.25'), 'incomplete and orphan');
    map_check(!str_contains($all, 'set_coordinates.php'), 'no guest setter');
    $one = user_map_render(['filter_usergroup'=>'5']);
    map_check(str_contains($one, 'MapOne') && !str_contains($one, 'MapTwo'), 'primary group');
    $two = user_map_render(['filter_term'=>'Two']);
    map_check(str_contains($two, 'MapTwo') && !str_contains($two, 'MapOne'), 'name');
    $none = user_map_render(['filter_usergroup'=>'5','filter_term'=>'Two']);
    map_check(!str_contains($none, 'map_canvas'), 'combined filter');
    $custom = user_map_render(['width'=>'615','height'=>'280','zoom'=>'8','cluster'=>'1']);
    map_check(str_contains($custom, 'width: 615px; height: 280px') && str_contains($custom, 'zoom: 8'), 'dimensions');
    map_check(str_contains($custom, 'markerclusterer_packed.js') && !str_contains($all, 'markerclusterer_packed.js'), 'cluster');
    $geo = user_map_render(['filter_term'=>'NoSuchFixture','geolocate_user'=>'1']);
    map_check(str_contains($geo, 'var data=[];') && !str_contains($geo, 'set_coordinates.php'), 'empty geolocation markup');
} catch (Throwable $e) {
    echo 'FAIL '.basename($e->getFile()).':'.$e->getLine().' '.$e->getMessage()."\n";
} finally {
    restore_error_handler();
}
