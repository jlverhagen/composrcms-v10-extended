<?php
/** Actual source with named service fixtures; no CMS bootstrap or SQL execution. */
if(PHP_SAPI!=='cli'){exit(2);} $root=$argv[1];$checks=0;$cases=0;$failures=array();
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
function ck($b,$s){++$GLOBALS['checks'];if(!$b){throw new RuntimeException($s);}}
function tc($s,$f){++$GLOBALS['cases'];try{$f();}catch(Throwable $e){$GLOBALS['failures'][]=array('case'=>$s,'error'=>get_class($e).': '.$e->getMessage());}}
function actual_fn($name){$s=file_get_contents($GLOBALS['root'].'/sources/global3.php');$start=strpos($s,'function '.$name.'(');ck($start!==false,'actual language source');$out='';$depth=0;$started=false;foreach(array_slice(token_get_all('<?php '.substr($s,$start)),1)as $t){$out.=is_array($t)?$t[1]:$t;if($t==='{'||(is_array($t)&&in_array($t[0],array(T_CURLY_OPEN,T_DOLLAR_OPEN_CURLY_BRACES)))){++$depth;$started=true;}if($t==='}'&&--$depth===0&&$started){break;}}eval($out);}
function get_charset(){return 'utf-8';}function _local_ctype_hack($x){}function disable_iconv(){return false;}
function get_value($k,$default=null,$cache=false){return $GLOBALS['values'][$k]??$default;}
function get_value_newer_than($key,$cutoff,$elective=false){return $GLOBALS['values'][$key]??null;}
function delete_value($key,$elective=false){unset($GLOBALS['values'][$key]);}
function set_value($k,$v,$cache=false){
    if (($GLOBALS['failed_write'] ?? null) !== $k) {
        $GLOBALS['values'][$k]=$GLOBALS['saved'][$k]=$v;
    }
}
function get_option($k){return $k==='minimum_autocomplete_length'?'3':'10';}
function cms_version_number(){return 10.0;}function user_lang(){return $GLOBALS['fixture_lang']??'EN';}function fallback_lang(){return 'EN';}function get_site_default_lang(){return 'EN';}
function get_file_base(){return $GLOBALS['root'];}function in_safe_mode(){return false;}function cron_installed(){return $GLOBALS['cron'];}
function require_code($s){$GLOBALS['requires'][]=$s;}function object_factory($s){return new $s();}
function get_param_integer($k,$default=null){return $GLOBALS['params'][$k]??$default;}function get_param_string($k,$default=null){return $GLOBALS['params'][$k]??$default;}
function read_text_file($s,$lang){ck($s==='too_common_words','stop words adapter');return "the\nand\n";}
function multi_lang_content(){return $GLOBALS['fixture_multi']??false;}function get_translated_text($s,$db,$lang){return 'translated words';}
function get_table_prefix(){return 'cms_';}function db_escape_string($s){return str_replace("'","''",$s);}function db_string_equal_to($k,$v){return $k."='".db_escape_string($v)."'";}
function get_db_type(){return 'mysqli';}function float_to_raw_string($n,$p){return (string)$n;}function db_function($f,$args){return $f.'('.implode(',',$args).')';}
function fatal_exit($s){throw new RuntimeException($s);}function get_member(){return 2;}function _get_where_clause_groups($m){return 'group_id=3';}
function list_to_map($k,$rows){$r=array();foreach($rows as $row){$r[$row[$k]]=$row;}return $r;}
function collapse_2d_complexity($k,$v,$rows){return array_column($rows,$v,$k);}function addon_installed($s){return $s==='catalogues'&&!empty($GLOBALS['catalogue_enabled']);}
function get_catalogue_entry_field_values($name,$id,$a,$b,$c,$view,$lang){return $GLOBALS['catalogue_maps'][$id][$lang];}
function disable_php_memory_limit(){$GLOBALS['memory_disabled']=true;}function find_all_hooks($kind,$type){return $GLOBALS['hooks'];}
class NuForum {public function is_super_admin($m){return false;}}
class NuDB {
 public $events=array();public $table=true;public $existing=true;
 public function get_table_prefix(){return 'cms_';} public function table_exists($t){return $this->table;}
 public function query_delete(...$args){$this->events[]=array('delete',$args);}public function query_insert(...$args){$this->events[]=array('insert',$args);}
 public function create_table(...$args){$this->events[]=array('create',$args);}public function change_primary_key(...$args){$this->events[]=array('pk',$args);}public function alter_table_field(...$args){$this->events[]=array('alter',$args);}
 public function query_select_value_if_there(...$a){return $this->existing?1:null;}
 public function query($sql,...$args){$this->events[]=array('query',array($sql,$args));return strpos($sql,'group_category_access')!==false?array():array(array('id'=>10));}
 public function query_value_if_there($sql){$this->events[]=array('count',$sql);return 1;}
}
class Hook_search_fixture_index {public function info($permissions){return array();}public function index_for_search($since,&$n,&$stats){$GLOBALS['indexed'][]=$since;$n+=10;$stats=array('EN'=>array('word'=>2,'123'=>3));}}
foreach(array('cms_mb_strlen','cms_mb_substr','cms_mb_strtolower')as $f){actual_fn($f);}
$s=file_get_contents($root.'/sources/search.php');eval('?>'.str_replace('function init__search(', 'function non_overridden__init__search(', $s));
require $root.'/sources_custom/search.php';require $root.'/sources_custom/lang_tokeniser_EN.php';require $root.'/sources_custom/hooks/systems/addon_registry/nusearch.php';require $root.'/sources_custom/hooks/systems/cron/composr_fulltext_indexer.php';
foreach(array('cns_posts','cns_own_pt','catalogue_entries','comcode_pages')as $h){require $root.'/sources_custom/hooks/modules/search/'.$h.'.php';}
class NuEngine extends Composr_fulltext_engine{public function tokens($s,&$n,&$stats){return $this->tokenise_text($s,'EN',null,$n,$stats);}public function checksum($s){return $this->crc($s);}}
function reset_nu(){$GLOBALS['catalogue_enabled']=false;$GLOBALS['catalogue_maps']=array();$GLOBALS['values']=array('fulltext_do_stemming'=>'0','fulltext_max_ngram_size'=>'1');$GLOBALS['params']=array();$GLOBALS['cron']=true;$GLOBALS['SITE_DB']=new NuDB();$GLOBALS['FORUM_DB']=new NuDB();$GLOBALS['FORUM_DRIVER']=new NuForum();$GLOBALS['TOTAL_SEARCH_RESULTS']=0;$GLOBALS['requires']=array();$GLOBALS['saved']=array();$GLOBALS['indexed']=array();$GLOBALS['hooks']=array();$GLOBALS['SEARCH_CONFIG_OVERRIDE']=array('fulltext_scale_by_commonality'=>'0');$_GET=array();}
reset_nu();
tc('registry',function()use($root){$r=new Hook_addon_registry_nusearch();$files=$r->get_file_list();ck(count($files)===9&&count(array_unique($files))===9,'nine payloads');foreach($files as $p){ck(is_file($root.'/'.$p),'payload exists');}ck($r->get_dependencies()['requires']===array('search')&&$r->get_version()===10.0,'registry dependencies/version');foreach(array('get_category','get_author','get_licence','get_description','get_default_icon')as $m){ck($r->$m()!=='','metadata');}});
tc('Core initializer',function(){init__search();non_overridden__init__search();ck(defined('MINIMUM_AUTOCOMPLETE_LENGTH')&&MINIMUM_AUTOCOMPLETE_LENGTH===3,'Core autocomplete constants preserved');ck(APPEARANCE_CONTEXT_body===3,'custom constants');});
$t=new LangTokeniser_EN();
foreach(array('','hello','+hello -world','"hello world"',"don't stop",'Café déjà','123 456',str_repeat('alpha ',40))as $q){foreach(array(false,true)as $boolean){tc('query tokens '.json_encode(array($q,$boolean)),function()use($t,$q,$boolean){$r=$t->query_to_search_tokens($q,$boolean,5);ck(count($r)===3,'token tuple');ck(count($r[0])+count($r[1])+count($r[2])<=5,'token cap');foreach($r as $set){foreach($set as $word=>$single){ck(is_bool($single)&&is_scalar($word),'ngram types');}}});}}
tc('Unicode combining marks in queries and indexed text', function () use ($t) {
    foreach (array('பால்', 'புல்', 'தமிழ்', 'pingüino', "cafe\u{0301}") as $word) {
        $n = 0;
        $terms = $t->text_to_ngrams($word, 1, $n);
        ck(($n === 1) && ($terms === array($word => true)), 'one complete indexed word ' . $word);
        ck($t->query_to_search_tokens($word)[0] === $terms, 'matching query token ' . $word);
    }
});

