from pathlib import Path
import sys
src=Path(sys.argv[1])
out=Path(sys.argv[2])
phases="'configure','blank','wrong','unicode','correct','repeat'"
fixture=(src/'w15-early-fixture.php').read_text().replace("'cold','warm'],true)) exit", "'cold','warm',"+phases+"],true)) exit")
fixture=fixture.replace("    if (!in_array($phase,['cold','warm'])) {", """    if (in_array($phase,['configure','blank','wrong','unicode','correct','repeat'],true)) {
        require_code('cns_members');
        require_code('cns_members_action');
        require_code('cns_members_action2');
        require_code('hooks/systems/cns_implicit_usergroups/antispam_question');
        $admin=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        $question='What is Composr a kind of?';
        $answers=['blank'=>'','wrong'=>'Other','unicode'=>'Café','correct'=>'Content Management System','repeat'=>'Content Management System'];
        if ($phase==='configure') {
            $id=cns_make_custom_field($question,0,'Private fixture','Other|Café|Content Management System',0,0,0,0,'list',1,0,0,null,'',1,'widget=radio');
            early(is_int($id),'field');
            cns_set_custom_field($admin,$id,'');
            cns_set_custom_field($GLOBALS['FORUM_DRIVER']->get_guest_id(),$id,'');
        } else {
            $id=$db->query_select_value('f_custom_fields','id',[$db->translate_field_ref('cf_name')=>$question]);
            $field='field_'.$id;
            early(cns_get_custom_field_mappings($admin)[$field]===$answers[$phase],'stored '.$phase);
            $hook=new Hook_implicit_usergroups_antispam_question();
            $group=$hook->get_bound_group_ids()[0];
            $expected=in_array($phase,['wrong','unicode'],true);
            $exclusive=null;
            early($hook->is_member_within($admin,$group,$exclusive)===$expected && $exclusive===true,'member');
            early($hook->get_member_list_count($group)===intval($expected),'count');
            early(array_keys($hook->get_member_list($group,1,0))===($expected?[$admin]:[]),'list');
            early($hook->get_member_list($group,1,1)===[],'offset');
            $next=['blank'=>'wrong','wrong'=>'unicode','unicode'=>'correct'];
            if (isset($next[$phase])) cns_set_custom_field($admin,$id,$answers[$next[$phase]]);
        }
    } elseif (!in_array($phase,['cold','warm'])) {""")
driver=(src/'w15-early-run.py').read_text().replace('3a366e16d4a4135397382c19ba9d2cc81bb28b4f1fa1e3a68263bc0992ba8303','3324479ba4aec40f133d4e8b0f4689674f9584d8a8229b778b116c8324280e4f').replace("['cold','warm']", "['cold','warm',"+phases+"]")
assert phases in driver and phases in fixture and 'stored ' in fixture
for n,v in [('fixture.php',fixture),('run.py',driver)]:
    with (out/n).open('x') as f:
        f.write(v)
base=out
for group,py,php in [('pair31','w15-pair-run','w15-pair-fixture'),
                     ('bill31','billboard-composer-run','billboard-composer-fixture'),
                     ('render31','slider-geshi-installed','slider-geshi-installed'),
                     ('social31','social-installed','social-installed')]:
    out=base/group
    out.mkdir(mode=0o700)
    driver=(src/(py+'.py')).read_text().replace('3a366e16d4a4135397382c19ba9d2cc81bb28b4f1fa1e3a68263bc0992ba8303','3324479ba4aec40f133d4e8b0f4689674f9584d8a8229b778b116c8324280e4f')
    fixture=(src/(php+'.php')).read_text()
    if group=='pair31':
        driver=driver.replace("('addon_publish','alternate_emoticons')","('alternate_emoticons',)")
        fixture=fixture[:fixture.index("        require_code('addon_publish');")]+"""        require_code('hooks/systems/addon_registry/alternate_emoticons');
        $hook=new Hook_addon_registry_alternate_emoticons();
        early(str_contains($hook->get_author(),'Philip Withnall') && $hook->get_description()!=='','metadata');
"""+fixture[fixture.index("        require_code('themes');"):]
        fixture=fixture.replace("'addon_publish',","")
    assert 'addon_publish' not in driver+fixture and '3324479ba' in driver
    (out/'run.py').write_text(driver)
    (out/'fixture.php').write_text(fixture)
