<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['tag_cloud','top_posters','google_search','youtube_channel_integration_block','seed','cold','warm','session','staff'],true)) exit('isolation');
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
    if (!in_array($phase,['seed','cold','warm','session','staff'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['tag_cloud','top_posters','google_search','youtube_channel_integration_block'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }


        $page='w15discovery';
        $file=__DIR__.'/pages/comcode_custom/EN/'.$page.'.txt';
        $admin=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        if ($phase==='seed') {
            early(!file_exists($file),'fresh');
            $text=<<<'COMCODE'
[title]W15Discovery[/title]

[block="W15Engine" page_name="w15discovery"]side_google_search[/block]

[block]main_google_results[/block]
COMCODE;
            early(file_put_contents($file,$text)===strlen($text),'write');
            $db->query_insert('comcode_pages',['the_page'=>$page,'the_zone'=>'','p_parent_page'=>'','p_order'=>1,'p_add_date'=>time(),'p_edit_date'=>null,'p_submitter'=>$admin,'p_validated'=>1,'p_show_as_edit'=>0]);
        } elseif ($phase==='session') {
            require_code('users_inactive_occasionals');
            create_session($admin,1);
        } else {

            $staff=$phase==='staff';
            early($staff?get_member()===$admin:is_guest(),'actor');
            early(!multi_lang_content() && has_caching_for('block'),'cache');
            $html=request_page($page,true,'',null,true)->evaluate();
            foreach (['W15Engine','cse-search-form','gcse:searchresults-only','no_search_entered'] as $m) early(str_contains($html,$m),$m);
            $alt=do_block('side_google_search',['param'=>'W15Second'])->evaluate();
            early(str_contains($alt,'W15Second') && !str_contains($alt,'W15Engine'),'engine');
            $db->query('CREATE TEMPORARY TABLE cms_f_posts (p_poster INT,p_validated INT,p_post TEXT)');
            $db->query("INSERT INTO cms_f_posts VALUES ($admin,1,REPEAT('a',80)),($admin,1,REPEAT('b',120)),($admin,0,REPEAT('c',900))");
            $ranking=do_block('main_best_posters',['cache'=>'0','max'=>'1'])->evaluate();
            early(str_contains($ranking,'W01Admin') && str_contains($ranking,'100 letters') && str_contains($ranking,'2 posts'),'ranking');
            $present=true;
        $guest=(int)$GLOBALS['FORUM_DRIVER']->get_guest_group();
        $db->query('CREATE TEMPORARY TABLE cms_news (id INT PRIMARY KEY, news_category INT, validated INT)');
        $db->query('CREATE TEMPORARY TABLE cms_videos (id INT PRIMARY KEY, cat VARCHAR(20), validated INT)');
        $db->query('CREATE TEMPORARY TABLE cms_seo_meta_keywords (meta_for_type VARCHAR(40),meta_for_id VARCHAR(40),meta_keyword VARCHAR(50))');
        $db->query('CREATE TEMPORARY TABLE cms_group_category_access (group_id INT,category_name VARCHAR(40),module_the_name VARCHAR(40))');
        $db->query("INSERT INTO cms_group_category_access VALUES ($guest,'1','news'),($guest,'open','galleries')");
        $db->query("INSERT INTO cms_news VALUES (1,1,1),(2,2,1),(3,1,0)");
        $db->query("INSERT INTO cms_videos VALUES (1,'open',1),(2,'closed',1),(3,'open',0)");
        $public=['newsopen','videoopen'];
        $all=[];
        foreach (['news','video'] as $type) {
            foreach ([1=>'open',2=>'restricted',3=>'pending'] as $key=>$suffix) {
                $all[]=$type.$suffix;
                $db->query("INSERT INTO cms_seo_meta_keywords VALUES ('$type','$key','$type$suffix')");
            }
        }
        $show = static function ($flag,$expected,$cache='1') use ($present) {
            $map=['param'=>'news,video','cache'=>$cache,'title'=>'W15 isolation '.PHP_VERSION.' '.intval($present)];
            if ($flag!==null) $map['apply_permissions']=$flag;
            $html=do_block('side_tag_cloud',$map)->evaluate();
            preg_match_all('#<a [^>]*rel="tag"[^>]*>([^<]+)</a>#',$html,$m);
            sort($expected);
            sort($m[1]);
            if ($m[1]!==$expected) throw new RuntimeException('tags '.json_encode($m[1]));
            early(str_contains($html,'id="tag_sphere"')===$present, 'template and tags '.($flag??'default').' '.$cache);
        };

        $show(null,$staff?$all:$public);
        $show('1',$staff?$all:$public);
        $db->query("UPDATE cms_seo_meta_keywords SET meta_keyword='updated' WHERE meta_keyword='newsopen'");
        $show(null,$staff?$all:$public);
        $changed=$staff?$all:$public;
        $changed[0]='updated';
        $show(null,$changed,'0');
        class W15Playlist {
            public $context;
            public static int $calls=0;
            private string $body='{"pageInfo":{"totalResults":0},"items":[]}';
            public function stream_open($path,$mode,$options,&$opened) {
                early(str_starts_with($path,'https://www.googleapis.com/youtube/v3/playlistItems?') && str_contains($path,'playlistId=W15List'),'playlist');
                self::$calls++;
                return true;
            }
            public function stream_read($n) { $r=substr($this->body,0,$n);$this->body=substr($this->body,$n);return $r; }
            public function stream_eof() { return $this->body===''; }
            public function stream_stat() { return []; }
        }
        early(stream_wrapper_unregister('https'),'offline');
        try {
            early(stream_wrapper_register('https',W15Playlist::class),'fixture');
            $out=do_block('youtube_channel',['api_key'=>'offline','playlist_id'=>'W15List','cache'=>'0'])->evaluate();
            early(W15Playlist::$calls===1 && str_contains($out,'beyond the end of the playlist')===$staff && str_contains($out,'technical difficulties with YouTube')!==$staff,'empty list');
        } finally {
            stream_wrapper_restore('https');
        }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
