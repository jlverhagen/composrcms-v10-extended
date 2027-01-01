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
 * Returns whether the given user (default: current member) can choose the
 * workflow to apply to some content they're submitting/editing.
 *
 * @param  ?MEMBER $member Member (null: current member)
 * @return boolean Whether the user has permission or not
 */
function can_choose_workflow($member = null)
{
    // Sort out the user
    if (is_null($member)) {
        $member = get_member();
    }

    // We currently use access to the workflow management page as the defining
    // criterion
    return has_actual_page_access($member, 'admin_workflow', get_module_zone('admin_workflow'));
}

/**
 * Returns a form field to choose the desired workflow (if there is more than
 * one in the system).
 *
 * @param  boolean $include_inherit Whether to include an option for inheriting
 * @param  boolean $include_current Whether to include an option for leaving it alone
 * @return Tempcode The UI for choosing a workflow (if needed)
 */
function workflow_choose_ui($include_inherit = false, $include_current = false)
{
    // Grab the necessary code
    require_code('workflows');
    require_lang('workflows');

    // Find out which workflows are available
    $all_workflows = get_all_workflows();

    // Only give an option to select a workflow if there is more
    // than one available
    if (count($all_workflows) > 1) {
        // Grab the default workflow
        $def = get_default_workflow();
        $workflows = new Tempcode();

        // If we've been asked to show a "current" option then add that
        if ($include_current) {
            $workflows->attach(form_input_list_entry('wf_-2', true, do_lang('KEEP_WORKFLOW'), false, false));
        }

        // If we've been asked to show an "inherit" option then add that
        if ($include_inherit) {
            $workflows->attach(form_input_list_entry('wf_-1', !$include_current, do_lang('INHERIT_WORKFLOW'), false, false));
        }

        // Get all of the workflows we have
        foreach ($all_workflows as $id => $workflow) {
            $workflows->attach(form_input_list_entry('wf_' . strval($id), (!$include_inherit && !$include_current && $id == $def), $workflow, false, false));
        }

        // Return a list entry to choose from
        $help = $include_inherit ? do_lang('INHERIT_WORKFLOW_HELP') : '';
        $help .= $include_current ? do_lang('CURRENT_WORKFLOW_HELP') : '';
        return form_input_list(do_lang_tempcode('USE_WORKFLOW'), do_lang_tempcode('USE_WORKFLOW_DESCRIPTION', $help), 'workflow', $workflows, null, false);
    } elseif (count($all_workflows) == 1) {
        return form_input_hidden('workflow', 'wf_' . strval(current(array_keys($all_workflows))));
    } else {
        return new Tempcode();
    }
}

/**
 * Returns all of the workflows which are currently defined.
 *
 * @return array The workflows which are defined. Empty if none are defined.
 */
function get_all_workflows()
{
    $workflows = $GLOBALS['SITE_DB']->query_select('workflows', array('id', 'workflow_name'));
    $output = array();
    foreach ($workflows as $w) {
        $output[$w['id']] = get_translated_text($w['workflow_name']);
    }
    return $output;
}

/**
 * Get the system's default workflow. If there is only one workflow this
 * will return it, otherwise (multiple with no default specified, or no
 * workflows at all) it will give null.
 *
 * @return ?AUTO_LINK The ID of the default workflow. (null: if none set)
 */
function get_default_workflow()
{
    // Grab every workflow ID
    $workflows = get_all_workflows();
    // Only bother doing anything more complicated if we've got multiple workflows to dig through
    if (count($workflows) > 1) {
        // Look for those which are set as default
        $defaults = $GLOBALS['SITE_DB']->query_select('workflows', array('id'), array('is_default' => 1));
        // If there aren't any then we can't presume to know which should
        // be returned, so return an empty array
        if ($defaults == array()) {
            return null;
        }
        // Likewise we cannot choose between multiple defaults, so return an empty array
        elseif (count($defaults) > 1) {
            return null;
        }
        // If we're here then we have one default, so return it
        return $defaults[0]['id'];
    } // Otherwise just give back what we've found (singleton or empty)
    elseif (count($workflows) == 1) {
        $keys = array_keys($workflows);
        return $keys[0];
    } else {
        return null;
    }
}

/**
 * Get a workflow name.
 *
 * @param  AUTO_LINK $workflow_id The workflow ID
 * @return string The workflow name
 */
function get_workflow_name($workflow_id)
{
    return get_translated_text($GLOBALS['SITE_DB']->query_select_value('workflows', 'workflow_name', array('id' => $workflow_id)));
}

/**
 * Find out who submitted a piece of content from a workflow.
 *
 * @param  AUTO_LINK $content_id The workflow content ID
 * @return ?MEMBER The submitter (null: if unknown)
 */
function get_submitter_of_workflow_content($content_id)
{
    // Exit on misuse
    if (is_null($content_id)) {
        warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
    }
    // Find out the author straight from the workflow_content table
    $submitter = $GLOBALS['SITE_DB']->query_select('workflow_content', array('original_submitter'), array('id' => $content_id));
    if ($submitter == array()) {
        // Exit if we can't find the given resource
        warn_exit(do_lang_tempcode('_MISSING_RESOURCE', escape_html('workflow_content->' . strval($content_id))));
    }
    // Now extract the submitter (if there is one)
    return $submitter[0]['original_submitter'];
}

/**
 * Resolve the exact stored key without converting gallery names to numbers.
 * Null means that this integration cannot act on the target.
 */
function workflow_gallery_target($type, $id, &$snapshot = null)
{
    if (!in_array($type, array('gallery', 'image', 'video'), true) || (!is_int($id) && !is_string($id)) || (strval($id) === '')) {
        return null;
    }
    $gallery = ($type === 'gallery');
    if (!$gallery && ((strval(intval($id)) !== strval($id)) || (intval($id) < 1))) {
        return null;
    }
    require_code('content');
    $info = get_content_object($type)->info();
    if ($info === null || $info['id_field_numeric'] !== !$gallery) {
        return null;
    }
    $field = $info['id_field'];
    $key = array($field => $gallery ? strval($id) : intval($id));
    $columns = array('*');
    if (!$gallery) {
        if (($info['validated_field'] ?? null) !== 'validated') {
            return null;
        }
    }
    $rows = $GLOBALS['SITE_DB']->query_select($info['table'], $columns, $key, '', 2);
    if (count($rows) !== 1 || strval($rows[0][$field]) !== strval($id)) {
        return null;
    }
    $revision = $rows[0];
    unset($revision['validated'], $revision['views'], $revision['gallery_views'], $revision['image_views'], $revision['video_views']);
    $snapshot = $revision;
    return array(
        'revision' => hash('sha256', serialize($revision)),
        'table' => $info['table'],
        'key' => $key,
        'category' => $gallery ? strval($id) : $rows[0]['cat'],
        'validated' => $gallery ? null : $rows[0]['validated'],
    );
}

