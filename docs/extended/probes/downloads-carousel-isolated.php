<?php
/** CLI direct-source miniblock and selected actual Core helper bodies; all services are fixtures. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1] ?? dirname(__DIR__,3); $checks = 0; $cases = 0; $helper_cases = 0;
error_reporting(E_ALL); set_error_handler(function ($n,$s,$f,$l) { if (error_reporting() & $n) { throw new ErrorException($s,0,$n,$f,$l); } return false; });
function cc_check($ok,$label) { global $checks; if (!$ok) { throw new RuntimeException($label); } ++$checks; }
function cms_version_number() { return 10.0; }
function i_solemnly_declare($bits) {}
function db_get_first_id() { return 0; }
function require_code($name) { $GLOBALS['cf']['code'][] = $name; }
function require_lang($name) {}
function require_css($name) { $GLOBALS['cf']['css'][] = $name; }
function require_javascript($name) { $GLOBALS['cf']['js'][] = $name; }
function get_table_prefix() { return 'fixture_'; }
function get_module_zone($name) { return 'site'; }
function selectcode_to_sqlfragment(...$args) { $GLOBALS['cf']['select'][] = $args; return 'fixture_filter=1'; }
function addon_installed($name) { return $GLOBALS['cf'][$name]??false; }
function get_custom_base_url() { return 'https://fixture.invalid'; }
function url_is_local($url) { return strpos($url,'://') === false; }
function get_option($name) { return '100'; }
function do_lang($name, ...$args) { return $name; }
function has_actual_page_access(...$args){return $GLOBALS['cf']['page']??true;}
function has_category_access(...$args){return $GLOBALS['cf']['category']??true;}
function _get_where_clause_groups($viewer){return 'group_id=3';}
function db_string_equal_to($field,$value){return $field."='".$value."'";}
function db_cast($field,$type){return 'CAST('.$field.' AS '.$type.')';}
function get_privacy_where_clause($type,$alias,$viewer){return array(' LEFT JOIN fixture_privacy priv ON priv.content_id=d.id',' AND priv.visible=1');}
function has_privacy_access($type,$id,$viewer){return $GLOBALS['cf']['image_access']??true;}
function get_member() { return 42; }
function has_privilege(...$args) { return $GLOBALS['cf']['may_download']; }
function db_map_restrict($map,$keys) { return array_intersect_key($map,array_flip($keys)); }
function clean_file_size($size) { return strval($size) . ' B'; }
function comcode_to_tempcode($s) { return new Tempcode($s); }
function get_translated_tempcode($table,$row,$field) { return new Tempcode('Translated description'); }
function get_translated_text($id) { return 'Translated name'; }
function get_timezoned_date_tempcode($timestamp,$include_time) { return new Tempcode('2026-11-30'); }
function display_rating(...$args) { return $GLOBALS['cf']['rating']; }
function symbol_tempcode($symbol) { return new Tempcode(''); }
function find_script($name) { return 'https://fixture.invalid/' . $name; }
function generate_dload_url($id,$redirect) { return new Tempcode('https://fixture.invalid/download/' . $id); }
function integer_format($value) { return strval($value); }
function reasonable_html_reduce($value,$max=1000) { return $value; }
function build_url($params,$zone) { return new Tempcode('https://fixture.invalid/?' . http_build_query($params)); }
function escape_html($s) { return htmlspecialchars($s,ENT_QUOTES,'UTF-8'); }
function do_template($name,$params) {
    $GLOBALS['cf']['templates'][] = array($name,$params);
    if ($name === 'IMG_THUMB') { return new Tempcode('<img src="' . escape_html($params['URL']) . '" />'); }
    if ($name === 'HYPERLINK_POPUP_WINDOW') { return new Tempcode('<a>Fixture licence</a>'); }
    return new Tempcode('<article data-download="' . $params['ID'] . '">' . escape_html($params['NAME']) . '</article>');
}
function render_download_box($row,...$args) {
    $GLOBALS['cf']['render'][] = array($row['id'],$args);
    return $GLOBALS['cf']['helpers'] ? cc_actual_render_download_box($row,...$args) : new Tempcode('Fixture download ' . $row['id']);
}
function do_image_thumb($url,$caption,...$args) {
    $GLOBALS['cf']['thumbs'][] = array($url,$caption);
    return $GLOBALS['cf']['helpers'] ? cc_actual_do_image_thumb($url,$caption,...$args) : new Tempcode('<img src="' . escape_html($url) . '" />');
}
function ensure_thumbnail(...$args) { $GLOBALS['cf']['ensure'][] = $args; return $args[1]; }
function hyperlink($url,$caption,...$args) { return new Tempcode('<a href="' . escape_html($url->evaluate()) . '">' . $caption->evaluate() . '</a>'); }
function paragraph($text,$class,$id) { return new Tempcode('<p id="' . $id . '">' . $text . '</p>'); }
function static_evaluate_tempcode($value) { return $value->evaluate(); }
function make_string_tempcode($s) { return new Tempcode($s); }
function put_in_standard_box($content,$title) { return new Tempcode('<section><h2>' . $title . '</h2>' . $content->evaluate() . '</section>'); }
class Tempcode { private $text; public function __construct($text='') { $this->text=$text; } public function attach($other) { $this->text.=$other->evaluate(); } public function is_empty() { return $this->text===''; } public function evaluate() { return $this->text; } public function evaluate_echo() { echo $this->text; } }
class CarouselDB {
    public function query(...$args) { $GLOBALS['cf']['queries'][]=$args; return $GLOBALS['cf']['rows']; }
    public function query_select($table,$fields,$where,$order,$limit,$offset) {
        $GLOBALS['cf']['images'][]=array($table,$fields,$where,$order,$limit,$offset);
        return $GLOBALS['cf']['image'] ? array(array('id'=>101,'validated'=>$GLOBALS['cf']['image_valid']??1,'url'=>'uploads/fixture.png','thumb_url'=>'uploads/fixture-thumb.png')) : array();
    }
    public function query_select_value_if_there(...$args) { return $GLOBALS['cf']['licence_title']; }
}
function cc_reset($extra=array()) {
    $GLOBALS['cf']=$extra+array('helpers'=>false,'galleries'=>true,'image'=>true,'rows'=>array(),'rating'=>null,'may_download'=>true,'licence_title'=>null,'code'=>array(),'css'=>array(),'js'=>array(),'select'=>array(),'queries'=>array(),'images'=>array(),'render'=>array(),'thumbs'=>array(),'ensure'=>array(),'templates'=>array());
    $GLOBALS['SITE_DB']=new CarouselDB();
}
function cc_row($id,$picture=1) { return array('id'=>$id,'default_pic'=>$picture,'file_size'=>1024,'description'=>'Fixture description','name'=>'Fixture café <name>','add_date'=>1796076000,'edit_date'=>null,'category_id'=>7,'allow_rating'=>0,'submitter'=>42,'download_licence'=>null,'url_redirect'=>'','original_filename'=>'fixture.zip','author'=>'Fixture author','download_views'=>2,'num_downloads'=>1); }
function cc_load_helper($root,$path,$name) {
    $text=file_get_contents($root.'/'.$path); $matches=array();
    cc_check(preg_match_all('/^function '.preg_quote($name,'/').'\([^\n]*\)\n\{.*?\n\}/ms',$text,$matches)===1,'unique helper '.$name);
    eval(preg_replace('/^function '.preg_quote($name,'/').'\(/','function cc_actual_'.$name.'(',$matches[0][0],1));
}
define('I_UNDERSTAND_SQL_INJECTION',1); define('I_UNDERSTAND_XSS',2); define('I_UNDERSTAND_PATH_INJECTION',4);
cc_reset(); require $root.'/sources_custom/hooks/systems/addon_registry/downloads_carousel.php';
$r=new Hook_addon_registry_downloads_carousel(); cc_check(count($r->get_file_list())===3,'three payloads'); foreach($r->get_file_list() as $file) { cc_check(is_file($root.'/'.$file),'payload exists'); }
cc_check($r->get_version()===10.0 && $r->get_chmod_array()===array() && $r->get_chmod_array(true)===array(),'version/chmod');
cc_check($r->get_dependencies()===array('requires'=>array(),'recommends'=>array(),'conflicts_with'=>array()),'current dependency metadata');
foreach(array('get_category','get_author','get_description','get_licence','get_default_icon') as $method) { cc_check(is_string($r->$method()) && $r->$method()!=='','registry text'); }
cc_check($r->get_applicable_tutorials()===array() && $r->get_copyright_attribution()===array(),'registry arrays');
cc_check(parse_ini_file($root.'/lang_custom/EN/downloads.ini',true,INI_SCANNER_RAW)['strings']['RANDOM_20_DOWNLOADS']==='Random 20 downloads','language string');
cc_load_helper($root,'sources/downloads.php','render_download_box'); cc_load_helper($root,'sources/images.php','do_image_thumb');
foreach(array(false,true) as $helpers) { foreach(array(array(),array('id'=>null),array('id'=>'7'),array('id'=>'')) as $params) { foreach(array(false,true) as $galleries) { foreach(array(array(),array(cc_row(11)),array(cc_row(11),cc_row(12,2))) as $rows) { foreach(array(false,true) as $image) {
    cc_reset(array('helpers'=>$helpers,'galleries'=>$galleries,'rows'=>$rows,'image'=>$image));
    $map=$params; ob_start(); try { include $root.'/sources_custom/miniblocks/main_downloads_carousel.php'; $html=ob_get_contents(); } finally { ob_end_clean(); }
    $populated=$galleries && $image && count($rows)>0;
    cc_check(strpos($html,'RANDOM_20_DOWNLOADS')!==false,'box title');
    cc_check((strpos($html,'NO_ENTRIES')===false)===$populated,'empty/populated result');
    if ($galleries) {
        cc_check($GLOBALS['cf']['queries'][0][1]===20,'query bound');
        cc_check($GLOBALS['cf']['select'][0]===array(($params['id']??'0').'*','d.id','download_categories','parent_id','d.category_id','id'),'filter arguments');
        cc_check(strpos($GLOBALS['cf']['queries'][0][0],'d.validated=1')===false,'validation addon absent');
    } else {
        cc_check(empty($GLOBALS['cf']['queries']),'no image service, no query');
    }
    cc_check(in_array('dyn_comcode',$GLOBALS['cf']['js'],true) && in_array('carousels',$GLOBALS['cf']['css'],true),'asset registration');
    cc_check(count($GLOBALS['cf']['images'])===($galleries?count($rows):0),'gallery lookups');
    cc_check(count($GLOBALS['cf']['render'])===($populated?count($rows):0),'rendered image captions');
    foreach($GLOBALS['cf']['images'] as $lookup) { $id=intval(substr($lookup[2]['cat'],9)); cc_check($lookup[0]==='images' && $lookup[4]===1 && $lookup[5]===($id===12?1:0),'gallery identity and picture offset'); }
    if($populated) {
        $matches=array(); cc_check(preg_match('/id="carousel_(\d+)"/',$html,$matches)===1,'carousel ID');
        cc_check(strpos($html,'initialise_carousel('.$matches[1].')')!==false && strpos($html,'carousel_ns_'.$matches[1])!==false,'matching initializer and fallback');
        foreach($rows as $row) { cc_check(strpos($html,'id='.$row['id'])!==false,'download link present'); }
        foreach($GLOBALS['cf']['render'] as $call) { cc_check($call[1]===array(false,false,'_SEARCH',null,false),'Core renderer options'); }
        if($helpers) { foreach($GLOBALS['cf']['templates'] as $t) { if($t[0]==='IMG_THUMB') { cc_check($t[1]['JS_TOOLTIP']===true && $t[1]['CAPTION'] instanceof Tempcode,'actual thumbnail object caption'); } } }
    }
    ++$cases;
}}}}}
foreach (array('page'=>false,'category'=>false,'image_valid'=>0,'image_access'=>false) as $key=>$value) {
    cc_reset(array($key=>$value,'unvalidated'=>true,'content_privacy'=>true,'rows'=>array(cc_row(11))));
    $map=array(); ob_start(); try { include $root.'/sources_custom/miniblocks/main_downloads_carousel.php'; $html=ob_get_contents(); } finally { ob_end_clean(); }
    cc_check(strpos($html,'NO_ENTRIES')!==false && !$GLOBALS['cf']['ensure'] && !$GLOBALS['cf']['render'],'no hidden thumbnails or captions '.$key);
    if ($key==='page') {
        cc_check(!$GLOBALS['cf']['queries'],'no query for denied page');
    } else {
        $sql=$GLOBALS['cf']['queries'][0][0];
        foreach(array('d.validated=1','group_category_access','member_category_access','active_until','priv.visible=1') as $clause) cc_check(strpos($sql,$clause)!==false,'query filter '.$clause);
    }
    ++$cases;
}
foreach(array('Fixture name',17) as $name) { foreach(array(null,5) as $licence) { foreach(array(null,new Tempcode(''),new Tempcode('Rating')) as $rating) {
    cc_reset(array('helpers'=>true,'rating'=>$rating,'licence_title'=>$licence===null?null:'Fixture licence','may_download'=>false));
    $row=cc_row(11); $row['name']=$name; $row['description']=19; $row['allow_rating']=1; $row['download_licence']=$licence; $row['file_size']=0;
    $ret=cc_actual_render_download_box($row,false,false,'_SEARCH',null,false); $params=end($GLOBALS['cf']['templates'])[1];
    cc_check($ret instanceof Tempcode && $params['FILE_SIZE']==='UNKNOWN','actual helper result');
    cc_check($params['NAME']===(is_string($name)?$name:'Translated name'),'translated name branch');
    cc_check(($params['RATING']===null)===($rating===null || $rating->evaluate()===''),'nullable/empty rating');
    cc_check($params['MAY_DOWNLOAD']===false && $params['IMGCODE']->is_empty(),'permission flag and suppressed image'); ++$helper_cases;
}}}
cc_check(cc_actual_render_download_box(null)->is_empty(),'null helper row');
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'miniblock_cases'=>$cases,'actual_core_helper_cases'=>$helper_cases+1,'payload_files'=>3,'diagnostics'=>array(),'limits'=>'Direct-source CLI with named in-memory CMS/database/selectcode/URL/language/UI/image services. Selected actual Core render_download_box/do_image_thumb bodies extracted and renamed; no actual Tempcode compiler, installed CMS, SQL/permissions, FPM, browser carousel/JavaScript, remote images or thumbnail writes.'),JSON_UNESCAPED_SLASHES)."\n";
