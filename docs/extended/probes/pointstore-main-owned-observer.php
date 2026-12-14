<?php
(function(){
 $checks=array();$cases=0;$ck=function($b,$n)use(&$checks){$checks[$n]=(bool)$b;if(!$b)throw new RuntimeException('Pointstore bridge: '.$n);};$r=array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'scope'=>'Installed discovery (native lazy option initialization recorded separately)/native product catalogue enumeration and missing-ID/guest boundaries, pure synthetic permission-map inputs. No callbacks, payments, orders, grants, fulfillment, mail, providers or lifecycle/security acceptance; no service/DB/source substitutions.');
 try{
  $ck($GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()),'actual_admin');$ck(addon_installed('pointstore_to_main'),'native_installed');$ck(addon_installed('pointstore')&&addon_installed('ecommerce'),'native_dependencies');$ck(get_value('last_password_censor_time')==='2147483647','password_censor_paused');
  foreach(json_decode(file_get_contents(__DIR__.'/expected.json'),true)as$n=>$h)$ck(hash_file('sha256',get_file_base().'/'.$n)===$h,'native_payload_'.$n);
  $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$p=require '/home/composr/w15-pointstore-default-live-20261212/preservation.php';$ck($p['snapshot_keys']===76&&!in_array(false,$p['checks'],true),'full76_before');
  require_code('ecommerce');$counts=array();$id=2147483601;
  foreach(array('custom'=>'pstore_customs','permission'=>'pstore_permissions')as$hook=>$table){require_code('hooks/systems/ecommerce/'.$hook);$class='Hook_ecommerce_'.$hook;$h=new $class();$ck((new ReflectionClass($h))->getFileName()===get_file_base().'/sources_custom/hooks/systems/ecommerce/'.$hook.'.php','native_hook_path_'.$hook);
   $products=$h->get_products();$counts[$hook]=count($products);$ck(is_array($products),'native_product_array_'.$hook);foreach($products as$code=>$product){$ck(strpos($code,strtoupper($hook).'_')===0&&$product[0]===PRODUCT_PURCHASE_WIZARD&&$product[2]==='handle_'.$hook.'_purchase'&&$product[5]===get_option('currency'),'native_product_contract_'.$code);}++$cases;
   $ck($GLOBALS['SITE_DB']->query_select_value_if_there($table,'id',array('id'=>$id))===null,'missing_owned_id_'.$hook);$code=strtoupper($hook).'_'.strval($id);
   $ck($h->is_available($code,$GLOBALS['FORUM_DRIVER']->get_guest_id())===ECOMMERCE_PRODUCT_NO_GUESTS,'native_guest_boundary_'.$hook);++$cases;
   $ck($h->is_available($code,get_member())===ECOMMERCE_PRODUCT_MISSING,'native_missing_boundary_'.$hook);++$cases;
   $ck($h->get_message($code)->evaluate()==='','native_missing_message_'.$hook);++$cases;$ck($h->get_needed_fields()===null,'native_no_fields_'.$hook);++$cases;
   $ck((new ReflectionFunction('handle_'.$hook.'_purchase'))->getNumberOfParameters()===3,'callback_loaded_only_three_parameters_'.$hook);
  }
  $row=array('p_privilege'=>'w15_owned','p_page'=>'w15_owned','p_module'=>'w15_owned','p_category'=>'w15_owned','p_zone'=>'w15_owned');
  foreach(array('member_privileges'=>array('privilege'=>'w15_owned','the_page'=>'w15_owned','module_the_name'=>'w15_owned','category_name'=>'w15_owned','the_value'=>'1'),'member_category_access'=>array('module_the_name'=>'w15_owned','category_name'=>'w15_owned'),'member_page_access'=>array('zone_name'=>'w15_owned','page_name'=>'w15_owned'),'member_zone_access'=>array('zone_name'=>'w15_owned'))as$type=>$want){$ck(get_sales_permission_map($row+array('p_type'=>$type),get_member())===array('member_id'=>get_member())+$want,'pure_synthetic_permission_map_'.$type);++$cases;}
  $ck(get_sales_permission_map($row+array('p_type'=>'w15_unknown'),get_member())===array('member_id'=>get_member()),'pure_unknown_type_not_security');++$cases;
  $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$p=require '/home/composr/w15-pointstore-default-live-20261212/preservation.php';$ck(!in_array(false,$p['checks'],true),'full76_after');$r+=array('checks'=>$checks,'cases'=>$cases,'product_counts'=>$counts,'positive_conversion_configured'=>floatval(get_option('points_per_currency_unit'))>0);
 }catch(Throwable$e){$r+=array('error'=>get_class($e),'message'=>$e->getMessage(),'checks'=>$checks,'cases'=>$cases);}
 $f=__DIR__.'/accept-php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'.json';if(is_file($f))$f.='.'.strval(time());file_put_contents($f,json_encode($r,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));echo '<h1>Owned Pointstore bridge boundaries</h1><pre id="w15-pointstore-result">'.escape_html(json_encode($r)).'</pre>';
 if(!isset($r['error']))echo '<p id="w15-pointstore-summary">Native custom products: '.strval($counts['custom']).'; native permission products: '.strval($counts['permission']).'. Catalogue/boundary checks complete; no purchase or permission grant.</p>';
})();
