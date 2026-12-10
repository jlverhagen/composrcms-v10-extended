<?php
/** Bounded installed demo checks. No payments, callbacks or reminder delivery. */
return (function () use ($w15_phase) {
    $dir = dirname(get_custom_file_base()) . '/w15-classified-ads-live-20261206';
    $path = $dir . '/state.json';
    $state = is_file($path) ? json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR) : array();
    $checks = array();
    $check = function ($ok, $name) use (&$checks) { $checks[$name] = (bool)$ok; if (!$ok) throw new RuntimeException('Classified Ads: ' . $name); };
    $save = function () use (&$state, $path) { file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)); chmod($path, 0600); };
    $db = $GLOBALS['SITE_DB']; $name = 'w15_classified_1206';
    $check(addon_installed('classified_ads') && addon_installed('catalogues') && addon_installed('ecommerce') && get_forum_type() === 'cns', 'native_dependencies');
    $check(get_option('site_closed') === '1', 'site_closed');
    $check(get_value('last_insult_time') === '2147483647', 'bantr_paused');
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
            $access = array('module_the_name'=>$module,'category_name'=>$category,'member_id'=>7,'active_until'=>null);
            if ((int)$db->query_select_value('member_category_access','COUNT(*)',$access) === 0) $db->query_insert('member_category_access',$access);
            unset($GLOBALS['CATEGORY_ACCESS_CACHE'][7][$module . '/' . $category]);
            $check(has_category_access(7,$module,$category), 'owned_access_' . $module);
            $check(!has_category_access($GLOBALS['FORUM_DRIVER']->get_guest_id(),$module,$category), 'guest_denied_' . $module);
        }
        foreach (array('free'=>array(0.0,7),'paid'=>array(5.0,30)) as $k=>$p) if (!isset($state['prices'][$k])) {
            $state['prices'][$k] = $db->query_insert('classifieds_prices',array('c_catalogue_name'=>$name,'c_days'=>$p[1],'c_price'=>$p[0])+insert_lang('c_label','W15 ' . $k . ' café & label',2),true); $save();
        }
        foreach (array('new','active','expired') as $k) if (!isset($state['adverts'][$k])) {
            $state['adverts'][$k] = actual_add_catalogue_entry($state['category'],0,'Owned W15 fixture',0,0,0,array($state['field']=>'W15 ' . $k . ' advert café & title'),time()-3600,7); $save();
        }
        $state['prepared'] = true; $save();
        $check($state['prior'] === $snapshot(), 'preexisting_data_unchanged');
        return array('phase'=>$w15_phase,'php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'fixtures'=>$state);
    }
    $check(!empty($state['prepared']), 'owned_fixtures_prepared');
    $check($state['prior'] === $snapshot(), 'preexisting_data_preserved');
    $old_get = $_GET; $keys = array('MEMBER_CACHED','FORCE_INVISIBLE_GUEST','IS_ACTUALLY_ADMIN','IS_ACTUALLY','USER_THEME_CACHE');
    $old = array(); foreach ($keys as $k) $old[$k] = $GLOBALS[$k] ?? null;
    $reporting = error_reporting(E_ALL);
    set_error_handler(function($n,$s,$f,$l) { if(error_reporting() & $n) throw new ErrorException($s,0,$n,$f,$l); return false; });
    try {
        foreach ($state['adverts'] as $k=>$id) {
            $r = $db->query_select('catalogue_entries',array('*'),array('id'=>$id))[0];
            $check($r['ce_submitter'] === 7 && $r['c_name'] === $name,'owned_advert_' . $k);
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
        $_GET['keep_su']='w15_bankr_1205'; $GLOBALS['MEMBER_CACHED']=null; $GLOBALS['FORCE_INVISIBLE_GUEST']=false; $GLOBALS['USER_THEME_CACHE']=null;
        $check(get_member() === 7,'native_fixture_su'); $_GET['member_id']='7';
        require_once get_custom_file_base() . '/site/pages/modules_custom/classifieds.php';
        $m=new Module_classifieds(); $m->pre_run(); $html=$m->run()->evaluate();
        foreach ($state['adverts'] as $k=>$id) $check(substr_count($html,'W15 ' . $k . ' advert') === 1,'populated_deduplicated_advert_' . $k);
        $check(strpos($html,'café &amp; title') !== false,'advert_title_encoded');
        $check(strpos($html,'purchase') !== false,'native_purchase_links_only');
        require_code('hooks/modules/members/classifieds'); $links=(new Hook_members_classifieds())->run(7);
        $check(count($links) === 1,'native_member_navigation');
        $check(count((new Hook_members_classifieds())->run(8)) === 0,'no_other_member_link');
        $check($state['prior'] === $snapshot(),'preexisting_data_still_preserved');
        $state['runs'][PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION]=array('complete'=>true,'checks'=>count($checks)); $save();
        return array('phase'=>$w15_phase,'php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'fixtures'=>array('catalogue'=>$name,'category'=>$state['category'],'prices'=>$state['prices'],'adverts'=>$state['adverts']),'scope'=>'Native installed MySQL/helpers/Tempcode and owned SU. No transactions, purchase callbacks, external providers, cron notifications or security certification.');
    } finally {
        restore_error_handler(); error_reporting($reporting); $_GET=$old_get; foreach ($old as $k=>$v) $GLOBALS[$k]=$v;
    }
})();
