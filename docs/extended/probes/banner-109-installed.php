<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['charity_banners','banner_click_points','seed','view','first','final'],true)) exit('isolation');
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
    if (!in_array($phase,['seed','view','first','final'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['charity_banners','banner_click_points'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }



        foreach (['users_inactive_occasionals','cns_members','cns_members_action','cns_members_action2','points','points2','banners','banners2','banners3','blocks/main_buttons'] as $code) require_code($code);
        early(addon_installed('points') && addon_installed('banners'),'dependencies');
        $name='w15campaign';
        $type='w15buttons';
        $state=$dir.'/balance.json';
        if ($phase==='seed') {
            $id=cns_make_member('W15Viewer',bin2hex(random_bytes(20)),'viewer@example.invalid',[],null,null,null,[],allow_emails:0,allow_emails_from_staff:0);
            early(!is_guest($id),'member');
            add_banner_type($type,0,120,60,1024,0);
            foreach (['composr','firefox','w3c-css'] as $i=>$image) {
                add_banner($i===0?$name:'w15other'.$i,'data_custom/images/causes/'.$image.'.gif','Local '.$i,'Fixture '.$i,'',20,get_base_url().'/index.php?page=start',1,'Synthetic',BANNER_CAMPAIGN,null,$id,1,$type);
            }
            create_session($id,1);
        } else {
            $id=$db->query_select_value('f_members','id',['m_username'=>'W15Viewer']);
            early(get_member()===$id,'session');
            $gifts=(int)$db->query_select_value('gifts','COUNT(*)',['gift_to'=>$id]);
            $balance=available_points($id);
            $n=['view'=>0,'first'=>1,'final'=>2][$phase];
            if (!$n) file_put_contents($state,json_encode([$balance,$gifts]));
            [$initial,$before]=json_decode(file_get_contents($state),true);
            $clicks=$db->query_select('banner_clicks',['c_member_id'],['c_banner_id'=>$name]);
            early(count($clicks)===$n,'clicks');
            foreach ($clicks as $row) early(is_guest($row['c_member_id']),'guest log');
            $banner=$db->query_select('banners',['hits_to','campaign_remaining'],['name'=>$name])[0];
            early($banner['hits_to']===min(1,$n) && $banner['campaign_remaining']===20-min(1,$n),'campaign');
            echo 'delta '.($balance-$initial).' gifts '.($gifts-$before)."\n";
            early($balance-$initial===$n && $gifts-$before===$n,'awards');
            $check=static fn($ok,$message)=>early($ok,$message);
        $buttons = $GLOBALS['SITE_DB']->query_select('banner_types', array('*'), array('id' => 'buttons'))[0];
        $check($buttons['t_image_width'] === 120 && $buttons['t_image_height'] === 60, 'native_installed_buttons_type');
        $seeds = $GLOBALS['SITE_DB']->query_select('banners', array('name', 'img_url', 'validated'), array('b_type' => 'buttons'), 'ORDER BY name');
        $check(count($seeds) === 17, 'seventeen_native_installer_seeds');
        $missing_images = array();
        foreach ($seeds as $row) {
            if (!is_file(get_custom_file_base() . '/' . $row['img_url'])) $missing_images[] = $row['img_url'];
        }
        $check($missing_images === array('data_custom/images/causes/gnu.gif') && is_file(get_custom_file_base() . '/data_custom/images/causes/GNU.gif'), 'known_gnu_case_mismatch_only');

        $types=[3=>$type];
        $case_count = 0;
        foreach ($types as $count => $id) foreach (array('', 'side') as $extra) foreach (array(null, 0, 1, 2, 10) as $max) {
            $map = array('param' => $id, 'extra' => $extra, 'title' => 'café & <title>', 'height' => '180px', 'cache' => '0');
            if ($max !== null) $map['max'] = strval($max);
            $html = do_block('main_buttons', $map, 0)->evaluate();
            $n = $case_count++;
            $check(substr_count($html, '<div class="banner_wrap">') === min($count, $max ?? 100), 'native_banner_count_' . $n);
            $check(strpos($html, 'café &amp; &lt;title&gt;') !== false, 'escaped_title_' . $n);
            $check((strpos($html, 'class="banner_side"') !== false) === ($extra === 'side'), 'native_layout_' . $n);
            $check(strpos($html, 'height: 180px!important;') !== false, 'height_' . $n);
        }
        $gif_count = 0;
        foreach (glob(get_custom_file_base() . '/data_custom/images/causes/*.gif') as $path) {
            $bytes = file_get_contents($path); $meta = getimagesizefromstring($bytes); $image = imagecreatefromstring($bytes);
            $check($meta !== false && $meta[2] === IMAGETYPE_GIF && $image instanceof GdImage && imagesx($image) === $meta[0] && imagesy($image) === $meta[1], 'native_gif_' . basename($path));
            $gif_count++; unset($image);
        }
        $check($gif_count === 17, 'seventeen_gif_decodes');

        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
