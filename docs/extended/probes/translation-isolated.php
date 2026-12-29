<?php
namespace W15Translation;
/** Actual translation sources/Core cache body, native owned cache files; no real provider or DB. */
if(PHP_SAPI!=='cli'){exit(2);}
$root=$argv[1];$scratch=$argv[2];$checks=0;$cases=0;$failures=array();
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new \ErrorException($s,0,$n,$f,$l);}return false;});
function ck($v,$s){++$GLOBALS['checks'];if(!$v){throw new \RuntimeException($s);}}
function tc($s,$f){++$GLOBALS['cases'];try{$f();}catch(\Throwable$e){$GLOBALS['failures'][]=array('case'=>$s,'error'=>get_class($e).': '.$e->getMessage());}}
function source($path){$s=file_get_contents($path);eval('namespace '.__NAMESPACE__.';'.substr($s,strpos($s,'<?php')+5));}
function extract_cache($path){$ts=token_get_all(file_get_contents($path));for($i=0;$i<count($ts);$i++){if(!is_array($ts[$i])||$ts[$i][0]!==T_FUNCTION){continue;}$j=$i+1;while(is_array($ts[$j])&&$ts[$j][0]===T_WHITESPACE){$j++;}if(!is_array($ts[$j])||$ts[$j][1]!=='cache_and_carry'){continue;}$code='';$d=0;$open=false;for($j=$i;$j<count($ts);$j++){$t=$ts[$j];$code.=is_array($t)?($t[0]===T_STRING&&$t[1]==='cache_and_carry'?'core_cache_and_carry':$t[1]):$t;if($t==='{'){$d++;$open=true;}if($t==='}'&&--$d===0&&$open){eval('namespace '.__NAMESPACE__.';'.$code);return;}}}throw new \RuntimeException('missing cache body');}
class DBFixture{public $cached=null;public $calls=array();public function query_select_value_if_there(...$a){$this->calls[]=array('select',$a);return $this->cached;}public function query_insert(...$a){$this->calls[]=array('insert',$a);}public function create_table(...$a){$this->calls[]=array('create',$a);}public function create_index(...$a){$this->calls[]=array('index',$a);}public function drop_table_if_exists(...$a){$this->calls[]=array('drop',$a);}}
function cms_version_number(){return 10.0;}function require_code($s){}function get_custom_file_base(){return $GLOBALS['scratch'];}function mixed(){return null;}
function call_user_func_array($f,$a){return \call_user_func_array(__NAMESPACE__.'\\'.$f,$a);}
function cms_file_get_contents_safe($p){ck(strpos($p,$GLOBALS['scratch'].'/')===0,'owned cache read');return file_get_contents($p);}
function cms_file_put_contents_safe($p,$s,$flags){ck(strpos($p,$GLOBALS['scratch'].'/')===0,'owned cache write');file_put_contents($p,$s);}
function get_option($s){return $GLOBALS['key'];}function user_lang(){return 'FR';}
function do_lang($s){return 'New window';}function escape_html($s){return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}function find_theme_image($s){return 'https://fixture.invalid/google_translate.svg';}
function http_download_file(...$a){$GLOBALS['http'][]=$a;return strpos($a[0],'/languages?')!==false?$GLOBALS['langs_reply']:$GLOBALS['reply'];}
function cache_and_carry($func,$args){if($GLOBALS['override_enabled']){return $GLOBALS['override'];}return core_cache_and_carry($func,$args);}
foreach(array('FILE_WRITE_FAILURE_SOFT'=>1,'FILE_WRITE_FIX_PERMISSIONS'=>2)as$k=>$v){define($k,$v);}
function reset_fixture(){$GLOBALS['SITE_DB']=new DBFixture();$GLOBALS['key']='synthetic-key';$GLOBALS['http']=array();$GLOBALS['reply']='{"data":{"translations":[{"translatedText":"Bonjour"}]}}';$GLOBALS['langs_reply']='{"data":{"languages":[{"language":"fr"},{"language":"en"},{"language":"pt-br"}]}}';$GLOBALS['override_enabled']=true;$GLOBALS['override']=serialize(json_decode($GLOBALS['langs_reply'],true));}
source($root.'/sources_custom/translation.php');source($root.'/sources_custom/hooks/systems/addon_registry/translation.php');source($root.'/sources_custom/hooks/systems/symbols/PROVIDE_WITH_TRANSLATION.php');source($root.'/sources_custom/hooks/systems/startup/translation.php');extract_cache($root.'/sources/files2.php');
if(!is_dir($scratch.'/safe_mode_temp')){mkdir($scratch.'/safe_mode_temp',0700,true);}reset_fixture();
tc('startup fallback symbol',function(){ck((new Hook_symbol_PROVIDE_WITH_TRANSLATION())->run(array('Original'))==='Original','symbol survives missing startup constant');});(new Hook_startup_translation())->run();
tc('registry schema SVG',function()use($root){$r=new Hook_addon_registry_translation();ck(count($r->get_file_list())===5,'five payloads');foreach($r->get_file_list()as$p){ck(is_file($root.'/'.$p),'payload exists');}$r->install();ck(count($GLOBALS['SITE_DB']->calls)===2,'captured schema/index');$r->install(1);ck(count($GLOBALS['SITE_DB']->calls)===2,'upgrade preserves table');$r->uninstall();ck(count($GLOBALS['SITE_DB']->calls)===3,'captured drop only');ck(strpos(file_get_contents($root.'/themes/default/images_custom/google_translate.svg'),'<svg')!==false,'SVG static contract');});
foreach(array(null,false,42,'garbage','a:0:{}',serialize(array('data'=>array('languages'=>null))),serialize(array('data'=>array('languages'=>'bad'))),serialize(array('data'=>array('languages'=>array(null,3,array(),array('language'=>array()))))))as$i=>$bad){tc('invalid cached metadata '.$i,function()use($bad){reset_fixture();$GLOBALS['override']=$bad;ck(_get_google_lang_code('FR')===null,'unsupported cache shape falls back');});}
tc('actual Core cache cold and warm',function(){reset_fixture();$GLOBALS['override_enabled']=false;ck(_get_google_lang_code('FR')==='fr','native serialized cold cache');$n=count($GLOBALS['http']);ck(_get_google_lang_code('FR')==='fr'&&count($GLOBALS['http'])===$n,'warm file cache avoids provider');});
foreach(array('FR'=>'fr','PT_BR'=>'pt-br','XX'=>null)as$in=>$expected){tc('language mapping '.$in,function()use($in,$expected){reset_fixture();ck(_get_google_lang_code($in)===$expected,'native language normalization');});}
foreach(array(null,false,array('bad'),42,'null','false','[]','bad-json')as$i=>$bad){tc('provider reply '.$i,function()use($bad){reset_fixture();$GLOBALS['reply']=$bad;$v=_google_translate_api_request('https://fixture.invalid/translate',array('q'=>'Test'));ck($v===null||$v===array(),'provider shape controlled');});}
tc('invalid JSON request stops transport',function(){reset_fixture();ck(_google_translate_api_request('https://fixture.invalid/translate',array('q'=>"\xFF"))===null&&$GLOBALS['http']===array(),'encoding failure before HTTP');});
foreach(array(array(''),array('Hello',0,'EN','EN'),array('ASCII English',0,null,'EN'),array('Hello',0,'XX','FR'),array('Hello',0,'EN','XX'))as$i=>$args){tc('early fallback '.$i,function()use($args){reset_fixture();$v=translate_text(...$args);ck($v===''||$v===null,'early return');ck($GLOBALS['http']===array(),'no translation request');});}
tc('missing API key',function(){reset_fixture();$GLOBALS['key']='';ck(translate_text('Hello',0,'EN','FR')===null&&$GLOBALS['http']===array(),'unconfigured no request');});
foreach(array(0,1,2)as$context){foreach(array('EN',null)as$from){tc('successful context '.$context.' '.json_encode($from),function()use($context,$from){reset_fixture();$v=translate_text('Hello',$context,$from,'FR');ck(is_string($v),'translated string');if($context===0){ck($v==='Bonjour','plain result');}elseif($context===1){ck(strpos($v,'<div lang="fr'.($from===null?'':'-x-mtfrom-en').'">')===0&&strpos($v,'google_translate.svg')!==false,'block/attribution');}elseif($context===2){ck(strpos($v,'<span lang="fr'.($from===null?'':'-x-mtfrom-en').'">')===0,'inline result');}$h=$GLOBALS['http'][0];$request=json_decode($h[5][0],true);ck($h[17]==='POST'&&$h[18]==='application/json'&&$request['format']===($context===0?'text':'html'),'captured request contract');ck(count($GLOBALS['SITE_DB']->calls)===2,'lookup/insert captured');});}}
foreach(array(null,array('bad'),42,false,(object)array('bad'=>true),' Hello ','Bonjour')as$i=>$cached){tc('cached translated value '.$i,function()use($cached){reset_fixture();$GLOBALS['SITE_DB']->cached=$cached;$v=translate_text('Hello',0,'EN','FR');if($cached===null||$cached==='Bonjour'){ck($v==='Bonjour','cache miss/string hit');}else{ck($v===null,'invalid/equal cached value fallback');}if($cached!==null){ck($GLOBALS['http']===array(),'cached values avoid provider');}});}
foreach(array(array('bad'),42,false)as$i=>$value){tc('invalid translatedText '.$i,function()use($value){reset_fixture();$GLOBALS['reply']=json_encode(array('data'=>array('translations'=>array(array('translatedText'=>$value)))));ck(translate_text('Hello',0,'EN','FR')===null,'typed translation fallback');ck(count($GLOBALS['SITE_DB']->calls)===1,'invalid provider text not inserted');});}
foreach(array(0,1,2)as$context){tc('symbol context '.$context,function()use($context){reset_fixture();$v=(new Hook_symbol_PROVIDE_WITH_TRANSLATION())->run(array('Hello',(string)$context,'EN'));ck(strpos($v,'Hello')===0&&strpos($v,'Bonjour')!==false,'original and translation');if($context===1){ck(strpos($v,'box__translation')!==false,'block wrapper');}});}
tc('symbol missing configuration',function(){reset_fixture();$GLOBALS['key']='';ck((new Hook_symbol_PROVIDE_WITH_TRANSLATION())->run(array('Original'))==='Original','keep original on provider fallback');});

