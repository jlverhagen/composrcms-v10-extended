#!/bin/sh
# Run from the probes directory, with a new private output directory.
set -eu
umask 077
mkdir "$1"
sed "s/'corrected','repeat'/'full','incremental','limited'/g" nusearch-109-installed.py > "$1/run.py"
cat > "$1/body" <<'ENDPHP'
        $tables=['cns_posts'=>'f_posts','cns_own_pt'=>'f_pposts','catalogue_entries'=>'ce','comcode_pages'=>'cpages'];
        $key='last_composr_fulltext_indexer_v2_time';
        $old='last_composr_fulltext_indexer_time';
        require_code('hooks/systems/cron/composr_fulltext_indexer');
        $cron=new Hook_cron_composr_fulltext_indexer();
        if ($phase==='full') {
            early(get_value_newer_than($key,0,true)===null,'fresh cursor');
            require_code('catalogues2');
            require_code('catalogues');
            actual_add_catalogue('nufixture','Nu','',0,0,'',0);
            $cat=['id'=>actual_add_catalogue_category('nufixture','Nu','','',null)];
            $field=actual_add_catalogue_field('nufixture','Name','','short_text',0,0,1,1);
            actual_add_catalogue_entry($cat['id'],1,'',0,0,0,[$field=>'test elephant'],time(),2);
            $topic=$db->query_select('f_topics',['*'],null,'',1)[0];
            $post=$db->query_select('f_posts',['*'],null,'',1)[0];
            unset($topic['id'],$post['id']);
            $topic['t_pt_from']=2;
            $topic['t_pt_to']=3;
            $topic['t_forum_id']=null;
            $post['p_topic_id']=$db->query_insert('f_topics',$topic,true);
            $post['p_cache_forum_id']=null;
            $post['p_title']='test elephant';
            $db->query_insert('f_posts',$post);
            file_put_contents(__DIR__.'/pages/comcode_custom/EN/nufixture.txt','test elephant');
            set_value($old,'123',true);
            foreach ($tables as $base) {
                $db->query("CREATE TABLE cms_{$base}_fulltext_index (marker int)");
                $db->query("INSERT INTO cms_{$base}_fulltext_index VALUES (123)");
            }
        }
        $stats=fn()=>hash('sha256',serialize($db->query('SELECT * FROM cms_ft_index_commonality ORDER BY id')));
        if ($phase==='limited') {
            set_value($key,'456',true);
            $before=$stats();
            $db->query_delete("cpages_v2_fulltext_index");
            $_GET['limit_subhook']='comcode_pages';
            early(get_param_string('limit_subhook',null)==='comcode_pages','limit');
        }
        $cron->run();
        early(get_value($old,null,true)==='123','legacy cursor');
        foreach ($tables as $hook=>$base) {
            early($db->query_value_if_there("SELECT marker FROM cms_{$base}_fulltext_index")==123,'legacy table');
            $base=["f_pposts"=>"f_pt","f_posts"=>"f_p"][$base]??$base;
            $count=$db->query_value_if_there("SELECT COUNT(*) FROM cms_{$base}_v2_fulltext_index");
            require_code("hooks/modules/search/".$hook);
            $ob=object_factory('Hook_search_'.$hook);
            early(is_array($ob->info(false)),$hook);
            $guest=$ob->info(true,$GLOBALS['FORUM_DRIVER']->get_guest_id());
            if ($hook==='cns_own_pt') early(!is_array($guest),'private guest');
            if ($hook==='cns_own_pt') {
                early(is_array($ob->info(true,2)),'participant');
                $users=$db->query('SELECT DISTINCT i_for FROM cms_f_pt_v2_fulltext_index ORDER BY i_for');
                early(array_map('intval',array_column($users,'i_for'))===[2,3],'participants only');
            }
            if ($hook==='catalogue_entries') early($guest===false,'guest catalogue');
            if ($hook==='cns_posts') early(is_array($guest),'guest forum');
            early($count>0,$base);
            echo "$base=$count/".gettype($guest).' ';
        }
        echo 'stats='.$db->query_value_if_there('SELECT COUNT(*) FROM cms_ft_index_commonality').' ';
        if ($phase==='limited') {
            early($stats()===$before,'limited statistics');
            early(get_value_newer_than($key,0,true)==='456','limited cursor');
        } else early(intval(get_value_newer_than($key,0,true))>456,'global cursor');
ENDPHP
sed -e "s/'corrected','repeat'/'corrected','repeat','full','incremental','limited'/g" \
    -e '/        $original=/i\        if ($phase!=="original") {' \
    -e '/        $original=/r '"$1/body" \
    -e '/        $crc=new/i\        } else { $original=true;' \
    -e '/        echo .hashes/a\        }' nusearch-109-installed.php > "$1/fixture.php"