/** Check both sides of the binding before displaying private notes or accepting changes. */
function workflow_review_target($binding, $workflow_id)
{
    if (is_guest() || $binding['workflow_id'] != $workflow_id) {
        return null;
    }
    $db = $GLOBALS['SITE_DB'];
    $where = array('content_type' => $binding['content_type'], 'content_id' => $binding['content_id']);
    $matches = $db->query_select('workflow_content', array('id'), $where, '', 2);
    if (count($matches) !== 1 || $matches[0]['id'] != $binding['id'] ||
        $db->query_select_value_if_there('workflows', 'id', array('id' => $workflow_id)) === null) {
        return null;
    }
    $target = workflow_gallery_target($binding['content_type'], $binding['content_id']);
    if ($target === null || !has_actual_page_access(get_member(), 'galleries', null, array('galleries', $target['category']))) {
        return null;
    }
    return $target;
}

/** Serialize approval and Admin Zone mutations across workers on the site database. */
function workflow_locked($operation)
{
    $db = $GLOBALS['SITE_DB'];
    $key = "CONCAT('wf_', MD5(CONCAT(DATABASE(), ':', '" . db_escape_string(get_table_prefix()) . "')))";
    $lock = $db->query("SELECT GET_LOCK(" . $key . ", 5) AS acquired", null, null, false, false, array(), '', false, true);
    if (intval($lock[0]['acquired'] ?? 0) !== 1) {
        warn_exit(do_lang_tempcode('WORKFLOW_BUSY'));
    }
    try {
        // A concurrent uninstall can finish while a request waits for this lock.
        // Do not trust request-cached module or table presence.
        $version = $db->query_select_value_if_there('modules', 'module_version', array('module_the_name' => 'admin_workflow'));
        if (intval($version) < 3) {
            warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
        }
        return $operation();
    } finally {
        $db->query("SELECT RELEASE_LOCK(" . $key . ") AS released", null, null, false, false, array(), '', false, true);
    }
}

/** Fingerprint the rendered definition, including its translated labels and grants. */
function workflow_definition_revision($id)
{
    $db = $GLOBALS['SITE_DB'];
    $state = $db->query_select('workflows', array('*'), array('id' => $id));
    if (empty($state)) {
        warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
    }
    $state[] = get_translated_text($state[0]['workflow_name']);
    foreach ($db->query_select('workflow_approval_points', array('*'), array('workflow_id' => $id), 'ORDER BY id') as $point) {
        $groups = get_usergroups_for_approval_point($point['id']);
        sort($groups, SORT_NUMERIC);
        $state[] = array($point, get_translated_text($point['workflow_approval_name']), $groups);
    }
    return hash('sha256', serialize($state));
}

function workflow_status_snapshot($id)
{
    $map = array();
    foreach ($GLOBALS['SITE_DB']->query_select('workflow_content_status', array('workflow_approval_point_id', 'status_code', 'approved_by'), array('workflow_content_id' => $id)) as $row) {
        $point = $row['workflow_approval_point_id'];
        if (isset($map[$point])) {
            warn_exit(do_lang_tempcode('WORKFLOW_CONFLICT'));
        }
        $map[$point] = array(intval($row['status_code']), intval($row['approved_by'] ?? 0));
    }
    ksort($map);
    return $map;
}

function workflow_review_revision($row, $target)
{
    return hash('sha256', serialize(array(workflow_definition_revision($row['workflow_id']), $row, $target, workflow_status_snapshot($row['id']))));
}

/** Never resume across a reassignment, changed media, changed definition or lost permission. */
function workflow_operation_scope($row, $target)
{
    unset($target['validated'], $row['notes']);
    return hash('sha256', serialize(array($row, $target, workflow_definition_revision($row['workflow_id']))));
}

function workflow_pending($id)
{
    return $GLOBALS['SITE_DB']->query_select_value_if_there('workflow_pending', 'wp_plan', array('wp_content' => $id));
}

/** Match the reviewed columns in the UPDATE itself, including case-only edits. */
function workflow_set_visibility($row, $target, $value)
{
    $live = workflow_gallery_target($row['content_type'], $row['content_id'], $snapshot);
    if ($live !== $target) {
        warn_exit(do_lang_tempcode('WORKFLOW_CONFLICT'));
    }
    $where = $target['key'] + array('validated' => $target['validated']);
    foreach ($snapshot as $column => $old) {
        if (!preg_match('/^[a-zA-Z0-9_]+$/D', $column)) {
            warn_exit(do_lang_tempcode('WORKFLOW_CONFLICT'));
        }
        $where[(is_string($old) ? 'BINARY ' : '') . '`' . $column . '`'] = $old;
    }
    $GLOBALS['SITE_DB']->query_update($target['table'], array('validated' => $value), $where, '', 1);
    $after = workflow_gallery_target($row['content_type'], $row['content_id']);
    $target['validated'] = $value;
    if ($after !== $target) {
        warn_exit(do_lang_tempcode('WORKFLOW_CONFLICT'));
    }
}

function workflow_archived($id)
{
    $raw = workflow_pending($id);
    return $raw !== null && $GLOBALS['SITE_DB']->query_select_value_if_there('workflow_recovery', 'wr_content', array('wr_key' => hash('sha256', $raw))) !== null;
}

/** Only a super-administrator with management and content access may abandon a plan. */
function workflow_recovery_preview($id)
{
    if (is_guest() || !can_choose_workflow() || !$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member())) {
        warn_exit(do_lang_tempcode('ACCESS_DENIED'));
    }
    $raw = workflow_pending($id);
    $plan = json_decode($raw ?? '', true);
    $rows = $GLOBALS['SITE_DB']->query_select('workflow_content', array('*'), array('id' => $id));
    if (!isset($plan['actor']) || !is_array($plan['changes'] ?? null)) {
        warn_exit(do_lang_tempcode('WORKFLOW_CONFLICT'));
    }
    $row = $rows[0] ?? array('id' => $id, 'content_type' => '', 'content_id' => '');
    if (!$rows || workflow_target_deleted($row)) {
        $revision = hash('sha256', serialize(array('deleted', get_member(), $raw, $row, workflow_status_snapshot($id))));
        return array($revision, $row, null, $plan, $raw);
    }
    $target = workflow_review_target($row, $row['workflow_id']);
    if ($target === null) {
        warn_exit(do_lang_tempcode('WORKFLOW_CONFLICT'));
    }
    $revision = hash('sha256', serialize(array(get_member(), $raw, workflow_review_revision($row, $target))));
    return array($revision, $row, $target, $plan, $raw);
}

