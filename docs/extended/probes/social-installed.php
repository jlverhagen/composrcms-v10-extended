<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'social31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['facebook_support','locations_catalogues','cold','warm'],true)) exit('isolation');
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
    if (!in_array($phase,['cold','warm'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['facebook_support','locations_catalogues'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }
        require_code('config2');
        require_code('hooks/systems/login_providers/facebook');
        $guest=get_member();
        early(is_guest($guest) && (new Hook_login_provider_facebook())->try_login($guest,true)===$guest,'guest');
        require_code('facebook/facebook');
        class W15Callback extends Facebook {
            public function current() { return $this->getCurrentUrl(); }
        }
        $sdk=new W15Callback(['appId'=>'123456','secret'=>'fixture']);
        $uri=$_SERVER['REQUEST_URI'];
        $_SERVER['REQUEST_URI']='/check.php?page=start&code=fixture&state=fixture&signed_request=fixture&keep=a%20b';
        early($sdk->current()==='http://fresh.invalid/check.php?page=start&keep=a%20b','callback');
        $_SERVER['REQUEST_URI']=$uri;
        $blocks=[];
        foreach (['page','comments','like'] as $name) {
            require_code('blocks/main_facebook_'.$name);
            $class='Block_main_facebook_'.$name;
            $blocks[$name]=new $class();
            early($blocks[$name]->run([])->evaluate()==='','disabled '.$name);
        }
        set_option('facebook_appid','123456');
        set_option('facebook_uid','W15Example');
        foreach ($blocks as $name=>$obj) {
            $html=$obj->run([])->evaluate();
            early(str_contains($html,'class="fb-'.$name.'"'),'enabled '.$name);
            if ($name==='page') early(str_contains($html,'data-width="340"') && str_contains($html,'W15Example'),'default page');
        }
        $html=$blocks['page']->run(['width'=>'480','height'=>'600','show_posts'=>'1','show_fans'=>'1','show_cover_photo'=>'1'])->evaluate();
        foreach (['width="480"','height="600"','show-posts="true"','show-facepile="true"','hide-cover="false"'] as $needle)
            early(str_contains($html,'data-'.$needle),$needle);
        set_option('facebook_appid','');
        set_option('facebook_uid','');
        require_code('locations_catalogues_install');
        require_code('locations_catalogues_geopositioning');
        early(remove_accents('Café')==='Cafe','accent');
        early(abs(latlong_distance_miles(0,0,0,1)-69.1)<0.1 && abs(latlong_distance_miles(0,0,0,1,false)-111.2)<0.1,'units');
        if ($phase==='cold') {
            early(find_nearest_location(0.0,0.0)===null,'empty');
            foreach ([['near',44.0001,-88.0],['far',44.0003,-88.0],['date',0.0,-179.9999],['pole',89.9999,90.0],['unknown',null,null]] as [$place,$lat,$lon]) {
                $db->query_insert('locations',['l_place'=>$place,'l_type'=>'city','l_continent'=>'NA','l_country'=>'US',
                    'l_parent_1'=>'','l_parent_2'=>'','l_parent_3'=>'','l_population'=>null,'l_latitude'=>$lat,'l_longitude'=>$lon]);
            }
            foreach ([990001=>44.0001,990002=>-88.0] as $field=>$value)
                $db->query_insert('catalogue_efv_float',['cf_id'=>$field,'ce_id'=>990003,'cv_value'=>$value]);
        }
        early($db->query_select_value('locations','COUNT(*)')==5,'rows');
        foreach ([[44.0,-88.0,'near'],[44.002,-88.0,'far'],[0.0,179.9999,'date'],[89.9999,0.0,'pole']] as [$lat,$lon,$expected])
            early(find_nearest_location($lat,$lon)['l_place']===$expected,$expected);
        early(find_nearest_location(44.0,-88.0,990001,990002)['ce_id']==990003,'catalogue');
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