tc('Boolean contract',function()use($t){$r=$t->query_to_search_tokens('+alpha -beta "hello world"');ck($r[1]===array('alpha'=>true)&&$r[2]===array('beta'=>true)&&$r[0]===array('hello world'=>false),'operators and phrase');});
foreach(array('','alpha beta','hello. world!',"don't stop",'123 alpha','Café déjà')as $s){foreach(array(1,2,3)as $max){tc('index tokens '.json_encode(array($s,$max)),function()use($t,$s,$max){$n=0;$r=$t->text_to_ngrams($s,$max,$n);ck(is_int($n)&&$n>=0,'word count');foreach($r as $word=>$single){ck(is_bool($single),'ngram flags');}if($s==='alpha beta'&&$max>1){ck(isset($r['alpha beta'])&&!$r['alpha beta'],'phrase ngram');}});}}
foreach(array('', '123456789','alpha','Café')as $s){tc('CRC '.json_encode($s),function()use($s){$c=(new NuEngine())->checksum($s);ck(is_int($c)&&$c>=0&&$c<=0xffffff,'24bit CRC');ck($c===(new NuEngine())->checksum($s),'CRC deterministic');});}
foreach(array('blank','phrase','no_cron','trigger','heavy','url_on','url_off','config','default')as $mode){tc('selector '.$mode,function()use($mode){reset_nu();$query='alpha';$heavy=false;$want=false;if($mode==='blank'){$query='';}elseif($mode==='phrase'){$query='"alpha beta"';}elseif($mode==='no_cron'){$GLOBALS['cron']=false;}elseif($mode==='trigger'){$GLOBALS['values']['fulltext_trigger_words']='ALPHA';$want=true;}elseif($mode==='heavy'){$heavy=true;$want=true;}elseif($mode==='url_on'){$GLOBALS['params']['keep_composr_fulltext_engine']=1;$want=true;}elseif($mode==='url_off'){$GLOBALS['params']['keep_composr_fulltext_engine']=0;}elseif($mode==='config'){$GLOBALS['values']['composr_fulltext_engine__cns_posts']='1';$want=true;}ck(can_use_composr_fulltext_engine('cns_posts',$query,$heavy)===$want,'selector contract');});}
tc('overlapping title and metadata',function(){
    reset_nu();
    $db=new NuDB();
    $engine=new NuEngine();
    $engine->index_for_search($db,'fixture_fulltext_index',array('id'=>10,'title'=>'alpha','meta'=>'alpha beta','body'=>'alpha beta gamma'),array('title'=>1,'meta'=>2,'body'=>3),array('id'=>'i_id'),array());
    $fields=end($db->events)[1][1];
    ck($fields['i_ac']===array(4,2,3),'combined, metadata and body contexts');
    ck(count(array_unique($fields['i_ngram']))===3,'unique checksums');
});
foreach(array(null,0,10)as $initial){foreach(array(false,true)as $clean){tc('index optional counter '.json_encode(array($initial,$clean)),function()use($initial,$clean){reset_nu();$db=new NuDB();$n=$initial;$stats=array();$e=new NuEngine();$e->index_for_search($db,'fixture_fulltext_index',array('id'=>10,'title'=>'alpha beta','body'=>'gamma delta','forum'=>7),array('title'=>1,'body'=>3),array('id'=>'i_id'),array('forum'=>'i_forum'),$n,$stats,'EN',$clean);$inserts=array_values(array_filter($db->events,function($e){return $e[0]==='insert';}));ck(count($inserts)===1,'one resource insert');ck($inserts[0][1][1]['i_ac']===array(1,1,3,3),'title and body contexts');ck($n===($initial===null?null:$initial+4),'optional/cumulative counter');foreach($inserts as $event){$fields=$event[1][1];ck(count($fields['i_ngram'])>0&&$fields['i_id']===array_fill(0,count($fields['i_ngram']),10)&&$fields['i_forum']===array_fill(0,count($fields['i_ngram']),7),'key/filter columns align with collision-coalesced ngrams');foreach($fields['i_occurrence_rate']as $rate){ck($rate===0.5,'each word occurs once per two-word context regardless of prior totals');}}ck(($db->events[0][0]==='delete')===!$clean,'clean scan deletion policy');$e->delete_from_index($db,'fixture_fulltext_index',array('i_id'=>10));ck(end($db->events)[0]==='delete','captured delete helper');});}}
tc('translation-only edits', function () {
    $db = new NuDB();
    $db->existing = true;
    $engine = new NuEngine();
    nusearch_queue_translations(array(77, 0));
    $token = $GLOBALS['saved']['nusearchtrans77'];
    nusearch_queue_translations(array(77));
    ck($token !== $GLOBALS['saved']['nusearchtrans77'], 'repeat saves replace the token');
    ck(!isset($GLOBALS['saved']['nusearchtrans0']), 'skip invalid IDs');
    $GLOBALS['NUSEARCH_TRANSLATION_IDS'] = array(77, 262);
    try {
        foreach (array('f_p_v2_fulltext_index', 'f_pt_v2_fulltext_index') as $table) {
            $sql = $engine->generate_since_where_clause($db, $table, array('p_time' => false), 100);
            ck(str_contains($sql, 'p_time>=100 OR p.p_post IN (77,262)'), 'include edited post bodies');
        }
        $sql = $engine->generate_since_where_clause($db, 'ce_v2_fulltext_index', array('ce_add_date' => false), 100);
        foreach (array('short_trans', 'long_trans') as $type) {
            ck(str_contains($sql, 'cms_catalogue_efv_' . $type . ' WHERE cv_value IN (77,262)'), 'match translated field owners');
        }
        ck($engine->generate_since_where_clause($db, 'ce_v2_fulltext_index', array(), null) === '', 'full replay stays unrestricted');
        ck($engine->generate_since_where_clause($db, 'cpages_v2_fulltext_index', array(), 100) === '', 'no page predicates');
    } finally {
        unset($GLOBALS['NUSEARCH_TRANSLATION_IDS'], $GLOBALS['values']['nusearchtrans77'], $GLOBALS['saved']['nusearchtrans77']);
    }
});