/** Archive before releasing an interrupted plan. Never finish another member's review. */
function workflow_abandon($id, $revision)
{
    return workflow_locked(function () use ($id, $revision) {
        list($expected, $row, $target, $plan, $raw) = workflow_recovery_preview($id);
        if ($revision !== $expected) {
            warn_exit(do_lang_tempcode('WORKFLOW_CONFLICT'));
        }
        $db = $GLOBALS['SITE_DB'];
        if ($target === null) {
            workflow_archive_deleted($row);
            return;
        }
        if (!workflow_archived($id)) {
            $db->query_insert('workflow_recovery', array(
                'wr_key' => hash('sha256', $raw), 'wr_content' => $id, 'wr_admin' => get_member(),
                'wr_time' => time(), 'wr_plan' => $raw,
            ));
        }
        if (!workflow_archived($id)) {
            warn_exit(do_lang_tempcode('WORKFLOW_CONFLICT'));
        }
        // Incomplete positive decisions must not count towards later publication.
        if ($target['validated'] !== 1) {
            foreach ($plan['changes'] as $point => $approved) {
                if ($approved && empty($plan['before'][$point][0])) {
                    $where = array('workflow_content_id' => $id, 'workflow_approval_point_id' => $point, 'approved_by' => $plan['actor'], 'status_code' => 1);
                    $db->query_update('workflow_content_status', array('status_code' => 0), $where, '', 1);
                }
            }
        }
        $db->query_delete('workflow_pending', array('wp_content' => $id));
    });
}

/** Apply only pre-recorded transitions. Each step accepts its old or final value. */
function workflow_finish_approval($row, $target, $plan)
{
    $db = $GLOBALS['SITE_DB'];
    $id = $row['id'];
    if (workflow_archived($id) || !is_array($plan) || ($plan['actor'] ?? null) !== get_member() ||
        ($plan['scope'] ?? null) !== workflow_operation_scope($row, $target) ||
        !in_array(hash('sha256', $row['notes']), array($plan['old_notes'], hash('sha256', $plan['notes'])), true) ||
        !in_array($target['validated'], array($plan['old_visibility'], $plan['visibility']), true)) {
        warn_exit(do_lang_tempcode('WORKFLOW_CONFLICT'));
    }
    $current = workflow_status_snapshot($id);
    $groups = $GLOBALS['FORUM_DRIVER']->get_members_groups(get_member());
    $eligible = false;
    foreach (get_all_approval_points($row['workflow_id']) as $point => $label) {
        if (array_intersect($groups, get_usergroups_for_approval_point($point))) {
            $eligible = true;
        } elseif (isset($plan['changes'][$point])) {
            warn_exit(do_lang_tempcode('ACCESS_DENIED'));
        }
    }
    if (!$eligible) {
        warn_exit(do_lang_tempcode('ACCESS_DENIED'));
    }
    $final = $plan['before'];
    foreach ($plan['changes'] as $point => $value) {
        $final[$point] = array(intval($value), $plan['actor']);
    }
    ksort($final);
    foreach (array_unique(array_merge(array_keys($current), array_keys($final))) as $point) {
        if (!in_array($current[$point] ?? null, array($plan['before'][$point] ?? null, $final[$point] ?? null), true)) {
            warn_exit(do_lang_tempcode('WORKFLOW_CONFLICT'));
        }
    }
    // Withdraw first. Publication is the last visible step.
    if ($target['validated'] === 1 && $plan['visibility'] === 0) {
        workflow_set_visibility($row, $target, 0);
    }
    foreach ($plan['changes'] as $point => $value) {
        if (($current[$point] ?? null) === $final[$point]) {
            continue;
        }
        $key = array('workflow_content_id' => $id, 'workflow_approval_point_id' => $point);
        $data = array('status_code' => intval($value), 'approved_by' => get_member());
        if (isset($current[$point])) {
            $db->query_update('workflow_content_status', $data, $key, '', 1);
        } else {
            $db->query_insert('workflow_content_status', $data + $key);
        }
    }
    if ($row['notes'] !== $plan['notes']) {
        $db->query_update('workflow_content', array('notes' => $plan['notes']), array('id' => $id), '', 1);
    }
    if (workflow_status_snapshot($id) !== $final ||
        $db->query_select_value('workflow_content', 'notes', array('id' => $id)) !== $plan['notes']) {
        warn_exit(do_lang_tempcode('WORKFLOW_CONFLICT'));
    }
    if ($target['validated'] === 0 && $plan['visibility'] === 1) {
        $live = workflow_review_target($row, $row['workflow_id']);
        if ($live === null || $live !== $target || workflow_operation_scope($row, $live) !== $plan['scope']) {
            warn_exit(do_lang_tempcode('WORKFLOW_CONFLICT'));
        }
        workflow_set_visibility($row, $target, 1);
    }
    $binding = $db->query_select('workflow_content', array('*'), array('id' => $id));
    $check = empty($binding) ? null : workflow_review_target($binding[0], $row['workflow_id']);
    if ($check === null || $check['validated'] !== $plan['visibility'] ||
        $binding[0]['notes'] !== $plan['notes'] || workflow_operation_scope($binding[0], $check) !== $plan['scope']) {
        warn_exit(do_lang_tempcode('WORKFLOW_CONFLICT'));
    }
    $db->query_delete('workflow_pending', array('wp_content' => $id));
}

/** Build a complete decision before writing anything. Missing rows are pending. */
function workflow_review_plan($content_id, $points)
{
    $existing = array();
    $rows = $GLOBALS['SITE_DB']->query_select('workflow_content_status', array('workflow_approval_point_id', 'status_code'), array('workflow_content_id' => $content_id));
    foreach ($rows as $row) {
        $point = $row['workflow_approval_point_id'];
        if (!isset($points[$point]) || isset($existing[$point]) || !in_array($row['status_code'], array(0, 1, '0', '1'), true)) {
            return null;
        }
        $existing[$point] = (bool)$row['status_code'];
    }

    $memberships = $GLOBALS['FORUM_DRIVER']->get_members_groups(get_member());
    $allowed = false;
    $statuses = $changes = $inserts = array();
    foreach ($points as $point => $label) {
        $statuses[$point] = $existing[$point] ?? false;
        if (empty(array_intersect($memberships, get_usergroups_for_approval_point($point)))) {
            continue; // A disabled checkbox must never revoke another group's decision.
        }
        $allowed = true;
        $value = post_param_integer('approval_' . strval($point), 0);
        if (!in_array($value, array(0, 1), true)) {
            return null;
        }
        if ($statuses[$point] !== (bool)$value) {
            $changes[$point] = $statuses[$point] = (bool)$value;
            if (!isset($existing[$point])) {
                $inserts[] = $point;
            }
        }
    }
    return $allowed ? array($statuses, $changes, $inserts) : null;
}

/**
 * Get the Tempcode for viewing/editing the workflow status of the given content
 *
 * @param  AUTO_LINK $workflow_content_id The ID of this content in the workflow_content table
 * @return Tempcode The form for this content
 */