foreach ([99, -1, 'bad', '1.5', '1e0'] as $mode) {
    tc('refuse invalid context '.$mode, function () use ($mode) {
        reset_fixture();
        ck(translate_text('Hello', $mode, 'EN', 'FR') === null, 'invalid direct context');
        ck((new Hook_symbol_PROVIDE_WITH_TRANSLATION())->run(['Hello', $mode, 'EN']) === 'Hello', 'original only');
        ck(!$GLOBALS['http'] && !$GLOBALS['SITE_DB']->calls, 'no side effects');
    });
}
foreach ([0, 1, 2] as $mode) {
    foreach ([false, true] as $hit) {
        tc('text output '.$mode.' '.(int)$hit, function () use ($mode, $hit) {
            reset_fixture();
            $value = 'Café <b>Bonjour</b> &amp; thé';
            if ($hit) {
                $GLOBALS['SITE_DB']->cached = $value;
            } else {
                $GLOBALS['reply'] = json_encode(['data'=>['translations'=>[['translatedText'=>$value]]]]);
            }
            $render = (new Hook_symbol_PROVIDE_WITH_TRANSLATION())->run(['Original', (string)$mode, 'EN']);
            ck(str_starts_with($render, 'Original') && str_contains($render, 'Café &lt;b&gt;Bonjour&lt;/b&gt;'), 'literal translation');
            ck(str_contains($render, $mode === 0 ? '&amp;amp; thé' : '&amp; thé'), 'context entities');
            if ($mode === 1) {
                ck(str_contains($render, 'href="https://translate.google.com/"') && str_contains($render, 'alt="Powered by Google Translate"'), 'named attribution');
            }
            ck(count($GLOBALS['http']) === (int)!$hit, 'request count');
        });
    }
}
tc('cached result without provider metadata', function () {
    reset_fixture();
    $GLOBALS['override_enabled'] = false;
    $GLOBALS['SITE_DB']->cached = 'Bonjour';
    $GLOBALS['scratch'] .= '/empty';
    try {
        ck(translate_text('Hello', 2, 'EN', 'FR') === '<span lang="fr-x-mtfrom-en">Bonjour</span>', 'independent hit');
        ck(!$GLOBALS['http'] && count($GLOBALS['SITE_DB']->calls) === 1, 'no metadata or insert');
    } finally {
        $GLOBALS['scratch'] = dirname($GLOBALS['scratch']);
    }
});
tc('resource and language validation', function () {
    reset_fixture();
    foreach ([str_repeat('x', 16385), "a\0b", "\xff", "  "] as $value) {
        ck(translate_text($value, 0, 'EN', 'FR') === null, 'invalid text');
    }
    ck(translate_text('Hello', 1, 'bad id', 'FR') === null && !$GLOBALS['http'] && !$GLOBALS['SITE_DB']->calls, 'before lookup');
    foreach ([' ', "a\0b", str_repeat('x', 65537)] as $value) {
        $GLOBALS['reply'] = json_encode(['data'=>['translations'=>[['translatedText'=>$value]]]]);
        ck(translate_text('Hello', 2, 'EN', 'FR') === null, 'refuse invalid output');
    }
    ck(count($GLOBALS['SITE_DB']->calls) === 3, 'no invalid insert');
});
echo json_encode(array('php'=>PHP_VERSION,'assertions'=>$checks,'cases'=>$cases,'failures'=>$failures,'limits'=>'Actual addon source/startup/symbol/registry plus token-extracted Core cache body with named callback dispatch. Native PHP JSON/serialize/strings and owned disposable cache files only. HTTP/API key/DB/schema/UI/language services captured. No paid/provider/real credentials/user content/SQL/install/uninstall/bootstrap/actual Tempcode/FPM/browser/privacy/HTML/security acceptance; synthetic translation output and limits #221.'),JSON_PRETTY_PRINT)."\n";exit(count($failures)?1:0);
