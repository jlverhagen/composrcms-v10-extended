<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['classified_ads','custom_ratings','session','prepare','ads','ratings','again','repeat'],true)) exit('isolation');
$probe = new mysqli('localhost','fixture','','fresh');
if ($probe->query('SELECT @@datadir,@@skip_networking')->fetch_row() !== [$dir.'/db/','1']) exit('database');
$probe->close();
chdir(__DIR__);
$FILE_BASE = __DIR__;
$RELATIVE_PATH = '';
$EXTERNAL_CALL = true;
ob_start();
require __DIR__.'/sources/global.php';
$db = $GLOBALS['SITE_DB'];
foreach ([$db,$GLOBALS['FORUM_DB']] as $conn) {
    $info = $conn->query('SELECT DATABASE() AS dbname, @@datadir AS basepath')[0];
    if ($info['dbname'] !== 'fresh' || $info['basepath'] !== $dir.'/db/' || $conn->get_table_prefix() !== 'cms_') exit('database');
}


function early($ok,$label) {
    if (!$ok) throw new RuntimeException($label);
}
error_reporting(E_ALL);
set_error_handler(static function ($n,$s,$f,$l) {
    if (error_reporting() & $n) throw new ErrorException($s,0,$n,$f,$l);
    return false;
});
try {
    require_code('failure');
    set_throw_errors();
    require_code('notifications');
    $GLOBALS['NOTIFICATIONS_ON'] = false;
    early(get_option('site_closed')==='1','closed');
    foreach (['files','files2','abstract_file_manager','addons','addons2'] as $code) require_code($code);
    require_lang('addons');
    $registered = fn($id) => $db->query_select_value_if_there('addons','addon_name',['addon_name'=>$id]);
    if (!in_array($phase,['session','prepare','ads','ratings','again','repeat'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['classified_ads','custom_ratings'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }




        if ($phase==='session') {
            foreach (['users_inactive_occasionals','cns_members','cns_members_action','cns_members_action2'] as $code) require_code($code);
            $member=cns_make_member('W15Seller',bin2hex(random_bytes(20)),'seller@example.invalid',[],null,null,null,[],allow_emails:0,allow_emails_from_staff:0);
            create_session($member,1);
        } else {
            $member=$db->query_select_value('f_members','id',['m_username'=>'W15Seller']);
            early(get_member()===$member,'seller');
            $path=$dir.'/'.(in_array($phase,['ratings','repeat'])?'ratings':'ads').'.json';
            $w15_phase=$phase;
            $state = is_file($path) ? json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR) : array();
            $checks = array();
            $check = function ($ok, $name) use (&$checks) { $checks[$name] = (bool)$ok; if (!$ok) throw new RuntimeException('Classified Ads: ' . $name); };
            $save = function () use (&$state, $path) { file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)); chmod($path, 0600); };
            $db = $GLOBALS['SITE_DB']; $name = 'w15_classified_1206';
            $check(addon_installed('classified_ads') && addon_installed('catalogues') && addon_installed('ecommerce') && get_forum_type() === 'cns', 'native_dependencies');
            if (in_array($phase,['ratings','repeat'])) {
                $prefix='w15_cr_109_';
                require_code('feedback');$rf=new ReflectionFunction('init__feedback');$check($rf->getFileName()===get_custom_file_base().'/sources_custom/feedback.php','actual_override_loaded');$check(function_exists('non_overridden__init__feedback'),'stock_initializer_chained');
                $check($GLOBALS['RATINGS_STRUCTURE']===array(),'loader_reset_ratings_140');$check($GLOBALS['REVIEWS_STRUCTURE']===array(),'loader_reset_reviews_140');
                $snapshot=function()use($db,$prefix){$rows=array();foreach($db->query_select('rating',array('*'))as$r)if(strpos($r['rating_for_id'],$prefix)!==0)$rows[]=serialize($r);sort($rows);return hash('sha256',serialize($rows));};
                if(!isset($state['prior_ratings'])){$state['prior_ratings']=$snapshot();$save();}
                foreach(array('images','news','catalogues')as$type){$id=$prefix.$type.'_populated';if(!isset($state['seeded'][$type])){$check((int)$db->query_select_value('rating','COUNT(*)',array('rating_for_type'=>$type,'rating_for_id'=>$id))===0,'new_owned_rating_'.$type);$db->query_insert('rating',array('rating_for_type'=>$type,'rating_for_id'=>$id,'rating_member'=>$member,'rating_ip'=>'','rating_time'=>time(),'rating'=>8));$state['seeded'][$type]=$id;$save();}}
                $check($state['prior_ratings']===$snapshot(),'unrelated_ratings_before');
                $stock=get_rating_simple_array(get_base_url(),'W15 default loader','images',$prefix.'empty_stock',null);$check(count($stock['ALL_RATING_CRITERIA'])===1,'default_fallback_single_criterion');$check($stock['RATING_FORM']->evaluate()==='','native_null_template_default');
                $saved_ratings=$GLOBALS['RATINGS_STRUCTURE'];$saved_reviews=$GLOBALS['REVIEWS_STRUCTURE'];
                // Test-only request-local configuration matching the packaged demo. This does not fix #140.
                $GLOBALS['RATINGS_STRUCTURE']=array('catalogues__links'=>array(RATING_TYPE_like_dislike,array(''=>'')),'images'=>array(RATING_TYPE_star_choice,array(''=>'General','scenery'=>'Scenery','quality'=>'Quality','art'=>'Artiness')));
                $GLOBALS['REVIEWS_STRUCTURE']=array('news'=>array('Informative','Insightful'));$cases=0;
                try{
                    foreach(array('catalogues__links'=>'catalogues','images'=>'images','news'=>'news')as$content=>$real){foreach(array(false,true)as$pop){$id=$prefix.$real.($pop?'_populated':'_empty');foreach(array(null,'RATING_FORM','RATING_INLINE_STATIC')as$i=>$tpl){
                        $GLOBALS['RATING_DETAILS_CACHE']=array();$ret=get_rating_simple_array(get_base_url(),'Owned fixture café',$content,$id,$tpl);$label=$content.'_'.intval($pop).'_'.$i;
                        $check(is_array($ret),'native_array_'.$label);$html=$ret['RATING_FORM']->evaluate();$check(is_string($html),'native_template_'.$label);$check($ret['HAS_RATINGS']===$pop,'native_sql_populated_'.$label);$check(count($ret['ALL_RATING_CRITERIA'])===($content==='images'?4:1),'request_config_criteria_'.$label);
                        if($tpl===null)$check($html==='','native_null_template_'.$label);
                        $again=get_rating_simple_array(get_base_url(),'Owned fixture café',$content,$id,$tpl);$check($again['RATING_FORM']->evaluate()===$html,'warm_cache_'.$label);$cases++;
                    }}}
                    $GLOBALS['RATING_DETAILS_CACHE']=array();$display=display_rating(get_base_url(),'Owned fixture café','images',$state['seeded']['images'],'RATING_INLINE_STATIC')->evaluate();
                    $check(strpos($display,'Scenery')!==false&&strpos($display,'Quality')!==false&&strpos($display,'Artiness')!==false,'native_configured_static_labels');
                    $check(stripos($display,'<form')===false,'static_preview_no_submission_form');
                }finally{$GLOBALS['RATINGS_STRUCTURE']=$saved_ratings;$GLOBALS['REVIEWS_STRUCTURE']=$saved_reviews;$GLOBALS['RATING_DETAILS_CACHE']=array();}
                $check($GLOBALS['RATINGS_STRUCTURE']===array()&&$GLOBALS['REVIEWS_STRUCTURE']===array(),'request_config_restored');$check($state['prior_ratings']===$snapshot(),'unrelated_ratings_after');
                foreach($state['seeded']as$type=>$id){$row=$db->query_select('rating',array('*'),array('rating_for_type'=>$type,'rating_for_id'=>$id));$check(count($row)===1&&$row[0]['rating_member']===$member&&$row[0]['rating']===8,'owned_rating_preserved_'.$type);}
                early($cases===18,'matrix');
            } else {
            require_code('catalogues2'); require_code('classifieds'); require_code('ecommerce'); require_code('form_templates'); require_lang('classifieds');
            $snapshot = function () use ($db, $name) {
                $entries = array(); foreach ($db->query_select('catalogue_entries', array('*'), null, 'ORDER BY id') as $r) if ($r['c_name'] !== $name) $entries[] = $r;
                $prices = array(); foreach ($db->query_select('classifieds_prices', array('*'), null, 'ORDER BY id') as $r) if ($r['c_catalogue_name'] !== $name) $prices[] = $r;
                return array('entries' => hash('sha256', json_encode($entries)), 'prices' => hash('sha256', json_encode($prices)), 'transactions' => hash('sha256', json_encode($db->query_select('transactions', array('*'), null, 'ORDER BY id'))));
            };
            if ($w15_phase === 'prepare') {
                if (!isset($state['prior'])) { $state['prior'] = $snapshot(); $save(); }
                if (!isset($state['catalogue'])) {
                    $check($db->query_select_value_if_there('catalogues', 'c_name', array('c_name'=>$name)) === null, 'unique_catalogue');
                    actual_add_catalogue($name, 'W15 Classified Ads retained fixture', 'Private compatibility fixture.', 0, 0, 'Owned W15 audit only', 0);
                    $state['catalogue'] = $name; $save();
                }
                if (!isset($state['field'])) { $state['field'] = actual_add_catalogue_field($name, 'Fixture advert title', '', 'short_text', 0, 0, 1, 0, '', 1); $save(); }
                if (!isset($state['category'])) { $state['category'] = actual_add_catalogue_category($name, 'W15 private adverts', '', 'Owned W15 audit only', null); $save(); }
                foreach (array('catalogues_catalogue'=>$name,'catalogues_category'=>strval($state['category'])) as $module=>$category) {
                    $access = array('module_the_name'=>$module,'category_name'=>$category,'member_id'=>$member,'active_until'=>null);
                    if ((int)$db->query_select_value('member_category_access','COUNT(*)',$access) === 0) $db->query_insert('member_category_access',$access);
                    unset($GLOBALS['CATEGORY_ACCESS_CACHE'][$member][$module . '/' . $category]);
                    $check(has_category_access($member,$module,$category), 'owned_access_' . $module);
                    $check(!has_category_access($GLOBALS['FORUM_DRIVER']->get_guest_id(),$module,$category), 'guest_denied_' . $module);
                }
                foreach (array('free'=>array(0.0,7),'paid'=>array(5.0,30)) as $k=>$p) if (!isset($state['prices'][$k])) {
                    $state['prices'][$k] = $db->query_insert('classifieds_prices',array('c_catalogue_name'=>$name,'c_days'=>$p[1],'c_price'=>$p[0])+insert_lang('c_label','W15 ' . $k . ' café & label',2),true); $save();
                }
                foreach (array('new','active','expired') as $k) if (!isset($state['adverts'][$k])) {
                    $state['adverts'][$k] = actual_add_catalogue_entry($state['category'],0,'Owned W15 fixture',0,0,0,array($state['field']=>'W15 ' . $k . ' advert café & title'),time()-3600,$member); $save();
                }
                $state['prepared'] = true; $save();
                $check($state['prior'] === $snapshot(), 'preexisting_data_unchanged');
            } else {
            $check(!empty($state['prepared']), 'owned_fixtures_prepared');
            $check($state['prior'] === $snapshot(), 'preexisting_data_preserved');
                foreach ($state['adverts'] as $k=>$id) {
                    $r = $db->query_select('catalogue_entries',array('*'),array('id'=>$id))[0];
                    $check($r['ce_submitter'] === $member && $r['c_name'] === $name,'owned_advert_' . $k);
                    $expiry = $k === 'new' ? $r['ce_add_date'] : ($k === 'active' ? time()+86400*10 : time()-86400*3);
                    $db->query_update('catalogue_entries',array('ce_last_moved'=>$expiry,'ce_validated'=>$k === 'new' ? 0 : 1),array('id'=>$id),'',1);
                }
                $row=$db->query_select('catalogue_entries',array('*'),array('id'=>$state['adverts']['new']))[0];
                initialise_classified_listing($row);
                $check($row['ce_last_moved'] === $row['ce_add_date']+7*86400,'native_free_period');
                $check($db->query_select_value('catalogue_entries','ce_last_moved',array('id'=>$row['id'])) === $row['ce_last_moved'],'native_free_period_persisted');
                require_code('hooks/systems/ecommerce/classifieds'); $hook = new Hook_ecommerce_classifieds();
                $products=$hook->get_products(); $paid='CLASSIFIEDS_ADVERT_' . $state['prices']['paid'];
                $check(isset($products[$paid]) && $products[$paid][1] === '5.00','native_paid_product');
                $check(!isset($products['CLASSIFIEDS_ADVERT_' . $state['prices']['free']]),'free_not_a_paid_product');
                $_GET['id']=strval($row['id']);
                $check($hook->set_needed_fields($paid) === strval($row['id']),'native_identifier_validation');
                $input=$hook->get_identifier_manual_field_inputter($paid)->evaluate();
                $check(strpos($input,'W15 new advert') !== false && strpos($input,'W15 active advert') !== false,'native_identifier_choices');
                $check(substr_count($input,'W15 new advert') === 1,'identifier_sql_grouping');
                unset($_GET['id']);
                $check($hook->set_needed_fields($paid) === '', 'missing_identifier_empty');
                foreach (array('0','1') as $free) {
                    $map=array('param'=>$name,'show_free'=>$free); ob_start(); require get_custom_file_base() . '/sources_custom/miniblocks/main_classifieds_prices.php'; $html=ob_get_clean();
                    $check(strpos($html,'W15 paid café &amp; label') !== false,'native_paid_price_' . $free);
                    $check((strpos($html,'W15 free café &amp; label') !== false) === ($free==='1'),'native_free_price_filter_' . $free);
                }
                $_GET['member_id']=strval($member);
                require_once get_custom_file_base() . '/site/pages/modules_custom/classifieds.php';
                $m=new Module_classifieds(); $m->pre_run(); $html=$m->run()->evaluate();
                foreach ($state['adverts'] as $k=>$id) $check(substr_count($html,'W15 ' . $k . ' advert') === 1,'populated_deduplicated_advert_' . $k);
                $check(strpos($html,'café &amp; title') !== false,'advert_title_encoded');
                $check(strpos($html,'purchase') !== false,'native_purchase_links_only');
                require_code('hooks/modules/members/classifieds'); $links=(new Hook_members_classifieds())->run($member);
                $check(count($links) === 1,'native_member_navigation');
                $check($state['prior'] === $snapshot(),'preexisting_data_still_preserved');
                }
            }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