function get_workflow_form($workflow_content_id)
{
    // Load our prerequisites
    require_lang('workflows');
    require_code('form_templates');
    require_code('users');

    // Do not let guests edit the status of content
    if (is_guest()) {
        return new Tempcode();
    }

    //////////////////////////////////////////////////
    // Gather the details we need to build the form //
    //////////////////////////////////////////////////

    // These will hold the form code
    $workflow_fields = new Tempcode();
    $workflow_hidden = new Tempcode();

    // We already know the content ID
    $workflow_hidden->attach(form_input_hidden('content_id', strval($workflow_content_id)));

    // Check if this is a valid piece of content for a workflow
    $rows = $GLOBALS['SITE_DB']->query_select('workflow_content', array('*'), array('id' => $workflow_content_id), '', 1);
    if (count($rows) == 0) {
        warn_exit(do_lang_tempcode('_MISSING_RESOURCE', escape_html(strval($workflow_content_id)), do_lang_tempcode('WORKFLOW')));
    }

    $row = $rows[0];

    // If so then find the workflow for it
    $relevant_workflow = $row['workflow_id'];
    $target = workflow_review_target($row, $relevant_workflow);
    if ($target === null) {
        return new Tempcode();
    }

    $workflow_hidden->attach(form_input_hidden('review_revision', workflow_review_revision($row, $target)));
    if (workflow_pending($workflow_content_id) !== null) {
        $workflow_fields->attach(form_input_tick(do_lang('WORKFLOW_RESUME'), do_lang('WORKFLOW_RESUME_HELP'), 'workflow_resume', false));
    }
    $workflow_hidden->attach(form_input_hidden('workflow_id', strval($relevant_workflow)));

    // Make sure there are some points to approve
    $approval_points = get_all_approval_points($relevant_workflow);
    if ($approval_points == array()) {
        warn_exit(do_lang_tempcode('_MISSING_RESOURCE', escape_html(strval($workflow_content_id)), do_lang_tempcode('WORKFLOW')));
    }

    /////////////////////////
    // Approval tick boxes //
    /////////////////////////

    $available_groups = $GLOBALS['FORUM_DRIVER']->get_members_groups(get_member()); // What groups our user is in
    $existing_status = array(); // This shows the current approval status, but is not editable
    $approval_status = array(); // This list of tuples holds tick-boxes for editing the approval status
    $send_next = array(); // This map of group names to tuples holds the details for who to send this to next
    $approve_count = 0; // This keeps each approval box distinct
    $send_count = 0; // This keeps the 'send next' boxes distinct
    $groups_shown = array(); // This keeps track of the groups we've already shown
    $group_names = $GLOBALS['FORUM_DRIVER']->get_usergroup_list(); // Allows us to find readable group names
    $permission_limit = false; // Points are added in order, so take notice when we no longer have permission (so we can send to whoever does)
    $next_point = null; // This will store the next workflow point for which we don't have the permission to approve

    // Get the status of each point
    $statuses = array();
    $_statuses = $GLOBALS['SITE_DB']->query_select('workflow_content_status', array('workflow_approval_point_id', 'status_code'), array('workflow_content_id' => $workflow_content_id));
    foreach ($_statuses as $status) {
        $statuses[$status['workflow_approval_point_id']] = $status['status_code'];
    }

    // Assume we can't do anything
    $have_permission_over_a_point = false;

    // Now loop through all approval points in workflow order
    foreach ($approval_points as $point => $approval_point_name) {
        // Only show one tick box for each approval point, if any
        $approval_shown = false;

        // Go through each group allowed to modify this value...
        foreach (get_usergroups_for_approval_point($point) as $allowed_group) {
            // ... and check whether the user is in it
            if (!$approval_shown && in_array($allowed_group, $available_groups)) {
                // If so then remember that we've handled this point
                $approval_shown = true;

                // Remember that we can tick something
                $have_permission_over_a_point = true;

                // Add the details to the editable tick-box values
                $approval_status[$approve_count] = array();
                $approval_status[$approve_count][] = $approval_point_name; // Pretty name
                $approval_status[$approve_count][] = 'approval_' . strval($point); // Name
                $approval_status[$approve_count][] = array_key_exists($point, $statuses) ? $statuses[$point] : 0; // The value (defaults to 0)
                $approval_status[$approve_count][] = do_lang_tempcode('APPROVAL_TICK_DESCRIPTION', escape_html($approval_point_name)); // Description
                $approval_status[$approve_count][] = false; // Not disabled, since we have permission

                // Add the details to the uneditable, existing status values
                $existing_status[$approve_count] = array();
                $existing_status[$approve_count][] = $approval_point_name; // Pretty name
                $existing_status[$approve_count][] = 'existing_' . strval($point); // Name
                if (array_key_exists($point, $statuses) && ($statuses[$point] == 1)) {
                    $existing_status[$approve_count][] = 1; // The value (1 due to our if condition)
                    $existing_status[$approve_count][] = do_lang_tempcode('ALREADY_APPROVED', escape_html($approval_point_name)); // Description
                } else {
                    $existing_status[$approve_count][] = 0; // The value defaults to 0
                    $existing_status[$approve_count][] = do_lang_tempcode('NOT_YET_APPROVED', escape_html($approval_point_name)); // Description
                }
                $existing_status[$approve_count][] = true; // Disabled, since this is for informative purposes only

                // Increment the unique ID for the array elements
                $approve_count++;
            }

            // We want the send boxes to name usergroups, rather than approval points, so we may as well add those here.
            // Take care not to add groups we've already got!
            if (!in_array($allowed_group, $groups_shown)) {
                $send_next[$allowed_group] = array();
                $send_next[$allowed_group][] = $group_names[$allowed_group]; // Pretty name
                $send_next[$allowed_group][] = 'send_' . strval($allowed_group); // Name
                // Set the default value. We want groups allowed to approve the next+1 point ticked (assuming we're approving the next one)
                // For simplicity, let's keep these unticked for now.
                //if (in_array($allowed_group['usergroup'], $groups_shown))
                //{
                $send_next[$allowed_group][] = false;
                //}
                $send_next[$allowed_group][] = do_lang_tempcode('NEXT_APPROVAL_DESCRIPTION', $group_names[$allowed_group]); // Description
                $groups_shown[] = $allowed_group;
            }
        }

        // If it's not handled at this point, we don't have permission
        if (!$approval_shown) {
            // Thus we should show a disabled check box
            $existing_status[$approve_count] = array();
            $existing_status[$approve_count][] = $approval_point_name; // Pretty name
            $existing_status[$approve_count][] = 'approval_' . strval($point); // Name
            $existing_status[$approve_count][] = array_key_exists($point, $statuses) ? $statuses[$point] : 0; // Value (defaults to 0)
            $existing_status[$approve_count][] = do_lang_tempcode('APPROVAL_TICK_DESCRIPTION', escape_html($approval_point_name)); // Description
            $existing_status[$approve_count][] = true; // Disabled, we have no permission
            // Increment the unique ID for the array elements
            $approve_count++;

            // If this is the first entry we're not permitted to change and it is not already ticked...
            if (!$permission_limit && (!array_key_exists($point, $statuses) || ($statuses[$point] == 0))) {
                // ... remember it (since we can send-to those who are permitted)
                $next_point = $point;
                $permission_limit = true;
            }
        }
    }

    // If we have no control over this workflow then don't bother showing it
    if (!$have_permission_over_a_point) {
        return new Tempcode();
    }

    ///////////////////
    // Send-to boxes //
    ///////////////////

    // Now we attempt to impose some sort of order to the send-to boxes.
    // The order we're going to use is to collect groups where the sum of the workflow positions they can approve is equal, and put the
    // collections in ascending order. The collections are ordered based on the group's average workflow approval position. Any further ambiguity is not worth considering.
    $group_scores = array(); // Track the sum of positions for each group
    $group_counts = array(); // Track the number of points each group can approve (so we can calculate the average)
    $active_groups = array(); // Note which groups have permission to approve the next workflow point we can't do ourselves
    // Get all of the approval points and all of the groups
    foreach ($approval_points as $point => $approval_point_name) {
        foreach (get_usergroups_for_approval_point($point) as $group) {
            // See whether this group should be active
            if ($next_point == $point) {
                $active_groups[] = $group;
            }
            // Add on the point's position to this group's score
            if (array_key_exists($group, $group_scores)) {
                $group_scores[$group] = $group_scores[$group] + get_approval_point_position($point, $relevant_workflow); // Otherwise give it a new score equal to this point's position
            } else {
                $group_scores[$group] = get_approval_point_position($point, $relevant_workflow);
            }
            // Now increment the group's approval point count
            if (array_key_exists($group, $group_counts)) {
                $group_counts[$group]++;
            } else {
                $group_counts[$group] = 1;
            }
        }
    }
    // Now we can order the groups:
    $group_order = array(); // This will store collections of groups in order of score
    foreach ($group_scores as $group_id => $score) {
        // Make a new collection if we've not got one
        if (!array_key_exists($score, $group_order)) {
            $group_order[$score] = array();
        }
        // Add this group to the collection
        $group_order[$score][] = $group_id;
    }

    // Finally we can get the tick-box details we found earlier and put them in the right order
    $send_to_boxes = array();
    foreach ($group_order as $score => $list_of_groups) {
        // Add the group if its the only one
        if (count($list_of_groups) == 1) {
            // Before adding the tick box, see if it should be active
            if (in_array($list_of_groups[0], $active_groups)) {
                $send_next[$list_of_groups[0]][2] = 1;
            }
            $send_to_boxes[] = $send_next[$list_of_groups[0]];
        } else {
            // Otherwise order the collection first
            $list_of_groups_order = array();
            foreach ($list_of_groups as $group_id) {
                // Work out the average position of each group's approval points (we need an int for use as an index, but add a couple of orders of magnitude to give us 2 more sig figs)
                $group_average = intval((floatval($score) / floatval($group_counts[$group_id])) * 100);
                // Make a new collection if we've not got one
                if (!array_key_exists($group_average, $list_of_groups_order)) {
                    $list_of_groups_order[$group_average] = array();
                }
                // Add this group to the average collection
                $list_of_groups_order[$group_average][] = $group_id;
            }
            // Now we can add them in order of average
            foreach ($list_of_groups_order as $average_collection) {
                foreach ($average_collection as $group_id) {
                    // Before adding the tick box, see if it should be active
                    if (in_array($group_id, $active_groups)) {
                        $send_next[$group_id][2] = 1;
                    }
                    $send_to_boxes[] = $send_next[$group_id];
                }
            }
        }
    }

    // Now tack the original submitter onto the end of the send-to list, if we know who it is
    $submitter = get_submitter_of_workflow_content($workflow_content_id);
    if (!is_null($submitter)) {
        $submitter_details = array(); // Build the array independently
        $submitter_details[] = $GLOBALS['FORUM_DRIVER']->get_username($submitter) . ' (' . do_lang('SUBMITTER') . ')';
        $submitter_details[] = 'send_author'; // Name
        $submitter_details[] = false; // Value
        $username = $GLOBALS['FORUM_DRIVER']->get_username($submitter);
        if (is_null($username)) {
            $username = do_lang('DELETED');
        }
        $submitter_details[] = do_lang_tempcode('NEXT_APPROVAL_AUTHOR', escape_html($username)); // Description
        $send_to_boxes[] = $submitter_details; // Then tack it on the end
    }

    ////////////////////////
    // Now build the form //
    ////////////////////////

    // Bail out if there's nothing to the workflow
    if ($approval_status == array()) {
        return new Tempcode();
    }

    // Attach the title to the form first, along with usage info
    $workflow_fields->attach(do_template('FORM_SCREEN_FIELD_SPACER', array('_GUID' => 'f0a8a4aabdd2f42bf7612f88b52b32b6', 'TITLE' => null, 'HELP' => do_lang_tempcode('WORKFLOW_USAGE'))));

    // Show the current status next
    $workflow_fields->attach(form_input_various_ticks($existing_status, '', null, do_lang_tempcode('CURRENT_APPROVAL_STATUS'), false));

    // Attach the workflow tick boxes next
    $workflow_fields->attach(form_input_various_ticks($approval_status, '', null, do_lang_tempcode('POINTS_TO_APPROVE'), false));

    // Add the 'live' tickbox
    // NOTE: Not used at the moment; content becomes live once all points have been approved
    //$workflow_fields->attach($live_box);

    // Add a section for notes
    $notes = $GLOBALS['SITE_DB']->query_select('workflow_content', array('notes'), array('id' => $workflow_content_id));
    $workflow_fields->attach(form_input_huge(do_lang('NOTES'), do_lang('WORKFLOW_NOTES_DESCRIPTION'), 'workflow_notes', $notes[0]['notes'], false, null, 6, '', true));

    // Set who to send it to next
    $workflow_fields->attach(form_input_various_ticks($send_to_boxes, do_lang_tempcode('NEXT_APPROVAL_SIDE_DESCRIPTION'), null, do_lang_tempcode('NEXT_APPROVAL'), false));

    // Set the URL for handling the response to this form
    $post_url = build_url(array('page' => '_SELF', 'type' => 'workflow'), '_SELF');

    // Set the URL to return to after the handling has taken place
    $workflow_hidden->attach(form_input_hidden('return_url', get_self_url(true)));

    // Add all of these to the form
    $workflow_form = do_template('FORM', array(
        '_GUID' => '9eb9a74add2b4fea737d0af7b65a2d85',
        'FIELDS' => $workflow_fields,
        'HIDDEN' => $workflow_hidden,
        'TEXT' => '',
        'URL' => $post_url,
        'SUBMIT_NAME' => do_lang_tempcode('SUBMIT_WORKFLOW_CHANGES'),
        'SKIP_REQUIRED' => true,
        'SUBMIT_ICON' => 'menu__adminzone__audit__unvalidated',
    ));

    // Then pass it to whoever wanted it
    return do_template('WORKFLOW_BOX', array('_GUID' => 'cc80db735825a058c0d90e40e783ed30', 'FORM' => $workflow_form));
}

