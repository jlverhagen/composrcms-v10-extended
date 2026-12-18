<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    group_points
 */

i_solemnly_declare(I_UNDERSTAND_SQL_INJECTION | I_UNDERSTAND_XSS | I_UNDERSTAND_PATH_INJECTION);

$title = get_screen_title('Usergroup point assignments', false);

require_code('points');
require_code('form_templates');

$groups = $GLOBALS['FORUM_DRIVER']->get_usergroup_list(false, true, true);
unset($groups[db_get_first_id()]);
$group_points = get_group_points($invalid);
if (!empty($invalid)) {
    warn_exit('The group points table is unavailable or contains invalid or duplicate rows. Check the database before saving.');
}

// Validate the entire submission before touching any row. An omitted pair is unchanged.
$changes = array();
foreach (array_keys($groups) as $group_id) {
    $one = 'points_one_off_' . strval($group_id);
    $monthly = 'points_per_month_' . strval($group_id);
    if (!array_key_exists($one, $_POST) && !array_key_exists($monthly, $_POST)) {
        continue;
    }
    $row = array();
    foreach (array($one => 'p_points_one_off', $monthly => 'p_points_per_month') as $field => $column) {
        if (!isset($_POST[$field]) || !is_string($_POST[$field]) || !preg_match('/^[0-9]+$/D', $_POST[$field])) {
            warn_exit('Enter both bonuses as whole numbers from 0 to 2147483647.');
        }
        $value = post_param_integer($field, null);
        if (!group_points_valid_amount($value)) {
            warn_exit('Invalid group points amount.');
        }
        $row[$column] = $value;
    }
    $changes[$group_id] = $row;
}

foreach ($changes as $group_id => $row) {
    $key = array('p_group_id' => $group_id);
    if (isset($group_points[$group_id])) {
        $GLOBALS['SITE_DB']->query_update('group_points', $row, $key);
    } else {
        $GLOBALS['SITE_DB']->query_insert('group_points', $key + $row);
    }
    $group_points[$group_id] = $key + $row;
}

if (!empty($changes)) {
    attach_message('New point bonuses saved.', 'inform');
}

$fields = new Tempcode();

foreach ($groups as $group_id => $group_name) {
    if (isset($group_points[$group_id])) {
        $points = $group_points[$group_id];
    } else {
        $points = array('p_points_one_off' => 0, 'p_points_per_month' => 0);
    }

    $fields->attach(do_template('FORM_SCREEN_FIELD_SPACER', array('_GUID' => '096274e977e4cd99ef20eb4b1c2174e3', 'TITLE' => $group_name)));
    $fields->attach(form_input_integer('One-time gift', '', 'points_one_off_' . strval($group_id), $points['p_points_one_off'], true));
    $fields->attach(form_input_integer('Points per month', '', 'points_per_month_' . strval($group_id), $points['p_points_per_month'], true));
}

$form = do_template('FORM_SCREEN', array(
    '_GUID' => '8677d9f9c1c4ad969188ddff850a1b2c',
    'TITLE' => $title,
    'HIDDEN' => '',
    'TEXT' => paragraph('The daily scheduler gives each eligible member a permanent gift once per group, including existing members on the first run. Members keep gifts after leaving. Rejoining or changing the amount does not pay again. Set zero to stop future gifts. Monthly gifts are separate and run on the first day of each month. Both require the CRON scheduler.'),
    'FIELDS' => $fields,
    'SUBMIT_ICON' => 'buttons__save',
    'SUBMIT_NAME' => 'Set points',
    'URL' => get_self_url(),
));

$form->evaluate_echo();