foreach(array(null,100)as $since){foreach(array(false,true)as $existing){tc('since '.json_encode(array($since,$existing)),function()use($since,$existing){$db=new NuDB();$db->existing=$existing;$stats=array();$s=(new NuEngine())->generate_since_where_clause($db,'fixture_fulltext_index',array('created'=>false,'edited'=>true),$since,$stats);ck(($s!=='')===($since!==null&&$existing),'recency condition');ck(($stats===null)===($since!==null&&$existing),'partial statistics disabled');});}}
foreach(array('alpha','+alpha -beta','the','')as $query){foreach(array(false,true)as $meta){tc('search query '.json_encode(array($query,$meta)),function()use($query,$meta){reset_nu();$db=new NuDB();$r=(new NuEngine())->get_search_rows($db,'fixture_fulltext_index','cms_content r',array('id'=>'i_id'),'','',$query,true,$meta,false,10,0,'relevance','DESC');if($query===''||$query==='the'){ck($r===array()&&$db->events===array(),'no useful token no query');}else{ck($r===array(array('id'=>10))&&count($db->events)===2,'captured query/count');ck(strpos($GLOBALS['LAST_SEARCH_QUERY'],'cms_fixture_fulltext_index')!==false,'index table');ck((strpos($GLOBALS['LAST_SEARCH_QUERY'],'i_ac=2')!==false)===$meta,'metadata appearance filter');}});}}
function has_zone_access($member, $zone) { return $zone === 'site'; }
function has_page_access($member, $page, $zone) { return $page !== 'hidden'; }

