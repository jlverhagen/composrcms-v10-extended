<?php
/** CLI-only direct-source hook/registry check; get_file_base points to audited checkout. */
if (PHP_SAPI !== 'cli') { exit(2); }
error_reporting(E_ALL);
set_error_handler(function ($n,$s,$f,$l) { if (error_reporting() & $n) { throw new ErrorException($s,0,$n,$f,$l); } return false; });
$root=$argv[1]??dirname(__DIR__,3);
function get_file_base() { global $root; return $root; }
function cms_version_number() { return 10.0; }
$checks=0;
function flip_check($ok,$label) { global $checks; if (!$ok) { throw new RuntimeException($label); } $checks++; }
require $root.'/sources_custom/hooks/systems/addon_registry/comcode_flip_tag.php';
require $root.'/sources_custom/hooks/systems/comcode/flip.php';
$r=new Hook_addon_registry_comcode_flip_tag();
flip_check(count($r->get_file_list())===5,'five payloads');
foreach ($r->get_file_list() as $file) { flip_check(is_file($root.'/'.$file),'payload exists'); }
flip_check($r->get_version()===10.0,'version');
flip_check($r->get_chmod_array()===array() && $r->get_chmod_array(true)===array(),'permissions');
flip_check($r->get_dependencies()===array('requires'=>array('JavaScript enabled'),'recommends'=>array(),'conflicts_with'=>array()),'dependencies');
foreach (array('get_category','get_author','get_licence','get_description','get_default_icon') as $method) { flip_check(is_string($r->$method()) && $r->$method()!=='','metadata'); }
flip_check($r->get_applicable_tutorials()===array() && $r->get_copyright_attribution()===array('Luca Manno'),'attribution');
$h=new Hook_comcode_flip();
for ($i=0;$i<3;$i++) {
 $tag=$h->get_tag();
 flip_check(count($tag)===9,'tag fields');
 flip_check($tag['tag_tag']==='flip' && $tag['tag_title']==='Flip','identity');
 flip_check($tag['tag_example']==='[flip="Back"]Front[/flip]','example');
 flip_check($tag['tag_parameters']==='param,final_color=DDDDDD,speed=1000','defaults');
 flip_check($tag['tag_block_tag']===0 && $tag['tag_textual_tag']===1 && $tag['tag_dangerous_tag']===0,'flags');
 flip_check($tag['tag_replace']===file_get_contents($root.'/themes/default/templates_custom/COMCODE_FLIP.tpl'),'unchanged template bytes');
}
foreach (array('jquery','jquery_ui') as $asset) { flip_check(is_file($root.'/themes/default/javascript/'.$asset.'.js'),'bundled asset '.$asset); }
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'hook_reads'=>3,'payloads'=>5,'diagnostics'=>array()),JSON_UNESCAPED_SLASHES)."\n";
