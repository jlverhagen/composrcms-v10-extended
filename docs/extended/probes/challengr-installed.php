<?php
/** Native installed Challengr preparation/readback. Actual quiz attempts use
 * normal browser forms, not injected scoring/charge/notification adapters.
 * Only retained unvalidated quiz fixtures and actor7 may incur point changes.
 */
return (function () {
    require_code('quiz'); require_code('quiz2'); require_code('points'); require_lang('quiz');
    require_code('site/pages/modules_custom/quiz.php');
    $phase = $GLOBALS['W15_CHALLENGR_PHASE'] ?? 'prepare';
    $checks = array();
    $check = function ($ok, $name) use (&$checks) {
        $checks[$name] = (bool)$ok;
        if (!$ok) throw new RuntimeException('Challengr installed probe: ' . $name);
    };
    $check(addon_installed('challengr') && addon_installed('quizzes') && addon_installed('points') && addon_installed('unvalidated'), 'dependencies_registered');
    $check(class_exists('Module_quiz'), 'native_override_loaded');
    $check(get_option('site_closed') === '1', 'site_closed');
    $check(get_value('last_insult_time') === '2147483647', 'bantr_cron_paused');
    $check($GLOBALS['FORUM_DRIVER']->get_username(7) === 'w15_bankr_1205', 'owned_actor');
    $dir = dirname(get_custom_file_base()) . '/w15-challengr-live-20261206';
    $path = $dir . '/state.json';
    $state = is_file($path) ? json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR) : array('runs' => array());
    $key = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
    $snapshot = function () {
        $rows = array();
        foreach ($GLOBALS['FORUM_DB']->query_select('f_members', array('id'), null, 'ORDER BY id') as $r) {
            if ($r['id'] === 7) continue;
            unset($GLOBALS['POINT_INFO_CACHE'][$r['id']]);
            $p = point_info($r['id']);
            $rows[$r['id']] = array((int)($p['points_used'] ?? 0), (int)($p['points_gained_given'] ?? 0));
        }
        return hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR));
    };
    $saved_get = $_GET;
    $keys = array('MEMBER_CACHED', 'FORCE_INVISIBLE_GUEST', 'IS_ACTUALLY_ADMIN', 'IS_ACTUALLY', 'USER_THEME_CACHE');
    $saved = array(); $missing = array();
    foreach ($keys as $k) {
        if (array_key_exists($k, $GLOBALS)) $saved[$k] = $GLOBALS[$k]; else $missing[] = $k;
    }
    $reporting = error_reporting(E_ALL);
    set_error_handler(function ($n, $s, $f, $l) {
        if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $f, $l);
        return false;
    });
    try {
        $_GET['keep_su'] = 'w15_bankr_1205';
        $GLOBALS['FORCE_INVISIBLE_GUEST'] = false; $GLOBALS['MEMBER_CACHED'] = null; $GLOBALS['USER_THEME_CACHE'] = null;
        $check(get_member() === 7, 'native_fixture_su');
        if ($phase === 'prepare') {
            $check(!isset($state['runs'][$key]) || (!$state['runs'][$key]['complete'] && !isset($state['runs'][$key]['used'])), 'new_or_partial_owned_runtime_fixture');
            $other = $snapshot();
            $title = 'W15 Challengr ' . $key . ' 1206';
            $id = $state['runs'][$key]['quiz'] ?? add_quiz($title, null, 'Owned Challengr audit fixture.', 'W15 passed fixture.', 'W15 failed fixture.', 'Owned retained fixture only', 100, time() - 60, null, 0, 0, 'TEST', 0, "Choose the correct fixture answer [MULTIPLECHOICE] [REQUIRED]\nCorrect [*]\nIncorrect", 7, 6);
            $state['runs'][$key] = array('quiz' => $id, 'complete' => false);
            file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)); chmod($path, 0600);
            $quiz = $GLOBALS['SITE_DB']->query_select('quizzes', array('*'), array('id' => $id))[0];
            $questions = $GLOBALS['SITE_DB']->query_select('quiz_questions', array('*'), array('q_quiz' => $id));
            $answers = $GLOBALS['SITE_DB']->query_select('quiz_question_answers', array('*'), array('q_question' => $questions[0]['id']), 'ORDER BY q_order');
            $check($quiz['q_submitter'] === 7 && $quiz['q_validated'] === 0 && $quiz['q_points_for_passing'] === 6 && $quiz['q_type'] === 'TEST', 'owned_unvalidated_test');
            $check(count($questions) === 1 && $questions[0]['q_type'] === 'MULTIPLECHOICE' && $questions[0]['q_required'] === 1, 'native_question');
            $check(count($answers) === 2 && $answers[0]['q_is_correct'] === 1 && $answers[1]['q_is_correct'] === 0, 'native_answers');
            $access = array('module_the_name' => 'quiz', 'category_name' => strval($id), 'member_id' => 7, 'active_until' => null);
            if ((int)$GLOBALS['SITE_DB']->query_select_value('member_category_access', 'COUNT(*)', $access) === 0) $GLOBALS['SITE_DB']->query_insert('member_category_access', $access);
            unset($GLOBALS['CATEGORY_ACCESS_CACHE'][7]['quiz/' . $id]);
            $check(has_category_access(7, 'quiz', strval($id)), 'fixture_category_access');
            $check(!has_category_access($GLOBALS['FORUM_DRIVER']->get_guest_id(), 'quiz', strval($id)), 'fixture_not_guest_accessible');
            $check($other === $snapshot(), 'other_member_fields_unchanged');
            $box = render_quiz_box($quiz)->evaluate();
            $check(strpos($box, $title) !== false && strpos($box, 'You will win <strong>6</strong>') !== false && strpos($box, 'spend <strong>3</strong>') !== false, 'native_box_winnings_and_cost');
            $check(strpos(do_lang('DESCRIPTION_POINTS_FOR_COMPLETING'), '50%') !== false, 'native_language_override');
            unset($GLOBALS['POINT_INFO_CACHE'][7], $GLOBALS['TOTAL_POINTS_CACHE'][7]);
            $p = point_info(7);
            $check(available_points(7) >= 6, 'owned_fixture_funded');
            $state['runs'][$key] += array('question' => $questions[0]['id'], 'other_points' => $other, 'used' => (int)$p['points_used'], 'gained' => (int)$p['points_gained_given'], 'available' => available_points(7), 'charge_count' => (int)$GLOBALS['SITE_DB']->query_select_value('chargelog', 'COUNT(*)', array('member_id' => 7)), 'gift_count' => (int)$GLOBALS['SITE_DB']->query_select_value('gifts', 'COUNT(*)', array('gift_to' => 7)));
        } elseif ($phase === 'verify') {
            $check(isset($state['runs'][$key]) && !$state['runs'][$key]['complete'], 'prepared_unverified_runtime');
            $run = $state['runs'][$key]; $id = $run['quiz'];
            $entries = $GLOBALS['SITE_DB']->query_select('quiz_entries', array('*'), array('q_quiz' => $id), 'ORDER BY id');
            $check(count($entries) === 2 && $entries[0]['q_member'] === 7 && $entries[1]['q_member'] === 7, 'two_owned_entries');
            $check($entries[0]['q_results'] === 1 && $entries[1]['q_results'] === 0, 'stored_real_scores');
            foreach ($entries as $i => $entry) {
                $score = score_quiz($entry['id']);
                $check($score[0] === ($i === 0 ? 1.0 : 0.0) && $score[2] === 1 && $score[16] === ($i === 0), 'native_remark_' . $i);
                $check((int)$GLOBALS['SITE_DB']->query_select_value('quiz_entry_answer', 'COUNT(*)', array('q_entry' => $entry['id'])) === 1, 'stored_answer_' . $i);
            }
            unset($GLOBALS['POINT_INFO_CACHE'][7], $GLOBALS['TOTAL_POINTS_CACHE'][7]); $p = point_info(7);
            $check((int)$p['points_used'] === $run['used'] + 6, 'two_three_point_charges');
            $check((int)$p['points_gained_given'] === $run['gained'] + 6, 'single_six_point_award');
            $check(available_points(7) === $run['available'], 'pair_balance_restored');
            $charges = array_slice($GLOBALS['SITE_DB']->query_select('chargelog', array('id', 'amount'), array('member_id' => 7), 'ORDER BY id'), $run['charge_count']);
            $gifts = array_slice($GLOBALS['SITE_DB']->query_select('gifts', array('id', 'amount'), array('gift_to' => 7), 'ORDER BY id'), $run['gift_count']);
            $check(count($charges) === 2 && $charges[0]['amount'] === 3 && $charges[1]['amount'] === 3, 'native_charge_ledger');
            $check(count($gifts) === 1 && $gifts[0]['amount'] === 6, 'native_gift_ledger');
            $check($snapshot() === $run['other_points'], 'other_member_fields_unchanged');
            $state['runs'][$key] += array('entries' => array_column($entries, 'id'), 'charge_ids' => array_column($charges, 'id'), 'gift_ids' => array_column($gifts, 'id'));
            $state['runs'][$key]['complete'] = true;
        } else throw new RuntimeException('Unknown probe phase');
        file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)); chmod($path, 0600);
        $run = $state['runs'][$key];
        return array('php' => PHP_VERSION, 'sapi' => PHP_SAPI, 'phase' => $phase, 'checks' => $checks, 'quiz' => $run['quiz'], 'question' => $run['question'], 'entries' => $run['entries'] ?? array(), 'charge_ids' => $run['charge_ids'] ?? array(), 'gift_ids' => $run['gift_ids'] ?? array(), 'complete' => $run['complete'], 'form_url' => get_base_url() . '/site/index.php?page=quiz&type=do&id=' . $run['quiz'] . '&keep_su=w15_bankr_1205', 'scope' => 'Native installed override/quiz creation/templates/language/scoring/point-ledger readback; actual attempts performed separately through normal forms using owned SU fixture. No production source/points stubs. No ordinary credentials, repeat/replay/economy/concurrency/notification-delivery/security/uninstall/restore acceptance.');
    } finally {
        $_GET = $saved_get; foreach ($saved as $k => $v) $GLOBALS[$k] = $v; foreach ($missing as $k) unset($GLOBALS[$k]);
        restore_error_handler(); error_reporting($reporting);
    }
})();