tc('visible page count and offset across batches', function () {
    reset_nu();
    $db = new class extends NuDB {
        public function query($sql, ...$args)
        {
            $rows = array_fill(0, 999, array('the_zone' => 'site', 'the_page' => 'hidden'));
            $rows[] = array('the_zone' => 'staff', 'the_page' => 'closed');
            foreach (array('first', 'second', 'third') as $page) {
                $rows[] = array('the_zone' => 'site', 'the_page' => $page);
            }
            return array_slice($rows, $args[1], $args[0]);
        }
    };
    $GLOBALS['TOTAL_SEARCH_RESULTS'] = 7;
    $rows = (new NuEngine())->get_search_rows($db, 'cpages_v2_fulltext_index', 'cms_comcode_pages r', array('the_page' => 'i_page_name', 'the_zone' => 'i_zone_name'), '', '', 'alpha', true, false, false, 1, 1, 'relevance', 'DESC');
    ck(array_column($rows, 'the_page') === array('second'), 'offset counts visible rows only');
    ck($GLOBALS['TOTAL_SEARCH_RESULTS'] === 10, 'add three visible pages to existing count');
});

tc('forum index language follows content mode', function () {
    reset_nu();
    $GLOBALS['fixture_lang'] = 'ES';
    try {
        foreach (array(false, true) as $multi) {
            $GLOBALS['fixture_multi'] = $multi;
            foreach (array('f_p_v2_fulltext_index', 'f_pt_v2_fulltext_index', 'ce_v2_fulltext_index') as $table) {
                $lang = ($multi || ($table === 'ce_v2_fulltext_index')) ? 'ES' : 'EN';
                (new NuEngine())->get_search_rows(new NuDB(), $table, 'cms_content r', array('id' => 'i_id'), '', '', 'alpha', true, false, false, 10, 0, 'relevance', 'DESC');
                ck(str_contains($GLOBALS['LAST_SEARCH_QUERY'], "i0.i_lang='" . $lang . "'"), $table . ' ' . $lang);
            }
        }
    } finally {
        unset($GLOBALS['fixture_lang'], $GLOBALS['fixture_multi']);
    }
});

