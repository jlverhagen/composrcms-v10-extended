<?php
use Extended\InboundMembers\Review;

class Module_admin_inbound_members
{
    public const EXPLICIT_INSTALL_ONLY = true;

    public function info()
    {
        return ['author'=>'Extended','organisation'=>'Extended','hacked_by'=>null,'hack_version'=>null,
            'version'=>2,'update_require_upgrade'=>true,'locked'=>false];
    }

    public function install($upgrade_from = null, $upgrade_from_hack = null, $upgrade_from_version = null)
    {
        $db = $GLOBALS['SITE_DB'];
        if (!$db->table_exists('inbound_reviews', true)) {
            $db->create_table('inbound_reviews', [
                'ir_id'=>'*ID_TEXT','ir_member'=>'MEMBER','ir_joined'=>'TIME','ir_group'=>'GROUP',
                'ir_source'=>'SHORT_TEXT','ir_external'=>'SHORT_TEXT','ir_revision'=>'INTEGER',
                'ir_before'=>'SHORT_TEXT','ir_new'=>'SHORT_TEXT','ir_state'=>'ID_TEXT',
                'ir_creator'=>'MEMBER','ir_created'=>'TIME','ir_actor'=>'?MEMBER','ir_decided'=>'?TIME',
                'ir_undo_by'=>'?MEMBER','ir_undo_at'=>'?TIME',
            ]);
            $db->create_index('inbound_reviews', 'member_revision', ['ir_member','ir_revision']);
        }
        foreach (['ir_observed'=>'?SHORT_TEXT','ir_interrupted'=>'?ID_TEXT','ir_resolver'=>'?MEMBER','ir_resolved'=>'?TIME'] as $field=>$type) {
            $actual = $db->query_select_value_if_there('db_meta','m_type',['m_table'=>'inbound_reviews','m_name'=>$field]);
            if ($actual === null) {
                $db->add_table_field('inbound_reviews', $field, $type);
            } elseif ($actual !== $type) {
                throw new RuntimeException('Unexpected inbound review schema. Preserve existing fields and inspect before upgrading.');
            }
        }
    }

    public function uninstall()
    {
        // Preserve review history and unresolved claims. No member changes.
    }