/**
 * Handler for workflow form submission.
 *
 * @return Tempcode Either an error page or a success message
 */
function workflow_update_handler()
{
    require_lang('workflows');
    return workflow_locked(function () { return workflow_update_locked(); });
}

function workflow_update_locked()
{
    require_lang('workflows');
    require_code('database');

    $success_message = do_lang('APPROVAL_UNCHANGED');

    /////////////////////////////////////////
    // Grab everything we need from $_POST //
    /////////////////////////////////////////

    $workflow_id = post_param_integer('workflow_id');
    $content_id = post_param_integer('content_id');
    $rows = $GLOBALS['SITE_DB']->query_select('workflow_content', array('*'), array('id' => $content_id), '', 1);
    $target = empty($rows) ? null : workflow_review_target($rows[0], $workflow_id);
    if ($target === null) {
        warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
    }
    $row = $rows[0];
    $pending = workflow_pending($content_id);
    if ($pending !== null) {
        if (post_param_integer('workflow_resume', 0) !== 1) {
            warn_exit(do_lang_tempcode('WORKFLOW_RESUME_HELP'));
        }
        workflow_finish_approval($row, $target, json_decode($pending, true));
        return redirect_screen(new Tempcode(), post_param_string('return_url'), do_lang('WORKFLOW_RECOVERED'));
    }
    if (post_param_integer('workflow_resume', 0) === 1) {
        warn_exit(do_lang_tempcode('WORKFLOW_CONFLICT'));
    }
    $approval_points = get_all_approval_points($workflow_id);
    $plan = workflow_review_plan($content_id, $approval_points);
    if ($plan === null) {
        warn_exit(do_lang_tempcode('ACCESS_DENIED'));
    }
    list($all_approval_statuses, $updated_approvals, $new_approvals) = $plan;
    $workflow_notes = post_param_string('workflow_notes');

    if (post_param_string('review_revision', '') !== workflow_review_revision($row, $target)) {
        warn_exit(do_lang_tempcode('WORKFLOW_CONFLICT'));
    }

    // We append a timestamped log of the action taken
    $notes_approved = array();
    $notes_disapproved = array();
    foreach ($updated_approvals as $approval_id => $status_code) {
        if ($status_code) {
            $notes_approved[] = $approval_points[$approval_id];
        } else {
            // Just because it's not approved, doesn't mean that it was unticked.
            // It may have just been added to the workflow.
            if (!in_array($approval_id, $new_approvals)) {
                $notes_disapproved[] = $approval_points[$approval_id];
            }
        }
    }
    if (count($notes_approved) + count($notes_disapproved) > 0) {
        $note_title = get_timezoned_date(time(), true, false, false, true) . ' ' . $GLOBALS['FORUM_DRIVER']->get_username(get_member());
        $workflow_notes = $workflow_notes . "\n\n" . $note_title . "\n" . str_repeat('-', strlen($note_title));

        if (count($notes_approved) > 0) {
            $workflow_notes .= "\n" . do_lang('WORKFLOW_APPROVED') . ': ' . implode(', ', $notes_approved);
        }
        if (count($notes_disapproved) > 0) {
            $workflow_notes .= "\n" . do_lang('WORKFLOW_DISAPPROVED') . ': ' . implode(', ', $notes_disapproved);
        }
    }
    $visibility = $target['validated'];
    if (!empty($updated_approvals)) {
        $success_message = do_lang('APPROVAL_CHANGED_DESCRIPTION');
        if ($visibility !== null) {
            $visibility = intval(!in_array(false, $all_approval_statuses, true));
        }
    }
    if (!empty($updated_approvals) || $row['notes'] !== $workflow_notes) {
        $operation = array(
            'operation' => bin2hex(random_bytes(16)),
            'actor' => get_member(),
            'scope' => workflow_operation_scope($row, $target),
            'before' => workflow_status_snapshot($content_id),
            'changes' => $updated_approvals,
            'old_notes' => hash('sha256', $row['notes']),
            'notes' => $workflow_notes,
            'old_visibility' => $target['validated'],
            'visibility' => $visibility,
        );
        $encoded = json_encode($operation, JSON_THROW_ON_ERROR);
        $GLOBALS['SITE_DB']->query_insert('workflow_pending', array('wp_content' => $content_id, 'wp_plan' => $encoded));
        if (workflow_pending($content_id) !== $encoded) {
            warn_exit(do_lang_tempcode('WORKFLOW_CONFLICT'));
        }
        workflow_finish_approval($row, $target, $operation);
        if ($visibility !== $target['validated']) {
            $success_message = do_lang($visibility ? 'APPROVAL_COMPLETE' : 'APPROVAL_REVOKED');
        }
    } else {
        return redirect_screen(new Tempcode(), post_param_string('return_url'), $success_message);
    }

    // Find out which groups/members to inform, starting with the
    // original submitter
    $send_to_members = array();
    if (post_param_integer('send_author', 0) == 1) {
        $submitter = get_submitter_of_workflow_content($content_id);
        if (!is_null($submitter)) {
            $send_to_members[$submitter] = 1;
        }
    }

    // Now get the groups
    $group_ids = array(); // Only remember 1 copy of each group
    foreach (array_keys($approval_points) as $point_id) {
        foreach (get_usergroups_for_approval_point($point_id) as $group) {
            if (!in_array($group, $group_ids)) {
                if (post_param_integer('send_' . strval($group), 0) == 1) {
                    $group_ids[] = $group;
                }
            }
        }
    }

    // From the groups we can get the members, and from there the emails
    foreach (empty($group_ids) ? array() : $GLOBALS['FORUM_DRIVER']->member_group_query($group_ids) as $member) {
        // Directory queries may include members whose group grants are suspended.
        $recipient = intval($member['id']);
        if ($recipient > 0 && !is_guest($recipient) && $recipient !== get_member() &&
            array_intersect($group_ids, $GLOBALS['FORUM_DRIVER']->get_members_groups($recipient))) {
            $send_to_members[$recipient] = 1;
        }
    }

    // Do not put review notes, decisions, URLs or user input in email.
    $recipients = array();
    foreach (array_keys($send_to_members) as $member_id) {
        if ($member_id > 0 && !is_guest($member_id) && $member_id != get_member() &&
            has_actual_page_access($member_id, 'galleries', null, array('galleries', $target['category']))) {
            $recipients[] = intval($member_id);
        }
    }
    if (!empty($recipients)) {
        require_code('notifications');
        $subject = do_lang('APPROVAL_EMAIL_SUBJECT', null, null, null, get_site_default_lang());
        $body = do_notification_lang('WORKFLOW_PRIVATE_NOTICE', null, null, null, get_site_default_lang());
        dispatch_notification('workflow_step', strval($workflow_id), $subject, $body, $recipients);
        $success_message .= do_lang('APPROVAL_CHANGED_NOTIFICATIONS');
    }

    // Finally return a success message
    $return_url = post_param_string('return_url');
    return redirect_screen(new Tempcode(), $return_url, $success_message);
}