tc('query constraints and frequency ordering', function () {
    reset_nu();
    $GLOBALS['SEARCH_CONFIG_OVERRIDE']['fulltext_scale_by_commonality'] = '1';
    $db = new class extends NuDB {
        public function query($sql, ...$args)
        {
            if (str_contains($sql, 'ft_index_commonality')) {
                return array(array('c_ngram' => 'commonword', 'c_commonality' => 0.2), array('c_ngram' => 'rareword', 'c_commonality' => 0.01));
            }
            return parent::query($sql, ...$args);
        }
    };
    $engine = new NuEngine();
    $run = function ($query) use ($engine, $db) {
        return $engine->get_search_rows($db, 'fixture_fulltext_index', 'cms_content r', array('id' => 'i_id'), '', '', $query, true, false, false, 10, 0, 'relevance', 'DESC');
    };
    ck($run('-alpha') === array() && empty($db->events), 'no negative-only scan');
    ck($run('the -alpha') === array(), 'stop word cannot anchor exclusions');
    $run('commonword rareword 12345 -winter -summer');
    $sql = $GLOBALS['LAST_SEARCH_QUERY'];
    ck(strpos($sql, '/*rareword*/') < strpos($sql, '/*commonword*/'), 'rare first');
    ck(str_contains($sql, '/*12345*/'), 'missing frequencies retain numeric terms');
    ck(substr_count($sql, 'NOT EXISTS') === 2, 'independent exclusions');
    ck(!str_contains(explode(' FROM ', $sql)[0], 'i1.'), 'subquery alias not in outer score');
});