    public function run()
    {
        $GLOBALS['STATIC_CACHE_ENABLED'] = false;
        if (!headers_sent()) {
            header('Cache-Control: private, no-store');
        }
        require_once get_file_base() . '/sources_custom/inbound_members.php';
        require_code('csrf_filter');
        $db = $GLOBALS['SITE_DB'];
        if (!Review::allowed() || !csrf_filter_active() || !$db->table_exists('inbound_reviews')) {
            return make_string_tempcode('Inbound review unavailable.');
        }
        $notice = '';
        try {
            [$source] = Review::configuration();
        } catch (DomainException $e) {
            return make_string_tempcode(escape_html($e->getMessage()));
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ir_action'])) {
            $token = post_param_string('csrf_token', '');
            $issued = $db->query_select_value_if_there('post_tokens','generation_time', [
                'token'=>$token, 'member_id'=>get_member(), 'session_id'=>get_session_id(),
            ]);
            if ($token === '' || $issued === null || $issued < time()-1800) {
                return make_string_tempcode('Reload the review before continuing.');
            }
            check_csrf_token($token);
            try {
                $action = post_param_string('ir_action');
                if ($action === 'preview') {
                    $counts = Review::preview(post_param_string('ir_snapshot', ''));
                    $notice = 'No member changes. ';
                    foreach ($counts as $label=>$count) {
                        $notice .= ucfirst($label).' '.$count.'. ';
                    }
                } else {
                    $state = Review::decide(post_param_string('ir_ticket',''), $action,
                        post_param_string('ir_confirm','') === 'yes', post_param_string('ir_observed',''));
                    $notice = 'Review result: '.$state.'.';
                }
            } catch (DomainException $e) {
                $notice = $e->getMessage();
            }
        }
        $hidden = '<input type="hidden" name="csrf_token" value="'.escape_html(generate_csrf_token()).'" />';
        $html = '<h2>Inbound member review</h2><p role="status">'.escape_html($notice).'</p>'
            .'<p>Source <strong>'.escape_html($source).'</strong>. Only existing linked members can receive a time zone update. Review each change within 30 minutes.</p>'
            .'<form method="post">'.$hidden.'<label>Snapshot<br /><textarea name="ir_snapshot" required="required" rows="6" cols="60" maxlength="16384"></textarea></label>'
            .'<p>First line: source|revision|row count. Then one external ID|time zone per line. Use a new revision for each snapshot.</p>'
            .'<button name="ir_action" value="preview">Preview only</button></form>'
            .'<h3>Review history</h3><p>Only the latest revision for each account can be applied or reversed. Leave interrupted or uncertain decisions on hold for reconciliation.</p>';
        $start = max(0, get_param_integer('ir_start',0));
        $rows = $db->query_select('inbound_reviews',['*'],null,'ORDER BY ir_created DESC,ir_id DESC',26,$start);
        foreach (array_slice($rows,0,25) as $r) {
            $html .= '<fieldset><legend>Member #'.intval($r['ir_member']).' &middot; '.escape_html($r['ir_state']).'</legend>'
                .'<p>'.escape_html($r['ir_source']).' / '.escape_html($r['ir_external']).' &middot; revision '.intval($r['ir_revision'])
                .' &middot; account created '.gmdate('Y-m-d H:i:s',$r['ir_joined']).' UTC</p>'
                .'<p>Original time zone <strong>'.escape_html($r['ir_before']).'</strong> &rarr; proposed <strong>'.escape_html($r['ir_new']).'</strong></p>';
            foreach (['Preview'=>['ir_creator','ir_created'],'Decision'=>['ir_actor','ir_decided'],'Reversal'=>['ir_undo_by','ir_undo_at']] as $label=>[$person,$stamp]) {
                if ($r[$person] !== null) {
                    $html .= '<p>'.$label.' by #'.intval($r[$person]).' at '.gmdate('Y-m-d H:i:s',$r[$stamp]).' UTC</p>';
                }
            }
            if (isset($r['ir_resolver'])) {
                $html .= '<p>Resolved by #'.intval($r['ir_resolver']).' at '.gmdate('Y-m-d H:i:s',$r['ir_resolved'])
                    .' UTC. Previous state '.escape_html($r['ir_interrupted']).'. Observed '.escape_html($r['ir_observed']).'.</p>';
            }
            if (array_key_exists('ir_observed', $r) && in_array($r['ir_state'], ['applying','undoing','uncertain'], true)) {
                $html .= '<form method="post">'.$hidden.'<input type="hidden" name="ir_ticket" value="'.escape_html($r['ir_id']).'" />'
                    .'<p>Check that the worker stopped. Verify the source, account and any intervening edits. Resolving only closes this hold. A change requires a new revision.</p>'
                    .'<label>Current time zone from the member record <input name="ir_observed" required="required" maxlength="80" /></label> '
                    .'<label><input type="checkbox" name="ir_confirm" value="yes" required="required" /> I verified the account and accept its current value.</label> '
                    .'<button name="ir_action" value="resolve">Resolve without changing member</button></form>';
            }
            $buttons = match ($r['ir_state']) {
                'pending'=>['reject'=>'Reject', 'apply'=>'Apply time zone'],
                'applied'=>['undo'=>'Restore original time zone'],
                default=>[],
            };
            if ($buttons) {
                $html .= '<form method="post">'.$hidden.'<input type="hidden" name="ir_ticket" value="'.escape_html($r['ir_id']).'" />'
                    .'<label><input type="checkbox" name="ir_confirm" value="yes" required="required" /> I have checked the identity and both values.</label> ';
                foreach ($buttons as $action=>$label) {
                    $html .= '<button type="submit" name="ir_action" value="'.$action.'">'.$label.'</button> ';
                }
                $html .= '</form>';
            }
            $html .= '</fieldset>';
        }
        foreach (['Newer'=>$start-25,'Older'=>$start+25] as $label=>$offset) {
            if ($offset >= 0 && ($offset < $start || count($rows)>25)) {
                $url = build_url(['page'=>'admin_inbound_members','ir_start'=>$offset], 'adminzone');
                $html .= '<a href="'.escape_html($url->evaluate()).'">'.$label.'</a> ';
            }
        }
        return make_string_tempcode($html);
    }
}
