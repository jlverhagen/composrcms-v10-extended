<?php
/** Actual addon, native UTF-8/PCRE/tables; named loader/charset adapters, no CMS bootstrap. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root=$argv[1]; $mode=isset($argv[3])?$argv[3]:'fallback'; $checks=0; $cases=0; $failures=array(); $entries=0;
error_reporting(E_ALL);
set_error_handler(function($n,$s,$f,$l){ if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false; });
function ck($v,$s){ ++$GLOBALS['checks']; if(!$v){throw new RuntimeException($s);} }
function tc($s,$f){ ++$GLOBALS['cases']; try{$f();}catch(Throwable $e){$GLOBALS['failures'][]=array('case'=>$s,'error'=>get_class($e).': '.$e->getMessage());} }
function require_code($s){ require_once $GLOBALS['root'].'/sources_custom/'.$s.'.php'; if($s==='transliteration'){init__transliteration();} }
function get_charset(){return $GLOBALS['charset'];}
function utf8_fixture($n){if($n<128){return chr($n);}if($n<2048){return chr(192|($n>>6)).chr(128|($n&63));}if($n<65536){return chr(224|($n>>12)).chr(128|(($n>>6)&63)).chr(128|($n&63));}return chr(240|($n>>18)).chr(128|(($n>>12)&63)).chr(128|(($n>>6)&63)).chr(128|($n&63));}
ck(!extension_loaded('intl'),'fixture image has no intl');
if($mode==='existing'){eval('function transliterator_transliterate($rule,$text){return "existing:".$rule.":".$text;}');}
require $root.'/sources_custom/hooks/systems/startup/transliteration.php';
require $root.'/sources_custom/hooks/systems/addon_registry/transliteration.php';
$hook=new Hook_startup_transliteration(); $hook->run(); $hook->run(); init__transliteration();
$cs=file_get_contents($root.'/sources/character_sets.php');$start=strpos($cs,'function transliterate_string(');$end=strpos($cs,"\n/**",$start);eval(substr($cs,$start,$end-$start));$charset='utf-8';
if($mode==='existing'){
 tc('pre-existing function preserved',function(){ck(transliterate_string('AbC')==='existing:Any-Latin; Latin-ASCII; Lower():AbC','actual Core rule call, synthetic pre-existing function');ck(!class_exists('BehatTransliterator',false),'vendor not loaded');});
}else{
 tc('registry',function()use($root){$p=(new Hook_addon_registry_transliteration())->get_file_list();$expected=in_array('sources_custom/Transliterator/NOTICE.txt',$p,true) ? 183 : 179;ck(count($p)===$expected&&count(array_unique($p))===$expected,'unique payload count');foreach($p as$f){ck(is_file($root.'/'.$f),'payload exists');}});
 foreach(array('','ASCII','a'.chr(0).'b',"line\nend")as$i=>$s){tc('ASCII '.$i,function()use($s){ck(BehatTransliterator::validUtf8($s),'ASCII valid');ck(transliterator_transliterate('ignored',$s)===$s,'ASCII preserved');});}
 foreach(array("\xc2","\xe2","\xe2\x82","\xf0","\xf0\x9f","\xf0\x9f\x98","\xf8","\xfc","ok\xe2\x82","\xff","\x80","\xc0\x80","\xed\xa0\x80","\xf4\x90\x80\x80","\xe2A")as$i=>$s){
  tc('invalid validation '.$i,function()use($s){ck(preg_match('//u',$s)===false,'native PCRE rejects fixture');ck(BehatTransliterator::validUtf8($s)===false,'invalid/truncated UTF-8 rejected');});
  tc('invalid byte preservation '.$i,function()use($s){ck(transliterator_transliterate('ignored',$s)===$s,'invalid input preserved instead of empty conversion');});
 }
 tc('all stored bank entries',function()use($root){$UTF8_TO_ASCII=array();$banks=glob($root.'/sources_custom/Transliterator/data/*.php');ck(count($banks)===175,'all banks');foreach($banks as$p){include $p;}foreach($UTF8_TO_ASCII as$bank=>$rows){foreach($rows as$low=>$expected){$n=($bank<<8)+$low;if($n<128||($n>=0xd800&&$n<=0xdfff)||$n>0x10ffff){continue;}$s=utf8_fixture($n);ck(preg_match('//u',$s)===1&&BehatTransliterator::validUtf8($s),'valid stored codepoint');ck(BehatTransliterator::transliterate($s)===$expected,'table mapping '.$n);++$GLOBALS['entries'];}}});
 foreach(array(0x80,0x7ff,0x800,0xd7ff,0xe000,0xffff,0x10000,0x10ffff)as$n){tc('valid boundary '.$n,function()use($n){$s=utf8_fixture($n);ck(preg_match('//u',$s)===1&&BehatTransliterator::validUtf8($s),'Unicode scalar boundary');ck(is_string(BehatTransliterator::transliterate($s)),'valid output type');});}
 tc('missing bank and custom replacement',function(){ck(BehatTransliterator::transliterate("\xf0\x9f\x98\x80")==='?','missing emoji bank');ck(BehatTransliterator::utf8ToAscii("\xf0\x9f\x98\x80",'[unknown]')==='[unknown]','caller replacement');});
 tc('Core caller and charset bypass',function(){ck(transliterate_string('CAFÉ')==='CAFE','actual Core caller, legacy case preserved');$GLOBALS['charset']='iso-8859-1';ck(transliterate_string('CAFÉ')==='CAFÉ','non UTF-8 untouched');$GLOBALS['charset']='utf-8';});
}
echo json_encode(array('php'=>PHP_VERSION,'mode'=>$mode,'assertions'=>$checks,'cases'=>$cases,'bank_entries'=>$entries,'failures'=>$failures,'limits'=>'Actual addon registry/startup/wrapper/vendor/tables and extracted Core transliterate_string. Native PHP/PCRE/string only; named loader/charset adapters, synthetic pre-existing function (not real intl). No CMS bootstrap/install/FPM/browser/URL persistence/collision/migration/ICU equivalence/security or linguistic accuracy acceptance. Stored mappings and ignored rule contract preserved; provenance/rule/URL lifecycle follow-up #223.'),JSON_PRETTY_PRINT)."\n";
exit(count($failures)?1:0);
