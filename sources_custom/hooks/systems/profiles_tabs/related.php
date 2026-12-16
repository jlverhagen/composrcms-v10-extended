<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    related_members
 */

/**
 * Hook class.
 */
class Hook_profiles_tabs_related
{
    /**
     * Find whether this hook is active.
     *
     * @param  MEMBER $member_id_of The ID of the member who is being viewed
     * @param  MEMBER $member_id_viewing The ID of the member who is doing the viewing
     * @return boolean Whether this hook is active
     */
    public function is_active($member_id_of, $member_id_viewing)
    {
        require_lang('related');

        return $this->visible_group($member_id_of, $member_id_viewing) !== null;
    }

    /**
     * Apply the same owner, viewer and per-member field rules as the About tab.
     *
     * @param  MEMBER $member Profile to check
     * @param  MEMBER $viewer Current viewer
     * @return ?array Visible grouping field (null: hidden or empty)
     */
    protected function visible_group($member, $viewer)
    {
        if ((get_forum_type() != 'cns') || ($viewer != get_member())) {
            return null;
        }
        require_code('cns_members');
        $privileged = has_privilege($viewer, 'view_any_profile_field');
        $fields = cns_get_all_custom_fields_match_member($member,
            (!$privileged && ($viewer != $member)) ? 1 : null,
            (!$privileged && ($viewer == $member)) ? 1 : null
        );
        $name = do_lang('RELATED_CPF');
        if (!isset($fields[$name]['RAW']) || ($fields[$name]['RAW'] === '')) {
            return null;
        }
        return $fields[$name];
    }

    /**
     * Render function for profile tab hooks.
     *
     * @param  MEMBER $member_id_of The ID of the member who is being viewed
     * @param  MEMBER $member_id_viewing The ID of the member who is doing the viewing
     * @param  boolean $leave_to_ajax_if_possible Whether to leave the tab contents null, if tis hook supports it, so that AJAX can load it later
     * @return array A tuple: The tab title, the tab contents, the suggested tab order, the icon
     */
    public function render_tab($member_id_of, $member_id_viewing, $leave_to_ajax_if_possible = false)
    {
        require_lang('related');

        $title = do_lang_tempcode('RELATED_MEMBERS');

        $order = 150;

        if ($leave_to_ajax_if_possible) {
            return array($title, null, $order, '');
        }

        require_css('cns_member_directory');

        $group = $this->visible_group($member_id_of, $member_id_viewing);
        $content = new Tempcode();
        if ($group !== null) {
            $field = 'field_' . strval(intval($group['FIELD_ID']));
            $db = $GLOBALS['FORUM_DB'];
            if (multi_lang_content()) {
                $type = get_fields_hook($group['TYPE']);
                list(, , $storage) = $type->get_field_value_row_bits(array('id' => intval($group['FIELD_ID']), 'cf_default' => '', 'cf_type' => $group['TYPE']));
                if (strpos($storage, '_trans') !== false) {
                    $field = $db->translate_field_ref($field);
                }
            }
            $matches = $db->query_select('f_member_custom_fields', array('mf_member_id'), array($field => $group['RAW']));
            $ids = array();
            foreach ($matches as $match) {
                $peer = $match['mf_member_id'];
                if (($peer == $member_id_of) || is_guest($peer)) {
                    continue;
                }
                $other = $this->visible_group($peer, $member_id_viewing);
                if (($other !== null) && ($other['FIELD_ID'] === $group['FIELD_ID']) && ($other['RAW'] === $group['RAW'])) {
                    $ids[] = strval($peer);
                }
            }

            // Only pass visible numeric IDs. A shared block cache cannot track changes to peer visibility.
            $select = empty($ids) ? '-1' : implode(',', $ids);
            $content = do_block('main_multi_content', array('param' => 'member', 'select' => $select, 'no_links' => '1', 'guid' => 'module', 'cache' => '0'));
        }

        return array($title, $content, $order, '');
    }
}
