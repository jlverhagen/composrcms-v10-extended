<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    bankr
 */

/**
 * Hook class.
 */
class Hook_cron_bank
{
    /**
     * Run function for CRON hooks. Searches for tasks to perform.
     */
    public function run()
    {
        $db = $GLOBALS['SITE_DB'];
        if (!$db->table_exists('bank') || !$db->table_exists('bank_payouts')) {
            return;
        }
        require_code('points2');
        if (!function_exists('points_award_once')) {
            return;
        }
        require_lang('bank');
        $cutoff = time() - 30 * 24 * 60 * 60;
        $due = $db->query('SELECT id,member_id FROM ' . get_table_prefix() . 'bank WHERE add_time<=' . strval($cutoff));
        foreach ($due ?? [] as $candidate) {
            $member = intval($candidate['member_id']);
            $id = intval($candidate['id']);
            points_award_locked($member, static function () use ($db, $member, $id, $cutoff) {
                // A competing worker may have settled this row while we waited.
                $row = $db->query_select('bank', ['id', 'member_id', 'amount', 'dividend', 'add_time'],
                    ['id' => $id, 'member_id' => $member], '', 1)[0] ?? null;
                if (!$row || !isset($row['add_time'], $row['dividend']) || $row['add_time'] > $cutoff
                    || $row['amount'] <= 0 || $row['dividend'] < 0) {
                    return;
                }
                // Integer rounding avoids floating point drift at half points.
                $amount = intval($row['amount']);
                $rate = intval($row['dividend']);
                if ($amount > intdiv(PHP_INT_MAX - 50, 100 + $rate)) {
                    return;
                }
                $total = intdiv($amount * (100 + $rate) + 50, 100);
                $source = $id . '_' . $row['add_time'];
                if (points_award_once('bank_payouts', $member, $source, $total, do_lang('RESTORED_DEPOSIT'))) {
                    // A confirmed payment can safely finish cleanup on a later run.
                    $db->query_delete('bank', $row, '', 1);
                }
            });
        }
    }
}
