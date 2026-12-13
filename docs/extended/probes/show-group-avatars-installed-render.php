<?php
foreach(json_decode(file_get_contents(__DIR__.'/expected.json'),true) as $path=>$hash)
    $ck(hash_file('sha256',get_file_base().'/'.$path)===$hash,'payload_'.$path);
require_code('zones');
$ck($db===$GLOBALS['FORUM_DB'],'single_connection');
$table=get_table_prefix().'f_member_custom_fields';
$original=$db->query_select('f_member_custom_fields',['*']);
$db->query('CREATE TEMPORARY TABLE '.$table.' AS SELECT * FROM '.$table);
try {
    $ddl=$db->query('SHOW CREATE TABLE '.$table);
    $ck(str_contains(implode(' ',array_values($ddl[0])),'CREATE TEMPORARY TABLE'),'temporary_only');
    $ck($original===$db->query_select('f_member_custom_fields',['*']),'copy_exact');
$config=get_table_prefix().'config';
$settings=$db->query_select('config',['*']);
$db->query('CREATE TEMPORARY TABLE '.$config.' AS SELECT * FROM '.$config);
try {
    $ddl=$db->query('SHOW CREATE TABLE '.$config);
    $ck(str_contains(implode(' ',array_values($ddl[0])),'CREATE TEMPORARY TABLE'),'temporary_config');
    $ck($settings===$db->query_select('config',['*']),'settings_copy_exact');
$old=$GLOBALS['UPON_QUERY_HOOKS_CACHE'];
$guard=new class {
    public $reads=0;
    public function run_pre($db,$sql,$max,$offset,$fail,$insert){
        if(preg_match('/^\s*(SELECT|SHOW|DESCRIBE|EXPLAIN)\b/i',$sql)){
            if(str_contains($sql,'SELECT m.* FROM')&&str_contains($sql,'m_avatar_url'))$this->reads++;
            return;
        }
        if(preg_match('/^\s*(INSERT(?: IGNORE)? INTO|UPDATE|DELETE FROM)\s+`?'.preg_quote(get_table_prefix(),'/').'(post_tokens|cache|cache_on|tempcodecache|theme_images)`?\b/i',$sql))return;
        if(str_starts_with($sql,'UPDATE '.get_table_prefix().'f_member_custom_fields SET ')&&
            in_array('parse_translated_text',array_column(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS,6),'function'),true))return;
        if(str_starts_with($sql,'INSERT INTO '.get_table_prefix().'config ')&&
            in_array('get_option',array_column(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS,7),'function'),true))return;
        if(in_array($sql,["SET sql_mode=''","SET sql_mode=STRICT_ALL_TABLES"],true))return;
        preg_match('/^\s*(?:UPDATE|INSERT INTO|DELETE FROM|REPLACE INTO)\s+`?([a-z0-9_]+)/i',$sql,$match);
        throw new RuntimeException('Blocked '.($match[1]??'write').' '.implode(',',array_column(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS,9),'function')));
    }
};
$GLOBALS['UPON_QUERY_HOOKS_CACHE']=($old??[])+['avatars_read'=>$guard];
set_error_handler(function($no,$msg,$file,$line){
    if(!(error_reporting()&$no))return false;
    throw new ErrorException($msg,0,$no,$file,$line);
});
try {
    $members=[];
    foreach($db->query_select('f_members',['id','m_username','m_avatar_url','m_validated_email_confirm_code','m_validated','m_primary_group','m_join_time']) as $m){
        if($m['m_avatar_url']===''||$m['m_validated_email_confirm_code']!==''||(addon_installed('unvalidated')&&!$m['m_validated']))continue;
        $members[$m['id']]=$m;
    }
    $count=count($members);
    $ck($count>=2,'populated');
    $run=function($map)use($members,$ck){
        list($html)=do_block_hunt_file('show_group_avatars',$map);
        $ck(is_string($html),'native_html');
        $ids=[];
        foreach($members as $id=>$m){
            $url=$m['m_avatar_url'];
            if(url_is_local($url))$url=get_custom_base_url().'/'.$url;
            $profile=escape_html($GLOBALS['FORUM_DRIVER']->member_profile_url($id));
            $pos=strpos($html,'<a href="'.$profile.'"><img src="'.escape_html($url).'"');
            if($pos!==false)$ids[$pos]=$id;
        }
        ksort($ids);
        $ck(count($ids)===substr_count($html,'class="box left float_separation"'),'avatar_profile_pairs');
        $ck(count($ids)===substr_count($html,'activate_tooltip(this,event,'),'tooltips');
        return array_values($ids);
    };
    $dates=$run([]);
    $ck(count($dates)===$count,'all_eligible');
    $times=array_map(fn($id)=>$members[$id]['m_join_time'],$dates);
    $sorted=$times;rsort($sorted);
    $ck($times===$sorted,'date_desc');
    $alpha=$run(['order'=>'username']);
    $expected=[];
    foreach($db->query_select('f_members',['id'],[],'ORDER BY m_username') as $row)
        if(isset($members[$row['id']]))$expected[]=$row['id'];
    $ck($alpha===$expected,'username');
    $ck($run(['order'=>'username','limit'=>'1'])===array_slice($alpha,0,1),'limit_one');
    $random=$run(['order'=>'random','limit'=>'2']);
    $ck(count(array_unique($random))===2,'random_two');
    $gid=$members[$alpha[0]]['m_primary_group'];
    $name=$db->query_select_value('f_groups','g_name',['id'=>$gid]);
    $secondary=array_column($db->query_select('f_group_members',['gm_member_id'],['gm_group_id'=>$gid,'gm_validated'=>1]),'gm_member_id');
    $subset=array_values(array_filter($alpha,fn($id)=>$members[$id]['m_primary_group']==$gid||in_array($id,$secondary)));
    $ck($run(['param'=>strval($gid),'order'=>'username'])===$subset,'group_id');
    $ck($run(['param'=>$name,'order'=>'username'])===$subset,'group_name');
    $excluded=false;
    foreach($db->query_select('f_groups',['id']) as $other){
        $key=$other['id'];
        if($key==$gid)continue;
        $extra=array_column($db->query_select('f_group_members',['gm_member_id'],['gm_group_id'=>$key,'gm_validated'=>1]),'gm_member_id');
        $wanted=array_values(array_filter($alpha,fn($id)=>$members[$id]['m_primary_group']==$key||in_array($id,$extra)));
        if(count($wanted)===$count)continue;
        $excluded=$run(['param'=>strval($key),'order'=>'username'])===$wanted;
        break;
    }
    $ck($excluded,'other_group_filter');
    $ck($db->query_select_value_if_there('f_groups','id',['id'=>2147483602])===null&&$run(['param'=>'2147483602'])===[],'absent_id');
    list($missing)=do_block_hunt_file('show_group_avatars',['param'=>'w15_missing_group_1213']);
    $ck(str_contains($missing,'nothing_here')&&!str_contains($missing,'activate_tooltip'),'missing_name');
    $ck($guard->reads===8,'eight_member_queries');
} finally {
    restore_error_handler();
    $GLOBALS['UPON_QUERY_HOOKS_CACHE']=$old;
}
} finally {
    $db->query('DROP TEMPORARY TABLE '.$config);
}
} finally {
    $db->query('DROP TEMPORARY TABLE '.$table);
}
$ck($original===$db->query_select('f_member_custom_fields',['*']),'original_exact');
$ck($settings===$db->query_select('config',['*']),'settings_original_exact');
