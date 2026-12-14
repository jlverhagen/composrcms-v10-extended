<?php
if(PHP_SAPI!=='fpm-fcgi'||get_db_site()!=='w15platform'||!addon_installed('testing_platform')||!addon_installed('meta_toolkit')||get_option('site_closed')!=='1')exit('private clone only');
$root=get_file_base().'/_tests';
$case=$_SERVER['W15_CASE'];
if(!in_array($case,['simulated_wildcard_match','xhtml_substr','temporal_format_compatibility'],true))exit('unknown case');
error_reporting(E_ALL);
try{
 require_once $root.'/simpletest/web_tester.php';
 require_once $root.'/simpletest/reporter.php';
 require_once $root.'/cmstest/cms_test_case.php';
 require_once $root.'/tests/unit_tests/'.$case.'.php';
 $class=$case.'_test_set';
 $suite=new $class();
 $reporter=new TextReporter();
 $ok=$suite->run($reporter);
 $counts=[$reporter->getPassCount(),$reporter->getFailCount(),$reporter->getExceptionCount()];
 $ok=$ok&&$counts[0]>0&&!$counts[1]&&!$counts[2]&&get_option('site_closed')==='1';
 echo "\n".($ok?'PASS ':'FAIL ').$case.' '.json_encode($counts)."\n";
}catch(Throwable $e){
 echo "\nFAIL ".$case.' '.get_class($e).' '.$e->getMessage().' '.basename($e->getFile()).':'.$e->getLine()."\n";
}
finally{
 if(get_option('site_closed')!=='1'){
  require_code('config2');
  set_option('site_closed','1',0);
 }
}
