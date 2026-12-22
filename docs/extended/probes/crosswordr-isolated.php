<?php
/** CLI crossword tests, synthetic words/forum/meta/cache only; no user data or network. */
if(PHP_SAPI!=='cli'){exit(2);}
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
$root=$argv[1]??dirname(__DIR__,3);$baseline=($argv[2]??'')==='--baseline';$checks=0;$cases=0;$failures=array();$GLOBALS['cw_cache']=null;$GLOBALS['cw_messages']=array();$GLOBALS['cw_staff']=false;
function cw_check($ok,$label){global $checks;if(!$ok){throw new RuntimeException('Fixture assertion: '.$label);}$checks++;}
function cw_case($name,$f){global $cases,$failures;$cases++;try{$f();}catch(Throwable $e){$failures[]=array('case'=>$name,'class'=>get_class($e),'message'=>$e->getMessage(),'file'=>basename($e->getFile()),'line'=>$e->getLine());}}
function cms_version_number(){return 10.0;}
function require_code($n){global $root;if(strpos($n,'php-crossword/')===0){require_once $root.'/sources_custom/'.$n.'.php';}}
function require_css($n){}
function get_translated_text($s){return $s;}
function get_charset(){return 'utf-8';}
function get_member(){return 0;}
function i_solemnly_declare($v){}
function get_cache_entry(...$a){return $GLOBALS['cw_cache'];}
function put_into_cache(...$a){$GLOBALS['cw_cache']=end($a);}
function escape_html($s){return htmlspecialchars($s,ENT_QUOTES,'UTF-8');}
function attach_message($s,$type){$GLOBALS['cw_messages'][]=$s;}
function paragraph($s,$class='',$extra=''){return '<p>'.$s.'</p>';}
define('I_UNDERSTAND_SQL_INJECTION',1);define('I_UNDERSTAND_XSS',2);define('I_UNDERSTAND_PATH_INJECTION',4);define('CACHE_AGAINST_NOTHING_SPECIAL',0);
class CrosswordFixtureForum{
 function get_top_posters($n){return array('ALPHA','BETA');}
 function mrow_username($m){return $m;}
 function is_staff($m){return $GLOBALS['cw_staff'];}
}
class CrosswordFixtureDB{function query_select(...$a){return array(array('meta_keyword'=>'GAMMA'),array('meta_keyword'=>'DELTA'));}}
$GLOBALS['FORUM_DRIVER']=new CrosswordFixtureForum();$GLOBALS['SITE_DB']=new CrosswordFixtureDB();
require $root.'/sources_custom/hooks/systems/addon_registry/crosswordr.php';$registry=new Hook_addon_registry_crosswordr();
$files=$registry->get_file_list();
cw_check(count($files)===10,'ten payloads');
cw_check(!in_array('sources_custom/php-crossword/php_crossword_client.class.php',$files,true),'legacy client omitted');
cw_check(in_array('sources_custom/php-crossword/COPYING',$files,true),'licence retained');
foreach($files as $f){cw_check(is_file($root.'/'.$f),'payload');}
require_code('php-crossword/php_crossword.class');
cw_case('forum_word_types',function(){$p=new PHP_Crossword(5,1);$p->setMaxWords(1);$p->setMaxFullTries(1);$p->generate();});
cw_case('edge_neighbour',function(){$g=new PHP_Crossword_Grid(3,3);$g->placeWord('ABC',0,2,PC_AXIS_H);cw_check($g->countWords()===1,'edge placement');});
cw_case('empty_word_pool',function(){$p=new PHP_Crossword();$p->word_pool=array();$p->setMaxWords(1);cw_check($p->generate()===false,'empty pool failure');});
cw_case('no_crossable_words',function(){$g=new PHP_Crossword_Grid(3,3);$x=&$g->getRandomWord();cw_check($x===PC_WORDS_FULLY_CROSSED,'empty grid sentinel');});
cw_case('default_random_position',function(){$g=new PHP_Crossword_Grid(3,3);cw_check(is_int($g->getRandomPos(PC_AXIS_H)),'random position');});
cw_case('default_grid_html',function(){$g=new PHP_Crossword_Grid(3,3);cw_check(strpos($g->getHTML(),'crossTable')!==false,'default grid HTML');});
cw_case('empty_xml',function(){$p=new PHP_Crossword();cw_check(strpos($p->getXML(),'There are no words')!==false,'empty XML response');});
cw_case('two_word_generation',function(){$p=new PHP_Crossword(9,9);$p->word_pool=array('CROSS','SCORE','ROSE','CORE','CROW');$p->setMaxWords(2);$p->setMaxFullTries(2);$p->setMaxTries(4);mt_srand(7);$result=$p->generate();cw_check(is_bool($result),'generator result');});
foreach(array(3,5,9,15) as $size){
 cw_case('single_word_'.$size,function()use($size){$p=new PHP_Crossword($size,$size);$p->word_pool=array('CAT');$p->setMaxWords(1);$p->setMaxFullTries(1);cw_check($p->generate()===true,'single word generates');cw_check(count($p->getWords())===1,'single item');cw_check(strpos($p->getHTML(array('colors'=>0,'fillflag'=>0,'cellflag'=>'')),'crossTable')!==false,'grid output');});
}
foreach(array(false,true) as $staff){
 cw_case('cached_block_'.intval($staff),function()use($staff){
  global $root;$GLOBALS['cw_staff']=$staff;$GLOBALS['cw_cache']=array('<table class="crossTable"></table>',array(array('question'=>'Fixture & clue','word'=>'CAT')));
  $GLOBALS['cw_messages']=array();$map=array('param'=>'fixture');ob_start();try{include $root.'/sources_custom/miniblocks/main_crossword.php';$html=ob_get_contents();}finally{ob_end_clean();}
  cw_check(strpos($html,'Fixture &amp; clue')!==false,'escaped question');cw_check(count($GLOBALS['cw_messages'])===($staff?1:0),'staff hints only');
 });
}
cw_check(!class_exists('PHPCrosswordClient',false),'legacy client not loaded');
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'cases'=>$cases,'baseline'=>$baseline,'diagnostics'=>$failures,'payload_count'=>count($files)),JSON_UNESCAPED_SLASHES)."\n";
if(!$baseline&&count($failures)){exit(1);}