/**
 * Adds the specified content (image, video, gallery, etc.) to the
 * specified workflow.
 *
 * @param  ID_TEXT $content_type The content-meta-aware name that applies to this content.
 * @param  ID_TEXT $content_id The ID of this content. Must be a string. Integers will be extracted from the string if needed.
 * @param  ?AUTO_LINK $workflow_id The ID of the desired workflow. (null: system default)
 * @param  boolean $remove_existing Retained for legacy callers. Never discard an existing binding or its history.
 * @return ?AUTO_LINK The content's ID in the workflow_content table. (null: if not added (eg. told to use default when there isn't one))
 */
function add_content_to_workflow($content_type = '', $content_id = '', $workflow_id = null, $remove_existing = false)
{
    return workflow_locked(function () use ($content_type, $content_id, $workflow_id) {
        return workflow_attach_locked($content_type, $content_id, $workflow_id);
    });
}

function workflow_attach_locked($content_type, $content_id, $workflow_id)
{
    require_code('content');

    // Have we been given a valid workflow to use? If not, use system default
    if (is_null($workflow_id)) {
        $default_workflow = get_default_workflow();
        if (is_null($default_workflow)) {
            // No default, so don't apply any
            return null;
        } else {
            $workflow_id = $default_workflow;
        }
    }

    $content_id = strval($content_id);
    if (workflow_gallery_target($content_type, $content_id) === null ||
        $GLOBALS['SITE_DB']->query_select_value_if_there('workflows', 'id', array('id' => $workflow_id)) === null) {
        warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
    }

    // If we've made it this far then we have been asked to apply a valid workflow to a valid piece of content, so let's go ahead

    // A repeated attachment must never erase decisions, submitter or notes.
    $existing = $GLOBALS['SITE_DB']->query_select('workflow_content', array('id', 'workflow_id', 'content_id'),
        array('content_type' => $content_type, 'content_id' => $content_id), '', 2);
    if (!empty($existing)) {
        if (count($existing) === 1 && $existing[0]['workflow_id'] == $workflow_id && strval($existing[0]['content_id']) === $content_id) {
            return $existing[0]['id'];
        }
        require_lang('workflows');
        warn_exit(do_lang_tempcode('WORKFLOW_BINDING_CONFLICT'));
    }

    // Add to workflow
    $map = array(
        'content_type' => $content_type,
        'content_id' => $content_id,
        'workflow_id' => $workflow_id,
        'notes' => '',
        'original_submitter' => get_member(),
    );
    $id = $GLOBALS['SITE_DB']->query_insert('workflow_content', $map, true);

    // Set the workflow status to 0 for each point
    foreach (array_keys(get_all_approval_points($workflow_id)) as $approval_point_id) {
        $GLOBALS['SITE_DB']->query_insert('workflow_content_status', array('workflow_content_id' => $id, 'workflow_approval_point_id' => $approval_point_id, 'status_code' => 0, 'approved_by' => get_member()));
    }

    return $id;
}

