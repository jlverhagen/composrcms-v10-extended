<?php
/**
 * @package galleries
 * CMS queue controls only. The web process never opens the worker store.
 */

function local_video_manager_allowed()
{
    return ($GLOBALS['SITE_INFO']['local_video_jobs'] ?? null) === '1' &&
        !is_guest() && $GLOBALS['FORUM_DRIVER']->is_super_admin(get_member());
}

function local_video_inspect($row)
{
    $key = $row['t_id'];
    local_video_check(preg_match('/^extended219_[a-f0-9]{32}$/D', $key), 'Unknown key');
    $prior = local_video_read($key);
    local_video_check(is_string($prior), 'Missing journal');
    $state = json_decode(base64_decode($prior, true), true);
    local_video_check(isset($state['kind'], $state['before']['id'], $state['source'], $state['phase']) &&
        in_array($state['phase'], array('queued', 'receiving', 'prepared', 'delivered'), true) &&
        local_video_key($state['kind'], $state['before'], $state['source']) === $key, 'Unknown revision');
    $expected = local_video_row($key, $state['kind'], $state['before']);
    $held = preg_match('/^local_hold_[a-f0-9]{24}$/D', $row['t_error']);
    if ($held) {
        $expected['t_error'] = $row['t_error'];
    }
    foreach ($expected as $field => $value) {
        local_video_check($row[$field] === $value, 'Changed job');
    }
    $action = '';
    if ($held) {
        $action = 'release';
    } elseif ($state['phase'] === 'queued') {
        local_video_check(local_video_media($state['kind'], $state['before']['id']) === $state['before'], 'Changed record');
        $action = 'hold';
    }
    return array($held ? 'held' : $state['phase'], $action, $expected, $prior);
}

function local_video_control($selection)
{
    local_video_check(local_video_manager_allowed() && preg_match('/^(hold|release):(extended219_[a-f0-9]{32}):([a-f0-9]{64})$/D', $selection, $match), 'Invalid control');
    list(, $action, $key, $version) = $match;
    $db = $GLOBALS['SITE_DB'];
    $row = $db->query_select('video_transcoding', array('*'), array('t_id' => $key), '', 1);
    local_video_check(isset($row[0]), 'Missing job');
    list(, $allowed, $expected, $prior) = local_video_inspect($row[0]);
    local_video_check($action === $allowed && hash('sha256', $prior . $expected['t_error']) === $version, 'Changed job');
    $guard = 'AND EXISTS (SELECT 1 FROM ' . $db->get_table_prefix() . 'values_elective WHERE ' .
        db_string_equal_to('the_name', 'local_video_' . $key) . ' AND ' . db_string_equal_to('the_value', $prior) . ')';
    if (strpos(get_db_type(), 'mysql') === 0) {
        foreach ($expected as $column => $value) {
            if (is_string($value)) {
                $guard .= ' AND CAST(' . $column . " AS BINARY)='" . db_escape_string($value) . "'";
            }
        }
    }
    $error = ($action === 'hold') ? 'local_hold_' . bin2hex(random_bytes(12)) : '';
    local_video_check($db->query_update('video_transcoding', array('t_error' => $error), $expected, $guard, 1, null, true) === 1, 'Changed job');
    log_it('LOCAL_VIDEO_CONTROL', $key, $action);
}

function local_video_manager()
{
    if (!local_video_manager_allowed()) {
        access_denied('I_ERROR');
    }
    require_code('local_video_jobs');
    require_code('form_templates');
    require_code('csrf_filter');
    $page = max(0, min(100000, get_param_integer('video_page', 0)));
    $url = build_url(array('page' => '_SELF', 'type' => 'video_jobs', 'video_page' => $page), '_SELF');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_filter_active()) {
            access_denied('I_ERROR');
        }
        check_csrf_token(post_param_string('csrf_token', null));
        try {
            local_video_control(post_param_string('video_control'));
        } catch (RuntimeException $e) {
            warn_exit(do_lang_tempcode('LOCAL_VIDEO_CONFLICT'));
        }
        return redirect_screen(get_screen_title('LOCAL_VIDEO_JOBS'), $url, do_lang_tempcode('SUCCESS'));
    }

    $rows = $GLOBALS['SITE_DB']->query_select('video_transcoding', array('*'), null, "WHERE t_id LIKE 'extended219%' ORDER BY t_id", 21, $page * 20);
    $text = paragraph(do_lang_tempcode('LOCAL_VIDEO_HELP'));
    $choices = new Tempcode();
    foreach (array_slice($rows, 0, 20) as $row) {
        $key = $row['t_id'];
        try {
            list($phase, $action, $expected, $prior) = local_video_inspect($row);
            $label = $expected['t_table'] . ' #' . strval($expected['t_local_id']) . ' / ' . $key;
            $text->attach(paragraph(escape_html($label . ' / ' . do_lang('LOCAL_VIDEO_' . strtoupper($phase)))));
            if ($action !== '') {
                $value = $action . ':' . $key . ':' . hash('sha256', $prior . $expected['t_error']);
                $choices->attach(form_input_list_entry($value, false, do_lang('LOCAL_VIDEO_' . strtoupper($action)) . ' / ' . $label));
            }
        } catch (RuntimeException $e) {
            $text->attach(paragraph(escape_html($key . ' / ' . do_lang('LOCAL_VIDEO_CONFLICT'))));
        }
    }
    if (empty($rows)) {
        $text->attach(paragraph(do_lang_tempcode('NO_ENTRIES')));
    }
    foreach (array(-1 => 'PREVIOUS', 1 => 'NEXT') as $delta => $caption) {
        if (($delta < 0) ? ($page > 0) : (count($rows) > 20)) {
            $link = build_url(array('page' => '_SELF', 'type' => 'video_jobs', 'video_page' => $page + $delta), '_SELF');
            $text->attach(hyperlink($link, do_lang_tempcode($caption), false, false));
        }
    }
    $title = get_screen_title('LOCAL_VIDEO_JOBS');
    if ($choices->is_empty()) {
        $title->attach($text);
        return $title;
    }
    $list = form_input_list_entry('', true, do_lang('LOCAL_VIDEO_CHOOSE'));
    $list->attach($choices);
    $fields = form_input_list(do_lang_tempcode('LOCAL_VIDEO_CONTROL'), '', 'video_control', $list);
    return do_template('FORM_SCREEN', array('TITLE' => $title, 'TEXT' => $text, 'URL' => $url, 'FIELDS' => $fields,
        'HIDDEN' => '', 'SUBMIT_NAME' => do_lang_tempcode('PROCEED'), 'SUBMIT_ICON' => 'buttons__proceed'));
}