tc('no category access',function(){reset_nu();$db=new NuDB();$r=(new NuEngine())->get_search_rows($db,'fixture_fulltext_index','cms_content r',array('id'=>'i_id'),'','','alpha',true,false,false,10,0,'relevance','DESC','forums','i_forum');ck($r===array()&&count($db->events)===1,'deny after captured category access lookup');});
foreach(array('cns_posts','cns_own_pt','catalogue_entries','comcode_pages')as $h){tc('Core parent '.$h,function()use($h){$name='Hook_search_'.$h;$o=new $name();ck($o instanceof FieldsSearchHook,'actual Core parent declaration');ck(method_exists($o,'index_for_search')&&method_exists($o,'run'),'index/search methods');if($h!=='comcode_pages'){ck($o->info()===null,'absent addon gate');}});}
foreach(array(false,true)as $fresh){tc('cron captured '.(int)$fresh,function()use($fresh){reset_nu();$GLOBALS['SITE_DB']->table=!$fresh;if(!$fresh){$GLOBALS['values']['last_composr_fulltext_indexer_v2_time']='100';}$GLOBALS['hooks']=array('fixture_index'=>'sources_custom');(new Hook_cron_composr_fulltext_indexer())->run();ck(empty($GLOBALS['memory_disabled']),'respect PHP memory limit');ck($GLOBALS['indexed']===array($fresh?null:100),'cron index cursor');ck(isset($GLOBALS['saved']['last_composr_fulltext_indexer_v2_time']),'cursor saved');$inserts=array_values(array_filter($GLOBALS['SITE_DB']->events,function($e){return $e[0]==='insert';}));ck(count($inserts)===1&&$inserts[0][1][1]['c_ngram']==='word'&&$inserts[0][1][1]['c_commonality']===0.2,'commonality excludes numeric token');$events=array_column($GLOBALS['SITE_DB']->events,0);
    ck(!array_intersect(array('pk','alter'),$events),'leave Core metadata intact');
    ck(in_array('create',$events,true)===$fresh,'only provision missing commonality');
    if ($fresh) {
        ck($GLOBALS['SITE_DB']->events[0][1][0]==='ft_index_commonality','provision addon table');
    }
});}
foreach(array('new_entry','non_string','new_language','reused_content')as $mode){tc('catalogue helper reset '.$mode,function()use($mode){reset_nu();$GLOBALS['catalogue_enabled']=true;$fields=array('meta_keywords'=>2,'field_schema'=>3);$first=array('id'=>1,'meta_keywords'=>'metadata','field_schema'=>'permanent');$map=function($values){return array_map(function($value){return array('effective_value_pure'=>$value);},$values);};$GLOBALS['catalogue_maps']=array(1=>array('EN'=>$map(array('alpha','beta','gamma')),'ES'=>$map(array('titulo'))),2=>array('EN'=>$map($mode==='non_string'?array('title',null,array()):array('title'))));$engine=new NuEngine();$engine->get_content_fields_from_catalogue_entry($first,$fields,'fixture',1,'EN');ck(isset($fields['field_0'],$fields['field_1'],$fields['field_2']),'initial generated fields');$next=$mode==='reused_content'?$first:array('id'=>2,'meta_keywords'=>'metadata','field_schema'=>'permanent');$engine->get_content_fields_from_catalogue_entry($next,$fields,'fixture',$mode==='new_language'?1:2,$mode==='new_language'?'ES':'EN');ck($fields===array('meta_keywords'=>2,'field_schema'=>3,'field_0'=>1),'current fields only');ck(!isset($next['field_1'])&&!isset($next['field_2']),'old content fields removed');ck($next['field_schema']==='permanent'&&$next['meta_keywords']==='metadata','non-generated fields preserved');$n=0;$stats=array();$db=new NuDB();$engine->index_for_search($db,'fixture_fulltext_index',$next,$fields,array('id'=>'i_id'),array(),$n,$stats,'EN',true);ck($n>0&&count($db->events)>0,'subsequent indexing executes without missing-key warning');});}
tc('catalogue shorter entry actual indexing warning regression',function(){reset_nu();$GLOBALS['catalogue_enabled']=true;$GLOBALS['catalogue_maps']=array(1=>array('EN'=>array(array('effective_value_pure'=>'alpha'),array('effective_value_pure'=>'body'))),2=>array('EN'=>array(array('effective_value_pure'=>'title'))));$fields=array();$first=array('id'=>1);$second=array('id'=>2);$engine=new NuEngine();$engine->get_content_fields_from_catalogue_entry($first,$fields,'fixture',1,'EN');$engine->get_content_fields_from_catalogue_entry($second,$fields,'fixture',2,'EN');$n=0;$stats=array();$engine->index_for_search(new NuDB(),'fixture_fulltext_index',$second,$fields,array('id'=>'i_id'),array(),$n,$stats,'EN',true);ck($n===1,'one current title token');});
// Capture the active index lists (including v10-specific omissions), then
// stop at the first content read. The Core metadata format is comma-separated.
class NuSchemaCaptured extends RuntimeException {}
class NuSchemaDB extends NuDB
{
    public $definitions = array();
    public function create_index($table, $name, $fields)
    {
        $this->definitions[$name] = implode(',', $fields);
    }
    public function query_select_value_if_there(...$args)
    {
        throw new NuSchemaCaptured();
    }
}
foreach (array('cns_posts', 'cns_own_pt', 'catalogue_entries', 'comcode_pages') as $hook) {
    tc('stock metadata width ' . $hook, function () use ($hook) {
        reset_nu();
        $db = new NuSchemaDB();
        $db->table = false;
        $GLOBALS['SITE_DB'] = $GLOBALS['FORUM_DB'] = $db;
        $class = 'Hook_search_' . $hook;
        try {
            (new $class())->index_for_search();
        } catch (NuSchemaCaptured $expected) {
            ck(isset($db->definitions['main'], $db->definitions['content_id']), 'expected indexes');
            foreach ($db->definitions as $name => $fields) {
                ck(strlen($fields) <= 80, $name . ' exceeds db_meta_indices.i_fields');
            }
            return;
        }
        throw new RuntimeException('No index definitions captured');
    });
}
class NuInterruptedWorker extends Hook_cron_composr_fulltext_indexer
{
    protected function index_pass($since, $subhook)
    {
        ck(isset($GLOBALS['values']['nusearch_v2_in_progress']), 'durable marker before writes');
        ck(!nusearch_has_index($GLOBALS['SITE_DB'], 'fixture'), 'hold reads while writing');
        $GLOBALS['NO_QUERY_LIMIT'] = true;
        $GLOBALS['NO_DB_SCOPE_CHECK'] = true;
        throw new RuntimeException('fixture stop');
    }
}

