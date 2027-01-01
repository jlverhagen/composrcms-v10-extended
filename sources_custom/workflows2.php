<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    workflows
 */

/**
 * Give the specified workflow a new approval point.
 * Note: The workflow must already exist with at least one approval point.
 * See the 'build_new_workflow' function to define a new workflow.
 * Note: If passing a approval point already in the given workflow, its position will be updated to the new value (or the end if not specified).
 * NOTE: Positions do not need to be contiguous, as long as they are in an order. For example, approval points at positions 12, 34 and 852 will
 * behave the same way as approval points pointnts at positions 1, 2 and 3 (except when adding approval points at defined positions of course, since
 * position 4 will appear at the start of the former list but at the end of the latter)
 *
 * @param  array $bits Language string bits
 * @param  AUTO_LINK $workflow_id The ID of the workflow to add this approval point to
 * @param  ?integer $position The position in the workflow that this approval point will have. null adds it to the end (null: default)
 * @return AUTO_LINK Requirement ID
 */
function add_approval_point_to_workflow($bits, $workflow_id, $position = null)
{
    // Now see what position we're adding to. We either need to determine the next position (if we've been given null), or else just dump
    // the position in the record (we don't assume that positions are unique in any case, points with the same position will appear
    // together but their specific order is undefined)
    if (is_null($position)) {
        // The easy case, we simply grab the existing approval points in order of position and +1 to the highest.
        $current_position = $GLOBALS['SITE_DB']->query_select_value('workflow_approval_points', 'MAX(the_position)', array('workflow_id' => $workflow_id));
        $position = is_null($current_position) ? 1 : ($current_position + 1);
    }

    // Do the insertion.
    $map = array(
       'workflow_id' => $workflow_id,
       'the_position' => $position,
    ) + $bits;
    return $GLOBALS['SITE_DB']->query_insert('workflow_approval_points', $map, true);
}

/** Refuse destructive changes while any binding or decision needs preservation. */
function workflow_definition_in_use($id)
{
    $db = $GLOBALS['SITE_DB'];
    if ($db->query_select('workflow_content', array('id'), array('workflow_id' => $id), '', 1)) {
        return true;
    }
    foreach ($db->query_select('workflow_approval_points', array('id'), array('workflow_id' => $id)) as $point) {
        if ($db->query_select('workflow_content_status', array('workflow_approval_point_id'), array('workflow_approval_point_id' => $point['id']), '', 1)) {
            return true;
        }
    }
    return false;
}

/** Remove only an unused definition. No approval or validation is implied. */
function delete_workflow($id)
{
    $db = $GLOBALS['SITE_DB'];
    $rows = $db->query_select('workflows', array('workflow_name'), array('id' => $id), '', 1);
    if (empty($rows)) {
        return;
    }
    if (workflow_definition_in_use($id)) {
        require_lang('workflows');
        warn_exit(do_lang_tempcode('WORKFLOW_DEFINITION_IN_USE'));
    }
    $points = $db->query_select('workflow_approval_points', array('id', 'workflow_approval_name'), array('workflow_id' => $id));
    foreach ($points as $point) {
        $db->query_delete('workflow_permissions', array('workflow_approval_point_id' => $point['id']));
    }
    $db->query_delete('workflow_approval_points', array('workflow_id' => $id));
    $db->query_delete('workflows', array('id' => $id), '', 1);
    foreach ($points as $point) {
        delete_lang($point['workflow_approval_name']);
    }
    delete_lang($rows[0]['workflow_name']);
}

/** Point identity is its row ID, never the translated label or content ID. */
function delete_approval_point($name)
{
    $db = $GLOBALS['SITE_DB'];
    $rows = $db->query_select('workflow_approval_points', array('workflow_id', 'workflow_approval_name'), array('id' => $name), '', 1);
    if (empty($rows)) {
        return;
    }
    $workflow = $rows[0]['workflow_id'];
    if (workflow_definition_in_use($workflow) ||
        count($db->query_select('workflow_approval_points', array('id'), array('workflow_id' => $workflow), '', 2)) < 2) {
        require_lang('workflows');
        warn_exit(do_lang_tempcode('WORKFLOW_POINT_IN_USE'));
    }
    $db->query_delete('workflow_permissions', array('workflow_approval_point_id' => $name));
    $db->query_delete('workflow_approval_points', array('id' => $name, 'workflow_id' => $workflow), '', 1);
    delete_lang($rows[0]['workflow_approval_name']);
}
