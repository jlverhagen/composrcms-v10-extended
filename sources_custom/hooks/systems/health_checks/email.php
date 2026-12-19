<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    health_check
 */

/*EXTRA FUNCTIONS: dns_get_record|imap_.+*/

/**
 * Hook class.
 */
class Hook_health_check_email extends Hook_Health_Check
{
    protected $category_label = 'E-mail';

    /**
     * Standard hook run function to run this category of health checks.
     *
     * @param  ?array $sections_to_run Which check sections to run (null: all)
     * @param  integer $check_context The current state of the website (a CHECK_CONTEXT__* constant)
     * @param  boolean $manual_checks Mention manual checks
     * @param  boolean $automatic_repair Do automatic repairs where possible
     * @param  ?boolean $use_test_data_for_pass Should test data be for a pass [if test data supported] (null: no test data)
     * @return array A pair: category label, list of results
     */
    public function run($sections_to_run, $check_context, $manual_checks = false, $automatic_repair = false, $use_test_data_for_pass = null)
    {
        $this->process_checks_section('testEmailQueue', 'E-mail queue', $sections_to_run, $check_context, $manual_checks, $automatic_repair, $use_test_data_for_pass);
        $this->process_checks_section('testEmailConfiguration', 'E-mail configuration', $sections_to_run, $check_context, $manual_checks, $automatic_repair, $use_test_data_for_pass);
        $this->process_checks_section('testSPF', 'SPF', $sections_to_run, $check_context, $manual_checks, $automatic_repair, $use_test_data_for_pass);
        $this->process_checks_section('testEmailOperation', 'E-mail operation (slow)', $sections_to_run, $check_context, $manual_checks, $automatic_repair, $use_test_data_for_pass);
        $this->process_checks_section('testSMTPBlacklisting', 'SMTP blacklisting', $sections_to_run, $check_context, $manual_checks, $automatic_repair, $use_test_data_for_pass);

        return array($this->category_label, $this->results);
    }

    /**
     * Run a section of health checks.
     *
     * @param  integer $check_context The current state of the website (a CHECK_CONTEXT__* constant)
     * @param  boolean $manual_checks Mention manual checks
     * @param  boolean $automatic_repair Do automatic repairs where possible
     * @param  ?boolean $use_test_data_for_pass Should test data be for a pass [if test data supported] (null: no test data)
     */
    public function testEmailQueue($check_context, $manual_checks = false, $automatic_repair = false, $use_test_data_for_pass = null)
    {
        if ($check_context == CHECK_CONTEXT__INSTALL) {
            return;
        }

        if (get_option('mail_queue_debug') == '1') {
            return;
        }

        $sql = 'SELECT COUNT(*) FROM ' . get_table_prefix() . 'logged_mail_messages WHERE m_queued=1 AND m_date_and_time<' . strval(time() - 60 * 60 * 1);
        $count = $GLOBALS['SITE_DB']->query_value_if_there($sql);

        $this->assert_true($count == 0, 'The e-mail queue has e-mails still not sent within the last hour');
    }

    /**
     * Run a section of health checks.
     *
     * @param  integer $check_context The current state of the website (a CHECK_CONTEXT__* constant)
     * @param  boolean $manual_checks Mention manual checks
     * @param  boolean $automatic_repair Do automatic repairs where possible
     * @param  ?boolean $use_test_data_for_pass Should test data be for a pass [if test data supported] (null: no test data)
     */
    public function testEmailConfiguration($check_context, $manual_checks = false, $automatic_repair = false, $use_test_data_for_pass = null)
    {
        if ($check_context == CHECK_CONTEXT__INSTALL) {
            return;
        }

        if (!php_function_allowed('getmxrr')) {
            $this->state_check_skipped('MX record lookup is unavailable.');
            return;
        }
        foreach ($this->get_mail_domains() as $domain => $email) {
            $hosts = array();
            if (!@getmxrr($domain, $hosts) || empty($hosts)) {
                $this->state_check_skipped('No MX response. Confirm inbound routing separately.');
                continue;
            }
            $this->assert_true(!in_array('.', $hosts, true), 'A null MX record indicates that this domain declines mail.');
        }
        if ($manual_checks) {
            $this->state_check_manual('Confirm delivery separately. No message or SMTP greeting was sent.');
        }
    }