tc('interrupted worker and retry', function () {
    reset_nu();
    $cursor = 'last_composr_fulltext_indexer_v2_time';
    $marker = 'nusearch_v2_in_progress';
    $GLOBALS['values'][$cursor] = '123';
    $GLOBALS['hooks'] = array('fixture_index' => 'sources_custom');
    $worker = new Hook_cron_composr_fulltext_indexer();
    $GLOBALS['failed_write'] = $marker;
    $worker->run();
    ck(empty($GLOBALS['indexed']), 'failed marker stops writes');
    unset($GLOBALS['failed_write']);
    $GLOBALS['NO_QUERY_LIMIT'] = false;
    unset($GLOBALS['NO_DB_SCOPE_CHECK'], $GLOBALS['memory_disabled']);
    try {
        (new NuInterruptedWorker())->run();
    } catch (RuntimeException $e) {
        ck($e->getMessage() === 'fixture stop', 'expected interruption');
        ck(($GLOBALS['NO_QUERY_LIMIT'] === false) && !isset($GLOBALS['NO_DB_SCOPE_CHECK']), 'restore worker settings');
    }
    ck(!nusearch_has_index($GLOBALS['SITE_DB'], 'fixture'), 'old cursor held');
    $GLOBALS['params']['limit_subhook'] = 'fixture_index';
    $worker->run();
    ck(empty($GLOBALS['indexed']) && isset($GLOBALS['values'][$marker]), 'limited retry cannot publish');
    unset($GLOBALS['params']['limit_subhook']);
    $GLOBALS['failed_write'] = $cursor;
    $worker->run();
    ck(isset($GLOBALS['values'][$marker]), 'failed cursor leaves fallback active');
    unset($GLOBALS['failed_write']);
    $worker->run();
    ck($GLOBALS['indexed'] === array(null, null), 'both retries replay from source');
    ck(nusearch_has_index($GLOBALS['SITE_DB'], 'fixture'), 'successful recovery releases reads');
    $complete = $GLOBALS['values'][$cursor];
    $GLOBALS['params']['limit_subhook'] = 'fixture_index';
    $worker->run();
    ck($GLOBALS['values'][$cursor] === $complete && !isset($GLOBALS['values'][$marker]), 'successful limited pass preserves cursor');
});

