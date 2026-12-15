<?php
// Private FPM fixture only. Use the retained isolated w15trickstr snapshot.
if (!isset($dir) || __DIR__ !== $dir || PHP_SAPI !== 'fpm-fcgi' ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    get_option('site_closed') !== '1' || !addon_installed('galleries')) exit('fixture');
$db = $GLOBALS['SITE_DB'];
foreach ([$db, $GLOBALS['FORUM_DB']] as $conn) {
    $info = $conn->query('SELECT DATABASE() AS dbname, @@datadir AS basepath, @@skip_networking AS offline')[0];
    if ($info['dbname'] !== 'w15trickstr' || $info['basepath'] !== $dir.'/db/' || !$info['offline'] ||
        $conn->get_table_prefix() !== 'cms_') exit('database');
}
function w15_check($ok, $name) {
    if (!$ok) throw new RuntimeException($name);
    echo "PASS $name\n";
}
error_reporting(E_ALL);
set_error_handler(static function ($n, $s, $f, $l) {
    if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $f, $l);
    return false;
});
try {
    $case = $_SERVER['W15_PHASE'];
    w15_check(basename($dir)==='blocks30-8'.PHP_MINOR_VERSION && !multi_lang_content(), 'private snapshot');
    $admin = in_array($case,['before','remove','install','after','staff'],true);
    if ($admin) $GLOBALS['MEMBER_CACHED'] = 2;
    w15_check($admin ? $GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()) : (is_guest() && empty($_SERVER['HTTP_COOKIE'])), 'actor');
    foreach (['zones','failure','files','files2','abstract_file_manager','addons','addons2','form_templates','caches','search'] as $code) require_code($code);
    require_lang('addons');
    set_throw_errors();
    $packages = json_decode(file_get_contents($dir.'/blocks.json'),true,512,JSON_THROW_ON_ERROR);
    $present = !in_array($case,['absent','install'],true);
    $names = array_keys(find_installed_addons(false,false));
    sort($names);
    if ($case==='before') file_put_contents($dir.'/inventory.json',json_encode($names));
    $expected = json_decode(file_get_contents($dir.'/inventory.json'),true);
    if (!$present) $expected = array_values(array_diff($expected,array_keys($packages)));
    w15_check($names===$expected, 'complete discovery list');
    foreach ($packages as $id=>$pkg) {
        w15_check(addon_installed($id,true)===$present, 'registry '.$id);
        $rows = array_column($db->query_select('addons_files',['filename'],['addon_name'=>$id]),'filename');
        sort($rows);
        $keys = array_keys($pkg['paths']);
        sort($keys);
        w15_check($rows===($present?$keys:[]), 'registered files '.$id);
        foreach ($pkg['paths'] as $path=>$hash) {
            $file = get_file_base().'/'.$path;
            if ($present ? !is_file($file) || hash_file('sha256',$file)!==$hash : file_exists($file)) throw new RuntimeException($path);
        }
    }
    if ($case==='remove' || $case==='install') {
        foreach ($packages as $id=>$pkg) {
            if ($case==='remove') {
                w15_check(!find_addon_dependencies_on($id),'no dependants '.$id);
                inform_about_addon_uninstall($id);
                uninstall_addon($id);
            } else {
                require_code('extended_addon_confirmation');
                $file=$dir.'/'.$id.'.tar';
                $preview=extended_create_addon_confirmation($dir.'/w10',2,$file,'extended-hub',$id,$pkg['sha']);
                inform_about_addon_install($id.'.tar',null,null,true,$file);
                $ok=extended_finish_addon_confirmation($dir.'/w10',2,$preview['token'],$preview['selectable_paths']);
                $_POST=['uses_ftp'=>'0'];
                install_addon($id.'.tar',$ok['selected_paths'],true,true,$ok['archive_path']);
            }
        }
    } elseif ($case==='before' || $case==='after') {
        $all = do_block('main_best_posters',['cache'=>'0'])->evaluate();
        $one = do_block('main_best_posters',['cache'=>'0','max'=>'1'])->evaluate();
        w15_check(substr_count($all,' letters</td>')===4 && substr_count($one,' letters</td>')===1 && str_contains($one,'101 letters'),'ranking and limit');
        if ($case==='before') file_put_contents($dir.'/ranking.html',$all);
        else w15_check($all===file_get_contents($dir.'/ranking.html'),'identical ranking');
    } else {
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
            w15_check(str_contains($html,'id="tag_sphere"')===$present, 'template and tags '.($flag??'default').' '.$cache);
        };
        w15_check(has_caching_for('block'),'native block cache');
        if ($case==='repeat') {
            $db->query("UPDATE cms_seo_meta_keywords SET meta_keyword='crossrequest' WHERE meta_keyword='newsopen'");
            $show(null,$public);
            $show('1',$public);
            $show('0',$all);
            $show(null,['crossrequest','videoopen'],'0');
            $db->query("UPDATE cms_seo_meta_keywords SET meta_keyword='newsopen' WHERE meta_keyword='crossrequest'");
        }
        $show('0',$all);
        $show(null,$admin?$all:$public);
        $show('1',$admin?$all:$public);
        $show(null,$admin?$all:$public,'0');
        $db->query("UPDATE cms_seo_meta_keywords SET meta_keyword='newpublic' WHERE meta_keyword='newsopen'");
        $show(null,$admin?$all:$public);
        $changed=$admin?$all:$public;
        $changed[0]='newpublic';
        $show(null,$changed,'0');
    }
    echo "DONE $case ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo 'FAIL '.basename($e->getFile()).':'.$e->getLine().' '.$e->getMessage()."\n";
} finally {
    restore_error_handler();
}
