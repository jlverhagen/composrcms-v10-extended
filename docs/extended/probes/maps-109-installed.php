<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['content_oop_api','data_mappr','user_mappr','seed','catalogue','members','again','repeat'],true)) exit('isolation');
$probe = new mysqli('localhost','fixture','','fresh');
if ($probe->query('SELECT @@datadir,@@skip_networking')->fetch_row() !== [$dir.'/db/','1']) exit('database');
$probe->close();
chdir(__DIR__);
$FILE_BASE = __DIR__;
$RELATIVE_PATH = '';
$EXTERNAL_CALL = true;
ob_start();
require __DIR__.'/sources/global.php';
$db = $GLOBALS['SITE_DB'];
foreach ([$db,$GLOBALS['FORUM_DB']] as $conn) {
    $info = $conn->query('SELECT DATABASE() AS dbname, @@datadir AS basepath')[0];
    if ($info['dbname'] !== 'fresh' || $info['basepath'] !== $dir.'/db/' || $conn->get_table_prefix() !== 'cms_') exit('database');
}


function early($ok,$label) {
    if (!$ok) throw new RuntimeException($label);
}
error_reporting(E_ALL);
set_error_handler(static function ($n,$s,$f,$l) {
    if (error_reporting() & $n) throw new ErrorException($s,0,$n,$f,$l);
    return false;
});
try {
    require_code('failure');
    set_throw_errors();
    require_code('notifications');
    $GLOBALS['NOTIFICATIONS_ON'] = false;
    early(get_option('site_closed')==='1','closed');
    foreach (['files','files2','abstract_file_manager','addons','addons2'] as $code) require_code($code);
    require_lang('addons');
    $registered = fn($id) => $db->query_select_value_if_there('addons','addon_name',['addon_name'=>$id]);
    if (!in_array($phase,['seed','catalogue','members','again','repeat'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['content_oop_api','data_mappr','user_mappr'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }



        early(is_guest(),'guest');
        if (in_array($phase,['members','repeat'])) {
function user_map_render($args = []) {
    return do_block('main_google_map_users', $args + ['geolocate_user'=>'0'], 0)->evaluate();
}
    require_code('zones');
    require_code('hooks/systems/cns_cpf_filter/latitude');
    $GLOBALS['CONFIG_OPTIONS_CACHE']['google_map_key']['_cached_string_value'] = '';
    early(is_guest() && get_option('google_map_key') === '', 'guest fixture');
    $db = $GLOBALS['FORUM_DB'];
    $p = $db->get_table_prefix();
    $fields = (new Hook_cns_cpf_filter_latitude())->to_enable();
    early($fields === ['latitude'=>true,'longitude'=>true], 'GPS filter');
    $keys = [];
    foreach ($fields as $name=>$enabled) {
        $row = $db->query_select('f_custom_fields', ['id','cf_public_view','cf_owner_view','cf_type'], ['cf_name'=>'cms_'.$name])[0];
        early($row['cf_type'] === 'float' && !$row['cf_public_view'] && !$row['cf_owner_view'], $name);
        $keys[] = 'field_'.(int)$row['id'];
    }
    $db->query("CREATE TEMPORARY TABLE {$p}f_members (id INT PRIMARY KEY, m_username VARCHAR(40), m_primary_group INT)");
    $db->query("CREATE TEMPORARY TABLE {$p}f_member_custom_fields (mf_member_id INT PRIMARY KEY, {$keys[0]} DOUBLE, {$keys[1]} DOUBLE)");
    $empty = user_map_render();
    early(!str_contains($empty, 'map_canvas') && trim(strip_tags($empty)) !== '', 'empty');
    $db->query("INSERT INTO {$p}f_members VALUES (940001,'MapOne',5),(940002,'MapTwo',7),(940003,'MissingLat',5),(940004,'MissingLon',7)");
    $db->query("INSERT INTO {$p}f_member_custom_fields VALUES (940001,12.25,-45.5),(940002,0,0),(940003,NULL,7),(940004,5,NULL),(940005,88.25,99)");
    $all = user_map_render();
    early(str_contains($all, 'MapOne') && str_contains($all, 'MapTwo'), 'guest markers');
    early(str_contains($all, '12.25') && str_contains($all, '-45.5'), 'coordinates');
    early(!str_contains($all, 'Missing') && !str_contains($all, '88.25'), 'incomplete and orphan');
    early(!str_contains($all, 'set_coordinates.php'), 'no guest setter');
    $one = user_map_render(['filter_usergroup'=>'5']);
    early(str_contains($one, 'MapOne') && !str_contains($one, 'MapTwo'), 'primary group');
    $two = user_map_render(['filter_term'=>'Two']);
    early(str_contains($two, 'MapTwo') && !str_contains($two, 'MapOne'), 'name');
    $none = user_map_render(['filter_usergroup'=>'5','filter_term'=>'Two']);
    early(!str_contains($none, 'map_canvas'), 'combined filter');
    $custom = user_map_render(['width'=>'615','height'=>'280','zoom'=>'8','cluster'=>'1']);
    early(str_contains($custom, 'width: 615px; height: 280px') && str_contains($custom, 'zoom: 8'), 'dimensions');
    early(str_contains($custom, 'markerclusterer_packed.js') && !str_contains($all, 'markerclusterer_packed.js'), 'cluster');
    $geo = user_map_render(['filter_term'=>'NoSuchFixture','geolocate_user'=>'1']);
    early(str_contains($geo, 'var data=[];') && !str_contains($geo, 'set_coordinates.php'), 'empty geolocation markup');

        } else {
            foreach (['content3','catalogues2','filtercode','fields','form_templates','blocks/main_google_map'] as $code) require_code($code);
            require_lang('locations');
            $name='w15map109';
            $file=$dir.'/entries.json';
            if ($phase==='seed') {
                early(!$db->query_select('catalogues',['c_name'],['c_name'=>$name]),'unique');
                actual_add_catalogue($name,'W15 map','Synthetic locations',0,0,'Private',0);
                foreach (['Title'=>'short_text','Latitude'=>'float','Longitude'=>'float'] as $label=>$type) {
                    $f[$label]=actual_add_catalogue_field($name,$label,'',$type,null,0,1,0,'',0);
                }
                $cat=actual_add_catalogue_category($name,'Map points','','Private',null);
                $admin=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
                foreach (['valid'=>['1.25','2.5'],'draft'=>['3.5','4.75'],'blank'=>['','']] as $k=>$pos) {
                    $ids[$k]=actual_add_catalogue_entry($cat,0,'Private',0,0,0,[$f['Title']=>'W15 map '.$k.' point',$f['Latitude']=>$pos[0],$f['Longitude']=>$pos[1]],time(),$admin);
                    if ($k!=='draft') $db->query_update('catalogue_entries',['ce_validated'=>1],['id'=>$ids[$k]],'',1);
                }
                file_put_contents($file,json_encode($ids));
            } else {
                $ids=json_decode(file_get_contents($file),true);
                init__content3();
                $args=[$name,['id','Title','Latitude','Longitude'],['id'=>$ids['valid']]];
                $rows=catalogue_query_select(...$args);
                early(count($rows)===1 && $rows[0]['Title']==='W15 map valid point' && (float)$rows[0]['Latitude']===1.25 && (float)$rows[0]['Longitude']===2.5,'projection');
                early(catalogue_query_select(...$args)===$rows && catalogue_query_select($name,['id'],['id'=>-30109])===[],'warm');
                $base=['catalogue'=>$name,'latfield'=>'Latitude','longfield'=>'Longitude','title'=>'W15','extra_sources'=>''];
                $block=new Block_main_google_map();
                foreach ([[],['filter'=>'id='.$ids['valid']],['cluster'=>'1','width'=>'640','height'=>'240'],['select'=>'/']] as $i=>$extra) {
                    $html=$block->run($extra+$base)->evaluate();
                    early(str_contains($html,'W15 map valid point')===($i!==3) && !str_contains($html,'W15 map draft point') && !str_contains($html,'W15 map blank point'),'markers '.$i);
                }
            }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
