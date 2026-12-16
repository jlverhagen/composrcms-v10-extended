<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['nusearch','original','corrected','repeat'],true)) exit('isolation');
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
    if (!in_array($phase,['original','corrected','repeat'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['nusearch'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }
        require_code('search');
        $original=$phase==='original';
        $crc=new CRC24();
        $GLOBALS['SEARCH_CONFIG_OVERRIDE']=['fulltext_scale_by_commonality'=>'0','fulltext_allow_fuzzy_search'=>'0','fulltext_use_imprecise_ordering'=>'1'];
        $stemmer=Composr_fulltext_engine::get_stemmer('EN');
        $stem=$stemmer->stem('elephant');
        early($stem==='eleph','stem');
        if ($original) {
            early($crc->calculate('alpha')===10730490 && $crc->calculate($stem)===10730490,'original collision');
        } else {
            early($crc->calculate('123456789')===0x21cf02 && $crc->calculate('')===0xb704ce,'CRC-24 vectors');
            $seen=[];
            for ($i=0;$i<256;$i++) $seen[$crc->calculate(chr($i))]=true;
            early(count($seen)===256 && $crc->calculate('alpha')!==$crc->calculate($stem),'byte coverage');
        }
        $engine=new Composr_fulltext_engine();
        $content='nu_content';
        $index=$original?'nu_fulltext_index':'nu_v2_fulltext_index';
        $db->query('CREATE TEMPORARY TABLE cms_nu_content (id INT PRIMARY KEY,title VARCHAR(64),body VARCHAR(64),category INT)');
        $db->query('CREATE TEMPORARY TABLE cms_'.$index.' (i_id INT,i_lang VARCHAR(10),i_ngram INT,i_ac INT,i_occurrence_rate DOUBLE,i_category INT,PRIMARY KEY(i_id,i_lang,i_ngram,i_ac))');
        $write=function($row)use($db,$engine,$index){
            $engine->index_for_search($db,$index,$row,['title'=>1,'body'=>3],['id'=>'i_id'],['category'=>'i_category']);
        };
        foreach ([821=>'elephant',822=>'ox'] as $id=>$body) {
            $row=['id'=>$id,'title'=>'alpha','body'=>$body,'category'=>$id-820];
            $db->query_insert($content,$row);
            $write($row);
            $write($row);
        }
        early($db->query_select_value($index,'COUNT(*)')===4,'four index rows');
        $search=function($q,$ids,$title=false,$extra='',$start=0,$total=null)use($engine,$db,$index,$content){
            $GLOBALS['TOTAL_SEARCH_RESULTS']=0;
            $rows=$engine->get_search_rows($db,$index,$db->get_table_prefix().$content.' r',['id'=>'i_id'],' AND r.id IN (821,822)',$extra,$q,true,false,$title,10,$start,'id','ASC');
            early(array_column($rows,'id')===$ids && $GLOBALS['TOTAL_SEARCH_RESULTS']===($total??count($ids)),'query '.$q.' '.json_encode(array_column($rows,'id')));
        };
        $search('elephant',$original?[821,821,822]:[821]);
        $search('alpha',[821,822],true);
        $search('ox',[822]);
        $search('alpha',[822],true,' AND ixxx.i_category=2');
        $search('alpha',[822],true,'',1,2);
        if (!$original) {
            $search('alpha',[821,822]);
            $search('elephant',[],true);
            $search('elephant',[],false,' AND ixxx.i_category=2');
            $db->query_update($content,['body'=>'tiger'],['id'=>821]);
            $write($db->query_select($content,['*'],['id'=>821])[0]);
            $search('elephant',[]);
            $search('tiger',[821]);
            $engine->delete_from_index($db,$index,['i_id'=>821]);
            $search('tiger',[]);
            $search('alpha',[822]);
        }
        echo 'hashes '.$crc->calculate('alpha').' '.$crc->calculate($stem);
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