tc('index availability', function () {
    reset_nu();
    $forum = $GLOBALS['FORUM_DB'];
    $site = $GLOBALS['SITE_DB'];
    ck(!nusearch_has_index($forum, 'fixture'), 'partial first build');
    $GLOBALS['values']['last_composr_fulltext_indexer_time'] = '123';
    ck(!nusearch_has_index($forum, 'fixture'), 'legacy cursor cannot activate v2');
    $GLOBALS['values']['last_composr_fulltext_indexer_v2_time'] = '0';
    ck(!nusearch_has_index($forum, 'fixture'), 'zero cursor');
    $GLOBALS['values']['last_composr_fulltext_indexer_v2_time'] = '456';
    $forum->table = false;
    ck(!nusearch_has_index($forum, 'fixture'), 'absent forum index');
    $forum->table = true;
    $site->table = false;
    ck(!nusearch_has_index($forum, 'fixture'), 'absent commonality table');
    $site->table = true;
    $forum->existing = false;
    ck(!nusearch_has_index($forum, 'fixture'), 'empty index');
    $forum->existing = true;
    ck(nusearch_has_index($forum, 'fixture'), 'populated index');
    ck(!$forum->events && !$site->events, 'read-only availability');
});
foreach (array('cns_posts', 'cns_own_pt', 'catalogue_entries', 'comcode_pages') as $hook) {
    tc('schema ownership ' . $hook, function () use ($hook) {
        foreach (array('info', 'index_for_search', 'run') as $method) {
            $ref = new ReflectionMethod('Hook_search_' . $hook, $method);
            $body = implode('', array_slice(file($ref->getFileName()), $ref->getStartLine() - 1, $ref->getEndLine() - $ref->getStartLine() + 1));
            ck(str_contains($body, '->create_table(') === ($method === 'index_for_search'), $method . ' table creation');
            ck(str_contains($body, '->create_index(') === ($method === 'index_for_search'), $method . ' index creation');
            if ($method === 'run') {
                ck(str_contains($body, 'nusearch_has_index('), 'guard custom search');
            }
        }
    });
}
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'cases'=>$cases,'failures'=>$failures,'limits'=>'Actual addon tokeniser/engine/cron/four search-hook declarations, actual Core FieldsSearchHook and language wrapper bodies; named config/DB/forum/permissions/language/SQL services capture effects. UTF-8 lowercasing follows installed PHP extensions. No actual SQL/index-schema/content/cron/CMS override loader/install/diagnostic benchmark/FPM/browser/security/performance acceptance; hook run/render/full indexing not comprehensively executed.'))."\n";exit($failures?1:0);
