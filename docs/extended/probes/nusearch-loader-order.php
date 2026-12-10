<?php
/** Isolated exact Core require_code body with named configuration/safe-mode services; no CMS bootstrap. */
if(PHP_SAPI!=='cli')exit(2);
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$f,$l);return false;});
$FILE_BASE=$argv[1];$SITE_INFO=array();$REQUIRED_CODE=array();define('HHVM',false);
function in_safe_mode(){return false;}function get_option($k){return $k==='minimum_autocomplete_length'?'3':'10';}
$source=file_get_contents($FILE_BASE.'/sources/global.php');$a=strpos($source,'function require_code(');$b=strpos($source,'function php_error_has_happened(',$a);$body=substr($source,$a,$b-$a);$body=substr($body,0,strrpos($body,'/**'));eval($body);
require_code('search');require_code('search');$checks=array(function_exists('non_overridden__init__search'),MINIMUM_AUTOCOMPLETE_LENGTH===3,MAXIMUM_AUTOCOMPLETE_SUGGESTIONS===10,APPEARANCE_CONTEXT_body===3,$REQUIRED_CODE['search']===true);
if(in_array(false,$checks,true))throw new RuntimeException('Loader contract failed');echo json_encode(array('php'=>PHP_VERSION,'checks'=>count($checks),'actual_core_loader'=>true,'cms_bootstrap'=>false))."\n";