/**
 * Returns all of the approval point which are currently defined. Indices are IDs, values are names.
 *
 * @param  AUTO_LINK $workflow_id The workflow ID.
 * @return array The approval points which are defined. Empty if none are defined.
 */
function get_all_approval_points($workflow_id)
{
    $workflow_approval_points = $GLOBALS['SITE_DB']->query_select('workflow_approval_points', array('id', 'workflow_approval_name'), array('workflow_id' => $workflow_id), 'ORDER BY the_position');
    $approval_points = array();
    foreach ($workflow_approval_points as $r) {
        $approval_points[$r['id']] = get_translated_text($r['workflow_approval_name']);
    }
    return $approval_points;
}

/**
 * Gets an array of the group IDs allowed to approve the given point
 *
 * @param  AUTO_LINK $approval_id The ID of the approval point
 * @return array The IDs of the groups allowed to signoff on it
 */
function get_usergroups_for_approval_point($approval_id)
{
    if (is_null($approval_id)) {
        warn_exit(do_lang_tempcode('_MISSING_RESOURCE', 'null approval'));
    }
    $groups = $GLOBALS['SITE_DB']->query_select('workflow_permissions', array('usergroup'), array('workflow_approval_point_id' => $approval_id));
    $raw_names = array();
    foreach ($groups as $group) {
        $raw_names[] = $group['usergroup'];
    }
    return $raw_names;
}

/**
 * Gets the position of the given approval point in the given workflow.
 *
 * @param  AUTO_LINK $approval_point_id The ID of the approval point
 * @return ?integer The position of the approval point in this case (null: if not found)
 */
function get_approval_point_position($approval_point_id)
{
    $found = $GLOBALS['SITE_DB']->query_select('workflow_approval_points', array('the_position'), array('id' => $approval_point_id), 'ORDER BY the_position ASC');
    if ($found != array()) {
        return $found[0]['the_position'];
    }
    return null;
}

/**
 * Get the workflow content ID for the given piece of content.
 *
 * @param  string $content_type The type of the content (eg. download, gallery, etc.)
 * @param  string $content_id The ID of the specific piece of content (if numeric, pass as a string anyway)
 * @return AUTO_LINK The workflow_content_id
 */
function get_workflow_content_id($content_type, $content_id)
{
    // Grab the specified content's ID
    $content = $GLOBALS['SITE_DB']->query_select('workflow_content', array('id'), array('content_type' => $content_type, 'content_id' => $content_id), '', 1);
    if ($content == array()) {
        return null;
    }
    return $content[0]['id'];
}

/**
 * Returns the workflow that the given content is in. This is useful for putting
 * a workflow on a container, like a gallery, and applying it to its contents, like images.
 *
 * @param  string $type The type of content (as specified when it was entered into the workflow system)
 * @param  string $id The ID of the content (as specified when it was entered into the workflow system)
 * @return ?AUTO_LINK The ID of the workflow that this content is in (null: not found)
 */
function get_workflow_of_content($type, $id)
{
    return $GLOBALS['SITE_DB']->query_select_value_if_there('workflow_content', 'workflow_id', array('content_type' => $type, 'content_id' => $id));
}

/**
 * Approves the given point for the given piece of content.
 *
 * @param  AUTO_LINK $workflow_content_id The *workflow content* ID (NOT the gallery, category, etc. ID!)
 * @param  AUTO_LINK $approval_point_id The approval point ID
 */
