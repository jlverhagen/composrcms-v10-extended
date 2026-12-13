<?php
$expected=json_decode(file_get_contents(__DIR__.'/expected.json'),true);
$ck(count($expected)===7,'seven_files');
foreach($expected as $n=>$h)$ck(hash_file('sha256',get_file_base().'/'.$n)===$h,'payload_'.$n);
require_code('zones');
require_code('chat');
$ck($db->query_select_value('chat_messages','COUNT(*)',['room_id'=>$id])==0,'empty_room');
$old=$GLOBALS['UPON_QUERY_HOOKS_CACHE'];
$guard=new class {
    public $reads=0;
    public function run_pre($db,$sql,$max,$offset,$fail,$insert){
        if(preg_match('/^\s*(SELECT|SHOW|DESCRIBE|EXPLAIN)\b/i',$sql)){
            if(strpos($sql,'chat_messages')!==false)$this->reads++;
            return;
        }
        if(preg_match('/^\s*(INSERT(?: IGNORE)? INTO|UPDATE|DELETE FROM)\s+`?'.preg_quote(get_table_prefix(),'/').'(post_tokens|cache|cache_on|tempcodecache|theme_images)`?\b/i',$sql))return;
        throw new RuntimeException('Blocked non-cache write');
    }
};
$GLOBALS['UPON_QUERY_HOOKS_CACHE']=($old??[])+['shoutr_read'=>$guard];
set_error_handler(function($no,$msg,$file,$line){
    if(!(error_reporting()&$no))return false;
    throw new ErrorException($msg,0,$no,$file,$line);
});
try {
    $map=['param'=>strval($id)];
    list($block)=do_block_hunt_file('side_shoutbox',$map);
    $ck($block instanceof Block_side_shoutbox,'native_block');
    $ck(realpath((new ReflectionClass($block))->getFileName())===realpath(get_file_base().'/sources_custom/blocks/side_shoutbox.php'),'override_path');
    $ck($block->info()['version']===3,'version3');
    $ck(trim($block->run(['param'=>'2147483602'])->evaluate())==='','missing_empty');
    foreach(['default'=>[],'explicit'=>$map,'one'=>$map+['max'=>'1'],'zero'=>$map+['max'=>'0'],'negative'=>$map+['max'=>'-1']] as $key=>$args){
        $result=$block->run($args);
        $html=$result->evaluate();
        $ck(str_contains($html,'sb_room_id='.$id.';')&&str_contains($html,'name="shoutbox_message"')&&str_contains($html,'((SHAKE))')&&str_contains($html,'sb_chat_check('),'render_'.$key);
    }
    $ck($guard->reads>0,'actual_message_query');
} finally {
    restore_error_handler();
    $GLOBALS['UPON_QUERY_HOOKS_CACHE']=$old;
}
