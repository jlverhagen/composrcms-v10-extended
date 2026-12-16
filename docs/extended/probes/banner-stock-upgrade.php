<?php
// Disposable blocks30 clone only. Use the guarded Top Posters bootstrap,
// stage the candidate main_buttons.php in the private parent and GNU.gif at its package path.
if (!isset($dir) || __DIR__ !== $dir || !str_starts_with(basename($dir),'follow80-') || PHP_SAPI !== 'fpm-fcgi' || get_option('site_closed') !== '1' || ini_get('mysqli.default_socket') !== $dir.'/db.sock') exit('isolation');
$db=$GLOBALS['SITE_DB'];
if ($db->query('SELECT @@datadir AS data_path')[0]['data_path'] !== $dir.'/db/' || $db->get_table_prefix()!=='cms_') exit('database');
require $dir.'/main_buttons.php';
$db->query('CREATE TEMPORARY TABLE banner_schema LIKE cms_banners');
$db->query('CREATE TEMPORARY TABLE cms_banners LIKE banner_schema');
$stock=['name'=>'gnu','b_type'=>'buttons','img_url'=>'data_custom/images/causes/gnu.gif','site_url'=>'http://www.gnu.org/','b_title_text'=>'GNU','submitter'=>$GLOBALS['FORUM_DRIVER']->get_guest_id(),'validated'=>1,'edit_date'=>null,'expiry_date'=>null,'b_direct_code'=>'','notes'=>'','the_type'=>0,'importance_modulus'=>3,'campaign_remaining'=>0,'hits_to'=>17,'hits_from'=>0,'views_to'=>0,'views_from'=>0,'add_date'=>time()];
$stock+=insert_lang_comcode('caption','GNU',2);
$db->query_insert('banners',$stock);
$read=fn()=>$db->query_select('banners',['*'],['name'=>'gnu'])[0];
$b=new Block_main_buttons();
$start=$read();
$db->query_update('banners',['validated'=>0],['name'=>'gnu']);
$b->install(2);
if ($read()['img_url']!==$start['img_url']) exit("FAIL custom\n");
$db->query_update('banners',['validated'=>1],['name'=>'gnu']);
$b->install(2);
$b->install(2);
$start['img_url']='data_custom/images/causes/GNU.gif';
if ($read()!==$start) exit("FAIL ".implode(',',array_keys(array_diff_assoc($start,$read())))."\n");
if (ob_get_clean()!=='') exit("FAIL diagnostics\n");
echo "DONE staff ".PHP_VERSION."\n";
