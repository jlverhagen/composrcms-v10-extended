#!/bin/sh
set -eu
sh nusearch-public-fixture.sh "$1"
cd "$1"
cat > changes <<'ENDPHP'
        if (in_array($phase,['revoke','restore','move','tick','grant','refresh'],true)) {
            require_code('database_search');
            require_code('catalogues');
            require_code('catalogues2');
            require_lang('search');
            require_lang('cns');
            $_GET['keep_has_cron']='1';
            $_GET['keep_composr_fulltext_engine']='1';
            $groups=array_diff($GLOBALS['FORUM_DRIVER']->get_members_groups(3,false),$GLOBALS['FORUM_DRIVER']->get_members_groups(1,false));
            $pid=$db->query_select_value('f_posts','MAX(id)');
            $cid=$db->query_select_value('catalogue_entries','MAX(id)');
            $pt=$db->query_select_value('f_posts','id',['p_cache_forum_id'=>null]);
            $ptTopic=$db->query_select_value('f_posts','p_topic_id',['id'=>$pt]);
            $topic=$db->query_select_value('f_posts','p_topic_id',['id'=>$pid]);
            $forum=$db->query_select_value('f_topics','t_forum_id',['id'=>$topic]);
            $cat=$db->query_select_value('catalogue_entries','cc_id',['id'=>$cid]);
            if (in_array($phase,['revoke','restore','grant'],true)) {
                foreach (['forums'=>$forum,'catalogues_category'=>$cat] as $mod=>$category) {
                    $grant=['group_id'=>reset($groups),'module_the_name'=>$mod,'category_name'=>(string)$category];
                    if ($phase==='revoke') $db->query_delete('group_category_access',$grant);
                    else $db->query_insert('group_category_access',$grant);
                }
            }
            if ($phase==='move') {
                $cat=actual_add_catalogue_category('nufixture','Second','','',null);
                $copy=$db->query_select('f_forums',['*'],['id'=>$forum])[0];
                unset($copy['id']);
                $copy['f_name']='W15 destination';
                $forum=$db->query_insert('f_forums',$copy,true);
                $db->query_update('catalogue_entries',['cc_id'=>$cat,'ce_edit_date'=>null,'ce_add_date'=>1],['id'=>$cid]);
                $db->query_update('f_topics',['t_forum_id'=>$forum],['id'=>$topic]);
                $db->query_update('f_posts',['p_cache_forum_id'=>$forum,'p_time'=>1,'p_last_edit_time'=>null],['p_topic_id'=>$topic]);
                $db->query_update('f_topics',['t_pt_to'=>4],['id'=>$ptTopic]);
                $db->query_update('f_posts',['p_time'=>1,'p_last_edit_time'=>null],['id'=>$pt]);
            }
            if ($phase==='refresh') {
                $db->query_update('f_posts',['p_last_edit_time'=>time()+2],['id'=>$pt]);
            }
            if (in_array($phase,['tick','refresh'],true)) $cron->run();
            $moved=!in_array($phase,['revoke','restore'],true);
            $open=in_array($phase,['restore','grant','refresh'],true);
            $priorForum=$db->query_select_value('f_p_v2_fulltext_index','MIN(i_forum_id)',['i_post_id'=>$pid]);
            $priorCat=$db->query_select_value('ce_v2_fulltext_index','MIN(i_category_id)',['i_catalogue_entry_id'=>$cid]);
            if ($moved) early($priorForum!=$forum && $priorCat!=$cat,'stale location controls');
            $copies=$db->query('SELECT DISTINCT i_for FROM cms_f_pt_v2_fulltext_index WHERE i_post_id='.intval($pt).' ORDER BY i_for');
            early(array_map('intval',array_column($copies,'i_for'))===($phase==='refresh'?[2,4]:[2,3]),'indexed participant controls');
            $checks=0;
            foreach (['cns_posts'=>[$pid,$forum],'catalogue_entries'=>[$cid,$cat],'cns_own_pt'=>[$pt,null]] as $name=>[$id,$category]) {
                require_code('hooks/modules/search/'.$name);
                $hook=object_factory('Hook_search_'.$name);
                $private=$category===null;
                $excluded=$moved?(string)($name==='cns_posts'?$priorForum:$priorCat):'99002';
                foreach ($private?[1,2,3,4]:[2,3] as $viewer) {
                    $GLOBALS['MEMBER_CACHED']=$viewer;
                    foreach ($private?['!']:['!',(string)$category,$excluded] as $under) {
                        $GLOBALS['TOTAL_SEARCH_RESULTS']=0;
                        $rows=$hook->run($private?'elephant':'pineapple',false,'DESC',10,0,false,'','',null,null,'add_date',[],'AND','',$under,false);
                        $want=$private?in_array($viewer,[2,$moved?4:3],true):($under!==$excluded && ($viewer===2 || $open));
                        early(count($rows)===(int)$want && $GLOBALS['TOTAL_SEARCH_RESULTS']==(int)$want,"$name $viewer $under expected ".(int)$want.' got '.count($rows));
                        if ($want) early($rows[0]['data']['id']==$id,'identity');
                        $checks++;
                    }
                }
            }
            echo "checks $checks";
        } else {
ENDPHP
sed -i "s/'create','edit','remove','empty'/'create','edit','revoke','restore','move','tick','grant','refresh'/g" run.py fixture.php
sed -i '/$cron=new/r changes
/global cursor/a\        }
' fixture.php
