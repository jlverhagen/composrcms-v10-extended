<?php
$files=json_decode(file_get_contents(__DIR__.'/expected.json'),true)+json_decode(file_get_contents(__DIR__.'/staff.json'),true);
$ck(count($files)===22,'payload_count');
foreach($files as $n=>$hash)$ck(hash_file('sha256',get_file_base().'/'.$n)===$hash,'payload_'.$n);
$ck(!file_exists(get_custom_file_base().'/exports/static'),'no_live_directory');
$member=get_member();
$session=get_session_id();
$old=$_GET;
$cfg=$db->query_select('config',['*']);
$source='w15_static_1213.txt';
$payload="W15 static export fixture\n";
$path=get_custom_file_base().'/uploads/catalogues/'.$source;
$ck(!is_link($path)&&file_get_contents($path)===$payload,'owned_text');
$archive=__DIR__.'/owned-'.$phase.'-'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'-'.bin2hex(random_bytes(4)).'.tar';
set_error_handler(function($no,$msg,$file,$line){
    if(!(error_reporting()&$no))return false;
    throw new ErrorException($msg,0,$no,$file,$line);
});
try{
    require_code('files');
    require_code('tar');
    require_code('static_export');
    require_code('hooks/systems/page_groupings/static_export');
    $links=(new Hook_page_groupings_static_export())->run();
    $ck(count($links)===2,'both_links');
    foreach($links as $i=>$link){
        $ck($link[0]==='tools'&&$link[2][0]==='static_export'&&$link[2][2]==='adminzone'
            &&intval($link[2][1]['dir']??0)===$i&&$link[2][1]['utheme']==='News_Site','tool_'.$i);
    }
    $root=get_base_url().'/';
    $dirty='<base href="'.$root.'"><link rel="canonical" href="old" /><meta content="index.php"><li><a href="login.htm">Login</a></li><a href="'.$root.'hello.htm?redirect=test&amp;x=1">Hello</a>';
    $ck(static_remove_dynamic_references($dirty,'../')==='<a href="../hello.htm?x=1">Hello</a>','relative_cleanup');
    $ck(static_remove_dynamic_references($root.'a.htm')==='a.htm','root_cleanup');
    $ck(_static_export_make_ascii("café\t.txt")==='caf___.txt','ascii_name');
    $GLOBALS['STATIC_EXPORT_TAR']=tar_open($archive,'wb');
    $tar=&$GLOBALS['STATIC_EXPORT_TAR'];
    try{
        $_GET['only_page_links']='adminzone:static_export';
        _page_link_to_static(['page_link'=>null]);
        _page_link_to_static(['page_link'=>'adminzone:static_export']);
        _page_link_to_static(['page_link'=>'site:w15_skip']);
        $ck(empty($tar['directory']),'skip_null_self_filtered');
        foreach(['attachment'=>'attachments','dload'=>'download_downloads'] as $type=>$table){
            $ck($db->query_select_value_if_there($table,'id',['id'=>2147483602])===null,'absent_'.$type);
            $url=$root.$type.'.php?id=2147483602';
            $ck(_static_export_scriptrep_callback(['',$url,$type,'2147483602'])==='"'.$url.'"','missing_'.$type);
        }
        $target='catalogue_files/'.md5($source).'__sample.txt';
        $args=['',$root.'catalogue_file.php','catalogue_file',$source,'sample.txt'];
        $_GET['save__deps_files']='0';
        $ck(_static_export_scriptrep_callback($args)==='"'.$root.$target.'"'&&empty($tar['directory']),'rewrite_only');
        $_GET['save__deps_files']='1';
        $ck(_static_export_scriptrep_callback($args)==='"'.$root.$target.'"','archive_url');
    }finally{
        tar_close($tar);
    }
    $read=tar_open($archive,'rb');
    try{
        $ck(count(tar_get_directory($read))===1,'one_entry');
        $entry=tar_get_file($read,$target);
        $ck($entry['data']===$payload&&$entry['mtime']==filemtime($path),'archive_content_time');
    }finally{
        tar_close($read);
    }
    $ck($member===get_member()&&$session===get_session_id(),'session_exact');
    $ck($cfg===$db->query_select('config',['*'])&&get_option('site_closed')==='1','config_exact');
    $ck(!file_exists(get_custom_file_base().'/exports/static'),'no_directory_after');
    $count=1;
}finally{
    $_GET=$old;
    unset($GLOBALS['STATIC_EXPORT_TAR']);
    restore_error_handler();
}
