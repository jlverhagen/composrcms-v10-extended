<?php
/** World Regions native hooks/helpers/Core Tempcode; all profile and form services captured. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1]; $checks = 0; $cases = 0; $failures = array();
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
function ck($v, $s) { ++$GLOBALS['checks']; if (!$v) { throw new RuntimeException($s); } }
function tc($s, $f) { ++$GLOBALS['cases']; $level = ob_get_level(); try { $f(); } catch (Throwable $e) { while (ob_get_level() > $level) { ob_end_clean(); } $GLOBALS['failures'][] = array('case' => $s, 'error' => get_class($e) . ': ' . $e->getMessage()); } }
function cms_version_number() { return 10.0; }
function get_option($s) { return $s === 'output_streaming' ? '0' : '1'; }
function get_param_integer($s, $default = 0) { return $default; }
function get_param_string($s, $default = '') { return array_key_exists($s,$GLOBALS['request'])?$GLOBALS['request'][$s]:$default; }
function get_value($s) { return null; }
function require_code($s) { ck(in_array($s, array('symbols', 'symbols2', 'lang', 'urls', 'urls2', 'locations', 'locations/us', 'hooks/systems/symbols/STATE_CODE_TO_NAME', 'hooks/systems/symbols/STATE_NAME_TO_CODE'), true), 'only named compiler environment service ' . $s); }
function addon_installed($s) { ck($s === 'ssl', 'compiler SSL capability'); return true; }
function user_lang() { return $GLOBALS['fixture_lang']; }
function fallback_lang() { return 'EN'; }
function get_charset() { return 'UTF-8'; }
function get_file_base() { return $GLOBALS['root']; }
function cms_preg_replace_safe($pattern, $replace, $subject) { $ret = preg_replace($pattern, $replace, $subject); if ($ret === null) { throw new RuntimeException('fixture PCRE failed'); } return $ret; }
function _local_ctype_hack($enter) {} // No locale mutation; only ASCII locale codes/charset are lowercased.
function do_lang($name, $a = null, $b = null, $c = null, $lang = null, $error = true) { ck(in_array($name,array('dir','PAGES','VIEW'),true), 'named language lookup: '.$name); return $name==='dir'?'ltr':$name; }
function running_script($name) { return false; }
function find_all_hooks($a, $b) { ck($a === 'systems' && $b === 'symbols', 'symbol hook discovery service'); return array('STATE_CODE_TO_NAME'=>'sources_custom','STATE_NAME_TO_CODE'=>'sources_custom'); }
function attach_message(...$args) { throw new RuntimeException('unexpected compiler message'); }
function fatal_exit($s) { throw new RuntimeException($s); }
function critical_error(...$args) { throw new RuntimeException('critical template error'); }
function warn_exit($s) { throw new RuntimeException('template warning'); }
function load_core_function($path, $name) {
    $tokens = token_get_all(file_get_contents($path)); $n = count($tokens);
    for ($i = 0; $i < $n; ++$i) {
        if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_FUNCTION) { continue; }
        $j = $i + 1; while (is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) { ++$j; }
        if (!is_array($tokens[$j]) || $tokens[$j][1] !== $name) { continue; }
        $code = ''; $depth = 0; $opened = false;
        for ($j = $i; $j < $n; ++$j) {
            $t = $tokens[$j]; $code .= is_array($t) ? $t[1] : $t;
            if ($t === '{') { ++$depth; $opened = true; }
            if ($t === '}') { --$depth; if ($opened && $depth === 0) { eval($code); return; } }
        }
    } throw new RuntimeException('Missing actual Core helper ' . $name);
}
$XSS_DETECT = false; $DEV_MODE = false; $SMART_CACHE = null; $ESCAPE_HTML_OUTPUT = array(); $KNOWN_TRUE_HTML = array();
$fixture_lang = 'EN'; $request=array();
// Initialize all three escaping replacement tables from the actual Core initializer statements.
foreach (array('PHP_REP_FROM', 'PHP_REP_TO', 'PHP_REP_TO_TWICE') as $table) {
    ck(preg_match('/^    \$' . $table . ' = .*;$/m', file_get_contents($root . '/sources/global3.php'), $match) === 1, 'Core escaping table ' . $table);
    eval($match[0]);
}
load_core_function($root . '/sources/global3.php', 'php_addslashes');
load_core_function($root . '/sources/global3.php', 'cms_mb_strtolower');
require $root . '/sources/tempcode.php';
require $root . '/sources/symbols.php';
require $root . '/sources/symbols2.php';
require $root . '/sources/tempcode_compiler.php';
init__symbols(); init__tempcode(); init__tempcode_compiler();



// Exact Core country-list initializer and lookup bodies, with English fixture locale.
foreach(array('init__locations','find_continents_and_countries','find_countries')as$fn){load_core_function($root.'/sources/locations.php',$fn);}init__locations();
load_core_function($root.'/sources/global3.php','escape_html');
ck(preg_match("/^define\\('URL_CONTENT_REGEXP',.*$/m",file_get_contents($root.'/sources/global.php'),$constant)===1,'Core path constant');eval($constant[0]);
load_core_function($root.'/sources/global.php','filter_naughty_harsh');
require $root.'/sources_custom/locations/us.php';require $root.'/sources_custom/locations/uk.php';require $root.'/sources_custom/locations.php';require $root.'/sources_custom/cpf_install.php';require $root.'/sources_custom/hooks/systems/addon_registry/world_regions.php';
$hookroot=isset($argv[2])&&$argv[2]!=='current'?$argv[2]:$root;
require $hookroot.'/sources_custom/hooks/systems/symbols/STATE_CODE_TO_NAME.php';require $hookroot.'/sources_custom/hooks/systems/symbols/STATE_NAME_TO_CODE.php';
function object_factory($name){ck(in_array($name,array('Hook_symbol_STATE_CODE_TO_NAME','Hook_symbol_STATE_NAME_TO_CODE'),true),'symbol class');return new $name();}
function require_lang($name){ck($name==='cns','named CPF language service');}
function get_country(){return $GLOBALS['country'];}function is_guest(){return $GLOBALS['guest'];}function get_cms_cpf($key,$member=null){ck($key==='state','only named state CPF lookup');return $GLOBALS['state'];}
class ForumFixture{public $created=array();function install_create_custom_field(...$a){$this->created[]=$a;}}
function form_input_list_entry($value,$selected,$label){$GLOBALS['form_entries'][]=array($value,$selected,$label);return make_string_tempcode('synthetic entry');}
function form_input_list_group($label,$content){$GLOBALS['form_groups'][]=$label;return $content;}
function reset_fixture(){$GLOBALS['request']=array();$GLOBALS['country']='US';$GLOBALS['guest']=false;$GLOBALS['state']='WI';$GLOBALS['FORUM_DRIVER']=new ForumFixture();$GLOBALS['form_entries']=array();$GLOBALS['form_groups']=array();}
reset_fixture();$states=get_states_US();
tc('registry',function()use($root){$r=new Hook_addon_registry_world_regions();ck(count($r->get_file_list())===9,'nine payloads');foreach($r->get_file_list()as$p){ck(is_file($root.'/'.$p),'payload exists');}ck($r->get_category()==='Development','developer-oriented helper');});
tc('source dataset integrity',function()use($states){ck(count(get_region_structure_US())===4&&count($states)===51,'source dataset counts, not geographic certification');$flat=array();foreach(get_region_structure_US()as$list){foreach($list as$c=>$n){ck(!isset($flat[$c]),'unique code');ck(preg_match('/^[A-Z]{2}$/',$c)===1&&is_string($n)&&$n!=='','source shape');$flat[$c]=$n;}}$sorted=$flat;asort($sorted);ck($sorted===$states,'native sort/union unchanged');$uk=get_region_structure_GB();ck(count($uk)===12,'source UK region count');foreach($uk as$area=>$list){ck(is_string($area)&&is_array($list)&&$list!==array(),'UK source container');foreach($list as$county=>$enabled){ck(is_string($county)&&$county!==''&&$enabled===true,'UK source item');}}});
$compiled=template_to_tempcode('{$STATE_CODE_TO_NAME.,{CODE}}|{$STATE_NAME_TO_CODE.,{NAME}}',0,false,'W15_WORLD_REGIONS','default','EN');
foreach($states as$code=>$name){tc('state '.$code,function()use($code,$name,$compiled){ck(find_state_name_from_code_US($code)===$name,'native lookup name');ck(find_state_code_from_name_US($name)===$code,'native reverse lookup');ck((new Hook_symbol_STATE_CODE_TO_NAME())->run(array($code))===$name,'actual code hook');ck((new Hook_symbol_STATE_NAME_TO_CODE())->run(array($name))===$code,'actual name hook');ck(ecv('EN',array(UL2_ESCAPED),TC_SYMBOL,'STATE_CODE_TO_NAME',array($code))===rawurlencode($name),'native symbol URL escaping');$params=array('CODE'=>$code,'NAME'=>$name);ck($compiled->bind($params,'W15_WORLD_REGIONS')->evaluate('EN')===rawurlencode($name).'|'.rawurlencode($code),'native compiled custom symbols');});}
foreach(array(array('code','STATE_CODE_TO_NAME','ZZ'),array('name','STATE_NAME_TO_CODE','not a state'))as$spec){list($label,$symbol,$input)=$spec;
 tc('unknown direct '.$label,function()use($symbol,$input){$n='Hook_symbol_'.$symbol;ck((new $n())->run(array($input))==='','unknown symbol contract is empty string');});
 tc('unknown escaped '.$label,function()use($symbol,$input){ck(ecv('EN',array(UL2_ESCAPED),TC_SYMBOL,$symbol,array($input))==='','unknown value safe for native rawurlencode');});
 tc('unknown compiled '.$label,function()use($symbol,$input){$t=template_to_tempcode('{$'.$symbol.'.,{VALUE}}',0,false,'W15_UNKNOWN','default','EN');$params=array('VALUE'=>$input);ck($t->bind($params,'W15_UNKNOWN')->evaluate('EN')==='','unknown compiled symbol empty');});
}
foreach(array(array(),array(''),array(null),array('0'))as$i=>$param){tc('empty symbol parameter '.$i,function()use($param){ck((new Hook_symbol_STATE_CODE_TO_NAME())->run($param)==='','empty code');ck((new Hook_symbol_STATE_NAME_TO_CODE())->run($param)==='','empty name');});}
tc('nullable low-level lookup retained',function(){ck(find_state_name_from_code_US('ZZ')===null&&find_state_code_from_name_US('not a state')===null,'native helper nullable API unchanged');ck(find_state_code_from_name_US('Alaska')===null&&find_state_name_from_code_US('AK')==='Alaska ','source whitespace preserved #245');});
foreach ($states as $code => $name) {
    tc('region mapping ' . $code, function () use ($code, $name) {
        reset_fixture();
        foreach (array($code, strtolower($code), $name, ' ' . strtolower(trim($name)) . ' ') as $state) {
            $GLOBALS['state'] = $state;
            ck(get_region() === 'US_' . $code, 'normalize on read');
            ck($GLOBALS['state'] === $state, 'preserve profile');
        }
        $GLOBALS['country'] = 'GB';
        $GLOBALS['request']['keep_region'] = 'us_' . strtolower($code);
        ck(get_region() === 'US_' . $code, 'recognized state override');
    });
}
tc('unknown states and country resolution', function () {
    reset_fixture();
    foreach (array(null, '', '0', 'ZZ', 'WI|CA', 'US_WI', '   ', array(), false) as $state) {
        $GLOBALS['state'] = $state;
        ck(get_region() === 'US', 'unknown state');
    }
    $GLOBALS['guest'] = true;
    $GLOBALS['state'] = 'WI';
    ck(get_region() === 'US', 'guest does not use profile');
    foreach (array('CA', 'GB', ' us ', null, 'ZZ', 'US_CA') as $i => $country) {
        $GLOBALS['country'] = $country;
        ck(get_region() === array('CA', 'GB', 'US', null, null, null)[$i], 'country resolution');
    }
});
tc('selector overrides', function () {
    reset_fixture();
    foreach (array('' => null, 'US' => 'US', 'US_CA' => 'US_CA', ' gb ' => 'GB', 'US_ZZ' => 'US_WI', 'GB_WI' => 'US_WI', 'unrecognized' => 'US_WI', ' ' => 'US_WI') as $input => $expected) {
        $GLOBALS['request']['keep_region'] = $input;
        ck(get_region() === $expected, 'override ' . $input);
    }
});
foreach(array(null,array(),array('US_WI','CA'),array('US','GB'))as$i=>$selected){tc('selection builder '.$i,function()use($selected,$states){reset_fixture();$list=create_region_selection_list($selected);ck($list instanceof Tempcode,'native Tempcode container');$entries=$GLOBALS['form_entries'];ck(count($entries)===array_sum(array_map('count',find_continents_and_countries()))+count($states),'source continent-country rows plus US states');$values=array_column($entries,0);$expected_counts=array();foreach(find_continents_and_countries()as$countries){foreach($countries as$c=>$n){$expected_counts[$c]=($expected_counts[$c]??0)+1;}}foreach($states as$c=>$n){$expected_counts['US_'.$c]=1;}ck(array_count_values($values)==$expected_counts,'source duplicate country placements retained');foreach($entries as$e){ck($e[1]===in_array($e[0],$selected??array()),'selection membership');}foreach($states as$c=>$n){ck(in_array(array('US_'.$c,in_array('US_'.$c,$selected??array()),$n),$entries,true),'every stored US option emitted');}ck(!in_array('GB_London',$values,true),'existing UK data not wired into builder #245');});}
tc('address CPF installation captured',function()use($states){reset_fixture();install_address_fields();$calls=$GLOBALS['FORUM_DRIVER']->created;ck(count($calls)===6,'six captured fields, no actual schema/profile writes');ck(array_column($calls,0)===array('street_address','city','county','state','post_code','country'),'existing fields');$st=$calls[3];ck($st[1]===2&&$st[7]==='list'&&$st[8]===0,'state field API arguments');$expected='=(Outside USA)';foreach($states as$c=>$n){$expected.='|'.$c.'='.$n;}ck($st[9]===$expected,'source state choices preserved');$expected_country='';foreach(find_countries()as$c=>$n){$expected_country.=($expected_country===''?'':'|').$c.'='.$n;}ck($calls[5][9]===$expected_country,'native Core country map encoded');foreach($calls as$c){ck($c[2]===0&&$c[3]===0&&$c[4]===1&&$c[5]===0,'existing field permissions metadata');}});
echo json_encode(array('php'=>PHP_VERSION,'assertions'=>$checks,'cases'=>$cases,'failures'=>$failures,'source_us_entries'=>count($states),'source_uk_regions'=>count(get_region_structure_GB()),'source_country_entries'=>count(find_countries()),'limits'=>'Actual registry/US/UK tables/lookup helpers/location override/address installer/state hooks and native Core Tempcode/compiler/symbol dispatcher/escaping/country-list initializer/helpers. Named request/country/member/state CPF/form grouping/field creation/config/language/loader/PCRE services. All field creation captured; no real profiles/schema/DB/GeoIP/region-targeting access/CMS/bootstrap/override-loader/install/FPM/browser/security/visual/geographic/ISO accuracy or migration acceptance. US unknown-state fallback and validated region overrides #245. Raw labels and UK tables unchanged.'),JSON_PRETTY_PRINT)."\n";exit(count($failures)?1:0);