function approve_content_for_point($workflow_content_id, $approval_point_id)
{
    return workflow_locked(function () use ($workflow_content_id, $approval_point_id) {
        if (workflow_pending($workflow_content_id) !== null) {
            warn_exit(do_lang_tempcode('WORKFLOW_CONFLICT'));
        }
        workflow_approve_point_locked($workflow_content_id, $approval_point_id);
    });
}

function workflow_approve_point_locked($workflow_content_id, $approval_point_id)
{
    // Compatibility entry point for existing callers. Never synthesize an
    // approval while removing a point or act on a different workflow.
    $db = $GLOBALS['SITE_DB'];
    $rows = $db->query_select('workflow_content', array('id', 'workflow_id', 'content_type', 'content_id'), array('id' => $workflow_content_id), '', 1);
    if (empty($rows) || workflow_review_target($rows[0], $rows[0]['workflow_id']) === null ||
        !isset(get_all_approval_points($rows[0]['workflow_id'])[$approval_point_id]) ||
        !array_intersect($GLOBALS['FORUM_DRIVER']->get_members_groups(get_member()), get_usergroups_for_approval_point($approval_point_id))) {
        warn_exit(do_lang_tempcode('ACCESS_DENIED'));
    }
    $key = array('workflow_content_id' => $workflow_content_id, 'workflow_approval_point_id' => $approval_point_id);
    $status = $db->query_select('workflow_content_status', array('status_code'), $key, '', 2);
    if (count($status) !== 1 || !in_array($status[0]['status_code'], array(0, 1, '0', '1'), true)) {
        warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
    }
    if (!$status[0]['status_code']) {
        $db->query_update('workflow_content_status', array('status_code' => 1, 'approved_by' => get_member()), $key + array('status_code' => 0), '', 1);
    }
}

/**
 * This will remove the given content from the workflow system. This is useful
 * to call from content deletion functions. NOTE: This is not the same as
 * approving the content, since the validation will remain unchanged.
 *
 * @param  string $type The type of the content, as defined in the workflow_content table
 * @param  string $id The ID of the content, as defined in the workflow content table
 */
function remove_content_from_workflows($type, $id)
{
    workflow_locked(function () use ($type, $id) {
        $rows = $GLOBALS['SITE_DB']->query_select('workflow_content', array('*'), array('content_type' => $type, 'content_id' => strval($id)), '', 2);
        if (!$rows) {
            return;
        }
        if (count($rows) !== 1 || $rows[0]['content_id'] !== strval($id) || $rows[0]['content_type'] !== $type || !workflow_target_deleted($rows[0])) {
            warn_exit(do_lang_tempcode('WORKFLOW_CONFLICT'));
        }
        workflow_archive_deleted($rows[0]);
    });
}

/** A visibility or permission failure is never evidence of deletion. */
function workflow_target_deleted($row)
{
    $id = $row['content_id'];
    switch ($row['content_type']) {
        case 'gallery':
            $table = 'galleries';
            $key = array('name' => $id);
            break;
        case 'image':
        case 'video':
            if (intval($id) < 1 || strval(intval($id)) !== strval($id)) {
                return false;
            }
            $table = $row['content_type'] . 's';
            $key = array('id' => intval($id));
            break;
        default:
            return false;
    }
    $db = $GLOBALS['SITE_DB'];
    return $id !== '' && $db->table_exists($table) && !$db->query_select($table, array_keys($key), $key, '', 1);
}

/** Preserve private audit data before detaching a deleted target. Pending is removed last
 * so an interrupted cleanup remains accessible from the administrator recovery screen.
 */
function workflow_archive_deleted($row)
{
    $db = $GLOBALS['SITE_DB'];
    $id = $row['id'];
    $raw = workflow_pending($id);
    $key = hash('sha256', 'deleted:' . strval($id) . ':' . $raw);
    $where = array('wr_key' => $key, 'wr_content' => $id);
    $status = workflow_status_snapshot($id);
    $saved = $db->query_select_value_if_there('workflow_recovery', 'wr_plan', $where);
    if ($saved !== null) {
        // A retry can see the original records or an already completed cleanup step.
        // Never detach a different binding or discard a newer decision on retry.
        $history = json_decode($saved, true);
        if (($history['deleted'] ?? false) !== true || !array_key_exists('pending', $history) ||
            $history['pending'] !== $raw || ($history['binding']['id'] ?? null) !== $id ||
            (isset($row['workflow_id']) && $history['binding'] !== $row) ||
            ($status && ($history['status'] ?? null) !== $status)) {
            warn_exit(do_lang_tempcode('WORKFLOW_CONFLICT'));
        }
    } else {
        $payload = json_encode(array('deleted' => true, 'binding' => $row, 'status' => $status, 'pending' => $raw));
        if ($payload === false) {
            warn_exit(do_lang_tempcode('WORKFLOW_CONFLICT'));
        }
        $db->query_insert('workflow_recovery', $where + array('wr_admin' => get_member(), 'wr_time' => time(), 'wr_plan' => $payload));
        if ($db->query_select_value('workflow_recovery', 'wr_plan', $where) !== $payload) {
            warn_exit(do_lang_tempcode('WORKFLOW_CONFLICT'));
        }
    }
    if (isset($row['workflow_id']) && !workflow_target_deleted($row)) {
        warn_exit(do_lang_tempcode('WORKFLOW_CONFLICT'));
    }
    $db->query_delete('workflow_content_status', array('workflow_content_id' => $id));
    $db->query_delete('workflow_content', array('id' => $id));
    $db->query_delete('workflow_pending', array('wp_content' => $id));
}

/** Keep the staff subscription, but never put private media details into validation mail.
 * Return false only for media outside a workflow, to retain normal Core notifications.
 */
function workflow_send_validation_request($table, $id, $sender)
{
    $type = ($table === 'images') ? 'image' : 'video';
    if (get_workflow_content_id($type, $id) === null) {
        return false;
    }
    require_code('notifications');
    require_lang('workflows');
    $target = workflow_gallery_target($type, $id);
    $hook = _get_notification_ob_for_code('needs_validation');
    if ($target === null || $target['validated'] != 0 || $hook === null) {
        return true;
    }
    $recipients = array();
    $start = 0;
    do {
        list($members, $more) = $hook->list_members_who_have_enabled('needs_validation', null, null, $start, 300);
        foreach ($members as $member => $setting) {
            if ($member > 0 && $member != $sender && !is_guest($member) && $setting != 0 &&
                has_zone_access($member, 'cms') &&
                has_actual_page_access($member, 'galleries', null, array('galleries', $target['category']))) {
                $recipients[$member] = intval($member);
            }
        }
        $start += 300;
    } while ($more);
    if ($recipients) {
        $subject = do_lang('APPROVAL_EMAIL_SUBJECT', null, null, null, get_site_default_lang());
        $body = do_notification_lang('WORKFLOW_PRIVATE_NOTICE', null, null, null, get_site_default_lang());
        dispatch_notification('needs_validation', null, $subject, $body, array_values($recipients), $sender, 3, false, true);
    }
    return true;
}