    /**
     * Run a section of health checks.
     *
     * @param  integer $check_context The current state of the website (a CHECK_CONTEXT__* constant)
     * @param  boolean $manual_checks Mention manual checks
     * @param  boolean $automatic_repair Do automatic repairs where possible
     * @param  ?boolean $use_test_data_for_pass Should test data be for a pass [if test data supported] (null: no test data)
     */
    public function testSPF($check_context, $manual_checks = false, $automatic_repair = false, $use_test_data_for_pass = null)
    {
        if ($check_context == CHECK_CONTEXT__INSTALL) {
            return;
        }

        if (!$manual_checks || !php_function_allowed('dns_get_record')) {
            $this->state_check_skipped('SPF review needs manual checks and TXT lookup support.');
            return;
        }
        // The web server address does not establish the outbound mail server.
        // Check publication only. Never recurse through arbitrary include chains.
        foreach ($this->get_mail_domains() as $domain => $email) {
            $records = @dns_get_record($domain, DNS_TXT);
            if (!is_array($records)) {
                $this->state_check_skipped('TXT lookup failed. SPF status is unknown.');
                continue;
            }
            $count = 0;
            foreach ($records as $record) {
                if (preg_match('/^v=spf1(?:\s|$)/i', $record['txt'] ?? '')) {
                    $count++;
                }
            }
            $this->assert_true($count === 1, 'Expected exactly one published SPF record. Found ' . strval($count) . '.');
        }
        $this->state_check_manual('Verify SPF authorization against the actual outbound mail servers and relay provider.');
    }

    /**
     * Run a section of health checks.
     *
     * @param  integer $check_context The current state of the website (a CHECK_CONTEXT__* constant)
     * @param  boolean $manual_checks Mention manual checks
     * @param  boolean $automatic_repair Do automatic repairs where possible
     * @param  ?boolean $use_test_data_for_pass Should test data be for a pass [if test data supported] (null: no test data)
     */
    public function testEmailOperation($check_context, $manual_checks = false, $automatic_repair = false, $use_test_data_for_pass = null)
    {
        if ($check_context == CHECK_CONTEXT__INSTALL) {
            return;
        }

        if (!defined('EXTENDED_HEALTH_MAIL_TEST') || EXTENDED_HEALTH_MAIL_TEST !== true || $use_test_data_for_pass !== null) {
            $this->state_check_skipped('Sending a test message requires explicit operator opt-in and a dedicated test mailbox.');
            return;
        }

        if (php_function_allowed('imap_open') && defined('OP_READONLY')) {
            require_code('mail');
            require_code('mail2');
            $address = get_option('hc_mail_address');
            $server = get_option('hc_mail_server');
            $port = intval(get_option('hc_mail_server_port'));
            $type = get_option('hc_mail_server_type');
            $username = get_option('hc_mail_username');
            $password = get_option('hc_mail_password');

            if (($address == '') || ($server == '') || ($username == '')) {
                $this->state_check_skipped('Test e-mail account not fully configured');
                return;
            }

            $uniq = uniqid('', true);
            $subject = brand_name() . ' Self-Test (' . $uniq . ')';
            mail_wrap($subject, 'Test', array($address), null, '', '', 3, null, false, null, false, false, false, 'MAIL', true);

            $wait_time = intval(get_option('hc_mail_wait_time'));

            $good = false;
            $time_started = time();
            $ref = _imap_server_spec($server, $port, $type);
            $i = 0;
            do {
                if (php_function_allowed('usleep')) {
                    usleep(3000000);
                }

                $resource = @imap_open($ref . 'INBOX', $username, $password, OP_READONLY);
                $ok = ($resource !== false);
                if ($i == 0) {
                    $this->assert_true($ok, 'Could not connect to the test mailbox.');
                    if (!$ok) {
                        return;
                    }
                }
                if ($ok) {
                    $list = imap_search($resource, 'FROM "' . get_site_name() . '"');
                    if ($list === false) {
                        $list = array();
                    }
                    foreach ($list as $l) {
                        $header = imap_headerinfo($resource, $l);

                        $_subject = $header->subject ?? '';

                        if (strpos($_subject, $uniq) !== false) {
                            $good = true;
                        }
                    }

                    imap_close($resource);
                }

                $time_taken = time() - $time_started;

                $i++;
            }
            while ((!$good) && ($time_taken < $wait_time) && ($ok));

            $this->assert_true($good, 'Did not receive test e-mail within ' . display_time_period($wait_time));
        } else {
            $this->state_check_skipped('PHP imap_open function not available');
        }
    }

    /**
     * Run a section of health checks.
     *
     * @param  integer $check_context The current state of the website (a CHECK_CONTEXT__* constant)
     * @param  boolean $manual_checks Mention manual checks
     * @param  boolean $automatic_repair Do automatic repairs where possible
     * @param  ?boolean $use_test_data_for_pass Should test data be for a pass [if test data supported] (null: no test data)
     */
    public function testSMTPBlacklisting($check_context, $manual_checks = false, $automatic_repair = false, $use_test_data_for_pass = null)
    {
        if ($check_context == CHECK_CONTEXT__INSTALL) {
            return;
        }

        $this->state_check_manual('Review the reputation of the outbound mail IPs with the mail provider. Inbound MX addresses may differ.');
    }
}
