<?php
// Private FPM fixture only. Use the retained isolated w15trickstr snapshot.
if (!isset($dir) || __DIR__ !== $dir || PHP_SAPI !== 'fpm-fcgi' ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    get_option('site_closed') !== '1' || !addon_installed('ai_agent_builder') || !addon_installed('trickstr') || !addon_installed('chat')) exit('fixture');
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
    w15_check(basename($dir) === 'w10-8'.PHP_MINOR_VERSION, 'disposable runtime');
    $GLOBALS['MEMBER_CACHED'] = 2;
    w15_check($GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()), 'private actor');
    foreach (['failure','files','files2','abstract_file_manager','addons','addons2','form_templates',
        'extended_addon_confirmation','extended_addon_install_controller'] as $code) require_code($code);
    require_lang('addons');
    set_throw_errors();
    $base = $dir.'/w10';
    require $base.'/feed.php';
    $item = w10_feed($base, $dir.'/site/sources_custom');
    $tar = $base.'/'.PHP_MINOR_VERSION.'.tar';
    extended_assert_private_addon_archive($tar);
    $sha = $item['sha256'];
    $names = array_keys(find_installed_addons(false,false));
    sort($names);
    $rows = $db->query_select('addons',['addon_name'],null,'ORDER BY addon_name');
    $inventory = [$names,array_column($rows,'addon_name')];
    sort($inventory[1]);
    file_put_contents($base.'/'.$case.'.json', json_encode($inventory,JSON_THROW_ON_ERROR));
    $hashes = json_decode(file_get_contents($base.'/hashes.json'),true,512,JSON_THROW_ON_ERROR);
    $present = in_array($case,['inspect','remove'],true);
    w15_check(count($hashes)===264 && addon_installed('geshi',true)===$present, 'registry');
    foreach ($hashes as $path=>$digest) {
        $local = $dir.'/site/'.$path;
        if ($present ? !is_file($local) || hash_file('sha256',$local)!==$digest : file_exists($local)) throw new RuntimeException($path);
    }
    echo "PASS payload ".count($names)." addons\n";
    if ($case !== 'before') {
        $expected = json_decode(file_get_contents($base.'/before.json'),true);
        if ($present) {
            foreach ([0,1] as $i) {
                $expected[$i][] = 'geshi';
                sort($expected[$i]);
            }
        }
        w15_check($inventory===$expected, 'inventory');
    }
    if ($case === 'block') {
        w15_check(in_array('trickstr',find_addon_dependencies_on('chat'),true), 'real dependency');
        try {
            inform_about_addon_uninstall('chat');
            throw new RuntimeException('no stop');
        } catch (CMSException $e) {
            w15_check(str_contains($e->getMessage(),'trickstr') && str_contains($e->getMessage(),'chat') &&
                str_contains($e->getMessage(),'depend on'), 'removal stopped');
        }
    } elseif ($case === 'install') {
        $preview = static fn() => extended_create_addon_confirmation($base,2,$tar,$item['source_id'],'geshi',$sha);
        $cancel = $preview();
        w15_check(extended_finish_addon_confirmation($base,2,$cancel['token'],null)===null, 'cancel');
        $review = $preview();
        [, $files, $meta] = inform_about_addon_install('geshi.tar',null,null,true,$tar);
        w15_check($meta['name']==='geshi' && !$files->is_empty(), 'CMS review');
        $token = $review['token'];
        $paths = $review['selectable_paths'];
        foreach ([
            'checksum mismatch'=>fn()=>extended_verify_local_addon_package($tar,str_repeat('0',64),'geshi'),
            'identity mismatch'=>fn()=>extended_verify_local_addon_package($tar,$sha,'other'),
            'unavailable'=>fn()=>extended_finish_addon_confirmation($base,2,$cancel['token'],$paths),
            'Confirmation is unavailable'=>fn()=>extended_finish_addon_confirmation($base,3,$token,$paths),
            'Unreviewed'=>fn()=>extended_finish_addon_confirmation($base,2,$token,['extra.txt']),
            'duplicate'=>fn()=>extended_finish_addon_confirmation($base,2,$token,[$paths[0],$paths[0]])
        ] as $message=>$reject) {
            try { $reject(); throw new LogicException('accepted'); }
            catch (RuntimeException $e) { w15_check(str_contains($e->getMessage(),$message),$message); }
        }
        $ok = extended_finish_addon_confirmation($base,2,$token,$paths);
        w15_check($ok['sha256']===$sha && $ok['selected_paths']===$paths && count($paths)===264, 'confirmation');
        foreach ($paths as $path) extended_check_local_addon_destination(get_custom_file_base(),$path);
        $_POST = ['uses_ftp'=>'0'];
        install_addon('geshi.tar',$paths,true,true,$ok['archive_path']);
    } elseif ($case === 'remove') {
        w15_check(!find_addon_dependencies_on('geshi'), 'no dependants');
        inform_about_addon_uninstall('geshi');
        uninstall_addon('geshi');
    }
    echo "DONE $case ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo 'FAIL '.basename($e->getFile()).':'.$e->getLine().' '.$e->getMessage()."\n";
} finally {
    restore_error_handler();
}
