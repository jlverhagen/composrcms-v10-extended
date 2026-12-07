<?php
/** Owned catalogue only; native installed DB/filter/field/translation services. */
return (function () use ($w15_phase) {
    $dir=dirname(get_custom_file_base()).'/w15-capi-live-20261207';$path=$dir.'/state.json';
    $state=is_file($path)?json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR):array();
    $save=function()use(&$state,$path){file_put_contents($path,json_encode($state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));chmod($path,0600);};
    $checks=array();$check=function($ok,$n)use(&$checks){$checks[$n]=(bool)$ok;if(!$ok)throw new RuntimeException('Content OOP API: '.$n);};
    $db=$GLOBALS['SITE_DB'];$name='w15_capi_1207';
    $check(addon_installed('content_oop_api')&&addon_installed('catalogues'),'native_addons');
    $check(get_option('site_closed')==='1','site_closed');$check(get_value('last_insult_time')==='2147483647','bantr_paused');
    $check(hash_file('sha256',get_custom_file_base().'/text_custom/comcode_whitelist.txt')==='cbe9d24935e82aa39c129c1e13b933ee90f5dfeb79a1dd614796325c5cd834d5','whitelist_preserved');
    require_code('content3');require_code('catalogues2');require_code('filtercode');require_code('fields');
    $snapshot=function()use($db,$name){
        $out=array();$owned=array();foreach($db->query_select('catalogue_entries',array('id'),array('c_name'=>$name))as$r)$owned[]=$r['id'];
        foreach(array('catalogues'=>'c_name','catalogue_categories'=>'c_name','catalogue_fields'=>'c_name','catalogue_entries'=>'c_name','catalogue_efv_short'=>'ce_id','catalogue_efv_short_trans'=>'ce_id','catalogue_efv_integer'=>'ce_id','catalogue_efv_float'=>'ce_id')as$t=>$key){
            $rows=array();foreach($db->query_select($t,array('*'))as$r)if($key==='c_name'?$r[$key]!==$name:!in_array($r[$key],$owned,true))$rows[]=serialize($r);sort($rows);$out[$t]=hash('sha256',serialize($rows));
        }return $out;
    };
    if($w15_phase==='prepare'){
        if(!isset($state['prior'])){$state['prior']=$snapshot();$save();}
        if(!isset($state['catalogue'])){$check($db->query_select_value_if_there('catalogues','c_name',array('c_name'=>$name))===null,'unique_fixture');actual_add_catalogue($name,'W15 private Content OOP API','Owned PHP compatibility fixture',0,0,'Retained W15 owned fixture',0);$state['catalogue']=$name;$save();}
        foreach(array('Code'=>'short_text','Count'=>'integer','Price'=>'float','Description'=>'short_trans')as$label=>$type)if(!isset($state['fields'][$label])){$state['fields'][$label]=actual_add_catalogue_field($name,$label,'',$type,null,0,1,0,'',0);$save();}
        if(!isset($state['category'])){$state['category']=actual_add_catalogue_category($name,'W15 private API rows','','Retained audit fixture',null);$save();}
        $check(!has_category_access($GLOBALS['FORUM_DRIVER']->get_guest_id(),'catalogues_catalogue',$name),'guest_catalogue_denied');
        $check(!has_category_access($GLOBALS['FORUM_DRIVER']->get_guest_id(),'catalogues_category',strval($state['category'])),'guest_category_denied');
        foreach(array('A','B')as$k)if(!isset($state['entries'][$k])){$f=$state['fields'];$state['entries'][$k]=actual_add_catalogue_entry($state['category'],0,'Owned W15 API fixture',0,0,0,array($f['Code']=>'W15 '.$k.' café',$f['Count']=>$k==='A'?'7':'9',$f['Price']=>'1.5',$f['Description']=>'W15 '.$k.' translated café'),time(),7);$save();}
        $state['prepared']=true;$save();$check($state['prior']===$snapshot(),'preexisting_catalogue_data_preserved');
        return array('phase'=>$w15_phase,'php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'fixtures'=>$state);
    }
    $check(!empty($state['prepared']),'owned_fixtures_prepared');$check($state['prior']===$snapshot(),'preexisting_data_before');
    $reporting=error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$f,$l);return false;});
    try{
        init__content3();$ids=array_values($state['entries']);sort($ids);$f=$state['fields'];
        $options=catalogue_find_options('Code',$name);$check(count($options)===2,'native_option_join');$check($options[$state['entries']['A']]==='W15 A café','native_option_unicode');
        $check(catalogue_find_options('Code',$name)===$options,'warm_option_cache');
        foreach(array(array('*'),array('Code'),array('id'),array('Code','Count','Price','Description'))as$i=>$select){
            $rows=catalogue_query_select($name,$select);$check(count($rows)===2,'projection_rows_'.$i);
            $expected=$select===array('*')?array('Code','Count','Price','Description','id'):$select;
            foreach($rows as$row){$keys=array_keys($row);sort($keys);$e=$expected;sort($e);$check($keys===$e,'projection_keys_'.$i.'_'.($row['id']??count($checks)));}
            $check(catalogue_query_select($name,$select)===$rows,'warm_query_cache_'.$i);
        }
        $check((int)catalogue_query_select_count($name)===2,'native_count');
        $rows=catalogue_query_select($name,array('id','Code'),array('id'=>$state['entries']['A']));$check(count($rows)===1&&$rows[0]['id']===$state['entries']['A'],'native_where_id');
        $filter='field_'.strval($f['Code']).'=W15 A café';$rows=catalogue_query_select($name,array('id'),null,$filter);
        $check(count($rows)===1&&$rows[0]['id']===$state['entries']['A'],'native_custom_field_filter');$check((int)catalogue_query_select_count($name,null,$filter)===1,'native_filtered_count');
        $check(count(catalogue_query_select($name,array('id'),null,'',1,1))===1,'native_pagination');
        $check(catalogue_query_select($name,array('*'),array('id'=>-120700))===array(),'native_empty_result');
        $check((int)catalogue_query_select_count($name,array('id'=>-120700))===0,'native_empty_count');
        $make=function($id)use($name){return new class($id,$name) extends CMS_API_catalogue_object {public $catalogue;public function __construct($id,$name,$missing=false){$this->catalogue=$name;parent::__construct($id,$missing);}public function lookup($value,$field){return $this->_keyfield_entity_id_convert($value,$field);}};};
        $o=$make($state['entries']['A']);$check($o->entity_id===$state['entries']['A']&&$o->get('Code')==='W15 A café','native_catalogue_object');
        $check(count($o->field_refs)===4,'native_field_references');$check($make($o->entity_id)->properties===$o->properties,'warm_object_cache');
        $check($o->lookup('W15 A café','Code')===$o->entity_id,'native_key_lookup');$check($o->lookup('missing owned key','Code')===null,'native_key_missing');
        foreach(array(array('Code','W15 changed café','short'),array('Count','12','integer'),array('Count','','integer'),array('Count',null,'integer'),array('Price','2.5','float'),array('Price','','float'),array('Price',null,'float'))as$i=>$case){
            list($label,$value,$table)=$case;$o->set($label,$value);$actual=$db->query_select_value_if_there('catalogue_efv_'.$table,'cv_value',array('ce_id'=>$o->entity_id,'cf_id'=>$f[$label]));
            $expected=$value;if($table==='integer')$expected=$value===null||$value===''?null:(int)$value;if($table==='float')$expected=$value===null||$value===''?null:(float)$value;
            $check($actual===$expected,'native_setter_sql_'.$i);$check($o->get($label)===$value,'native_setter_local_'.$i);
        }
        $text='W15 '.PHP_VERSION.' translated café';$o->set('Description',$text);$tid=$db->query_select_value('catalogue_efv_short_trans','cv_value',array('ce_id'=>$o->entity_id,'cf_id'=>$f['Description']));
        $check(get_translated_text($tid)===$text,'native_translation_remap');$check($o->get('Description')===$text,'native_translation_local');
        // Persisted values are checked directly; same-request cache invalidation is outside this probe.
        $o->set('Code','W15 A café');$o->set('Count','7');$o->set('Price','1.5');$o->set('Description','W15 A translated café');init__content3();
        $check($db->query_select_value('catalogue_efv_short','cv_value',array('ce_id'=>$o->entity_id,'cf_id'=>$f['Code']))==='W15 A café','owned_code_reset');
        $missing=new class(-120700,$name) extends CMS_API_catalogue_object{public $catalogue;public function __construct($id,$name){$this->catalogue=$name;parent::__construct($id,true);}};
        $check($missing->properties===null&&$missing->entity_id===null,'native_missing_ok');
        $table='w15_capi_tmp_'.strval(getmypid());$db->query('CREATE TEMPORARY TABLE '.get_table_prefix().$table.' (id INTEGER NOT NULL, label VARCHAR(100) NOT NULL)');
        try{$db->query_insert($table,array('id'=>1,'label'=>'Owned café'));$make_db=function($id)use($table){return new class($id,$table) extends CMS_API_database_object{public function __construct($id,$table){$this->table=$table;parent::__construct($id);}};};$d=$make_db(1);$check($d->get('label')==='Owned café','native_database_object');$check($make_db(1)->properties===$d->properties,'warm_database_cache');$d->set('label','Changed café');$check($db->query_select_value($table,'label',array('id'=>1))==='Changed café','native_database_setter_sql');$check($d->get('label')==='Changed café','native_database_setter_local');}finally{$db->query('DROP TEMPORARY TABLE '.get_table_prefix().$table);}
        $check($state['prior']===$snapshot(),'preexisting_data_after');
        foreach($state['entries']as$k=>$id){$r=$db->query_select('catalogue_entries',array('*'),array('id'=>$id))[0];$check($r['ce_submitter']===7&&$r['ce_validated']===0&&$r['c_name']===$name,'owned_unvalidated_'.$k);}
        $check(!has_category_access($GLOBALS['FORUM_DRIVER']->get_guest_id(),'catalogues_catalogue',$name),'guest_still_denied');
        return array('phase'=>$w15_phase,'php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'fixture_ids'=>$state['entries'],'scope'=>'Installed native catalogue SQL/filter/projection/options/cache reads, numeric/null and translated setters, DB object temporary table. Request caches explicitly reset; no invalidation/security/consumer UI certification.');
    }finally{restore_error_handler();error_reporting($reporting);}
})();
