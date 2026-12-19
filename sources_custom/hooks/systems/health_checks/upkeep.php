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

/**
 * Hook class.
 */
class Hook_health_check_upkeep extends Hook_Health_Check
{
    protected $category_label = 'Upkeep';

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
        $this->process_checks_section('testComposrVersion', brand_name() . ' version', $sections_to_run, $check_context, $manual_checks, $automatic_repair, $use_test_data_for_pass);
        $this->process_checks_section('testAddonCatalogues', 'Signed addon catalogues', $sections_to_run, $check_context, $manual_checks, $automatic_repair, $use_test_data_for_pass);
        $this->process_checks_section('testUpdater', 'Extended updater', $sections_to_run, $check_context, $manual_checks, $automatic_repair, $use_test_data_for_pass);
        $this->process_checks_section('testPHPVersion', 'PHP version', $sections_to_run, $check_context, $manual_checks, $automatic_repair, $use_test_data_for_pass);
        $this->process_checks_section('testAdminAccountStaleness', 'Admin account staleness', $sections_to_run, $check_context, $manual_checks, $automatic_repair, $use_test_data_for_pass);
        $this->process_checks_section('testCopyrightDate', 'Copyright date', $sections_to_run, $check_context, $manual_checks, $automatic_repair, $use_test_data_for_pass);
        $this->process_checks_section('testStaffChecklist', 'Staff checklist', $sections_to_run, $check_context, $manual_checks, $automatic_repair, $use_test_data_for_pass);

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
    public function testComposrVersion($check_context, $manual_checks = false, $automatic_repair = false, $use_test_data_for_pass = null)
    {
        require_code('extended_version', true);
        require_code('version2');
        if (!function_exists('extended_distribution_version') || !function_exists('get_extended_release_update')) {
            $this->state_check_skipped('Extended release information is unavailable.');
            return;
        }
        $installed = extended_distribution_version();
        if (!is_string($installed) || !preg_match('#^[1-9][0-9]{3}\.(0[1-9]|1[0-2])\.[1-9][0-9]*(-(alpha|beta|rc)\.[1-9][0-9]*)?$#D', $installed)) {
            $this->state_check_skipped('Unknown Extended build or development checkout.');
            return;
        }
        $label = 'Extended ' . $installed . (str_contains($installed, '-') ? ' (prerelease)' : '');
        // Older Core revisions would silently ignore the cache-only argument.
        if ((new ReflectionFunction('get_extended_release_update'))->getNumberOfParameters() < 1) {
            $this->state_check_skipped($label . ' needs a newer Core for offline update checks.');
            return;
        }
        $update = get_extended_release_update(true);
        if ($update === null) {
            $this->state_check_skipped($label . ' has no usable recent dashboard release data. Check the dashboard when online.');
        } elseif ($update === array()) {
            $this->assert_true(true, $label . ' has no newer eligible cached release.');
        } else {
            $this->assert_true(false, $label . ' can be updated to ' . $update['version'] . '.');
        }
    }

    /** Read the same local approvals as the addon browser, without fetching or promoting anything. */
    public function testAddonCatalogues($check_context, $manual_checks = false, $automatic_repair = false, $use_test_data_for_pass = null)
    {
        if (!defined('EXTENDED_BROWSER_CONFIG_PATH')) {
            $this->state_check_skipped('No local signed catalogue configuration.');
            return;
        }
        require_code('extended_addon_browser', true);
        if (!function_exists('extended_browser_load') || !function_exists('extended_browser_config_from_file')) {
            $this->assert_true(false, 'The Extended catalogue verifier is unavailable.');
            return;
        }
        // Keep filesystem warnings (including local paths) out of reports.
        set_error_handler(static function () {
            throw new RuntimeException('Local catalogue read failed');
        }, E_WARNING);
        try {
            $config = extended_browser_config_from_file(EXTENDED_BROWSER_CONFIG_PATH);
            $diagnostics = array();
            $result = extended_browser_load($config, null, $diagnostics);
        } catch (Throwable $e) {
            $this->assert_true(false, 'Cannot read or validate the signed catalogue configuration.');
            return;
        } finally {
            restore_error_handler();
        }
        $active = 0;
        foreach ($result['sources'] as $index => $source) {
            if ($source['status'] === 'disabled') {
                continue;
            }
            $active++;
            $label = 'Catalogue ' . strval($index + 1);
            if ($source['status'] === 'verified') {
                $this->assert_true(true, $label . ' verified ' . strval($source['count']) . ' entries.');
            } else {
                $this->assert_true(false, $label . ' failed verification (' . ($diagnostics[$source['id']] ?? 'unavailable') . ').');
            }
        }
        if ($active === 0) {
            $this->state_check_skipped('No enabled catalogue sources.');
        } elseif (!defined('EXTENDED_CATALOGUE_HIGH_WATER_PATH') || EXTENDED_CATALOGUE_HIGH_WATER_PATH === null) {
            $this->state_check_skipped('No independent approval record configured. Rollback protection was not checked.');
        }
        if ($manual_checks && $active > 0) {
            $this->state_check_manual('Review the last catalogue refresh job. A valid local snapshot does not prove the last refresh succeeded.');
        }
    }

    /** Check prerequisites only. Never extract a package or delete staging files. */
    public function testUpdater($check_context, $manual_checks = false, $automatic_repair = false, $use_test_data_for_pass = null)
    {
        $this->assert_true(function_exists('sodium_crypto_sign_verify_detached'), 'Ed25519 verification requires Sodium.');
        if (defined('EXTENDED_REMOTE_ADDON_DOWNLOADS') && EXTENDED_REMOTE_ADDON_DOWNLOADS === true) {
            $curl = function_exists('curl_version') ? curl_version() : array();
            $this->assert_true(function_exists('curl_init') && defined('CURLOPT_RESOLVE') && in_array('https', $curl['protocols'] ?? array(), true), 'Remote addon downloads require cURL with HTTPS and address pinning.');
        }
        $this->assert_true(in_array('sha256', hash_algos(), true), 'SHA-256 package hashing is required.');
        $files = array('upgrader.php', 'data/files.bin', 'sources_custom/extended_version.php',
            'adminzone/pages/modules_custom/admin_extended_addons.php', 'sources_custom/extended_addon_catalogue.php',
            'sources_custom/extended_catalogue_high_water.php', 'sources_custom/extended_manifest_verify.php',
            'sources_custom/extended_registry_trust.php', 'sources_custom/extended_addon_browser.php',
            'sources_custom/extended_registry_admin_review.php', 'sources_custom/extended_addon_download.php');
        foreach ($files as $file) {
            $path = get_file_base() . '/' . $file;
            $this->assert_true(is_file($path) && is_readable($path) && @filesize($path) > 0, 'Required updater component must be readable and nonempty (' . basename($file) . ').');
        }
        require_code('extended_addon_download', true);
        $this->assert_true(function_exists('extended_verify_local_addon_package'), 'The local TAR validator must be available.');
        foreach (array('safe_mode_temp', 'data_custom') as $dir) {
            $path = get_custom_file_base() . '/' . $dir;
            $this->assert_true(is_dir($path) && is_writable($path), 'Updater working directory must be writable (' . $dir . ').');
        }
        foreach (array('upgrader.cms.tmp', 'upgrader.tmp') as $file) {
            if (file_exists(get_custom_file_base() . '/data_custom/' . $file)) {
                $this->state_check_manual('Upgrade staging files exist. Confirm upgrade status before starting another upgrade.');
                break;
            }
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
    public function testPHPVersion($check_context, $manual_checks = false, $automatic_repair = false, $use_test_data_for_pass = null)
    {
        // Check the Extended test matrix locally. This is not an upstream support-date check.
        $supported = PHP_VERSION_ID >= 80200 && PHP_VERSION_ID < 80600;
        $this->assert_true($supported, 'Extended tests PHP 8.2 through 8.5. Running PHP ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.');
    }

    /**
     * Run a section of health checks.
     *
     * @param  integer $check_context The current state of the website (a CHECK_CONTEXT__* constant)
     * @param  boolean $manual_checks Mention manual checks
     * @param  boolean $automatic_repair Do automatic repairs where possible
     * @param  ?boolean $use_test_data_for_pass Should test data be for a pass [if test data supported] (null: no test data)
     */
    public function testAdminAccountStaleness($check_context, $manual_checks = false, $automatic_repair = false, $use_test_data_for_pass = null)
    {
        if ($check_context != CHECK_CONTEXT__LIVE_SITE) {
            return;
        }

        $threshold = time() - 60 * 60 * 24 * intval(get_option('hc_admin_stale_threshold'));

        $admin_groups = $GLOBALS['FORUM_DRIVER']->get_super_admin_groups();
        $members = $GLOBALS['FORUM_DRIVER']->member_group_query($admin_groups);
        foreach ($members as $member) {
            $last_visit = $GLOBALS['FORUM_DRIVER']->mrow_lastvisit($member);

            if ($last_visit === null) {
                $this->state_check_manual('Review an administrator with no recorded visit.');
                continue;
            }
            $diff = display_time_period(time() - $last_visit);
            // Account changes require a separate administrator decision, even in repair mode.
            $this->assert_true($last_visit > $threshold, 'Review administrator inactivity (' . $diff . ').');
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
    public function testCopyrightDate($check_context, $manual_checks = false, $automatic_repair = false, $use_test_data_for_pass = null)
    {
        if ($check_context == CHECK_CONTEXT__INSTALL) {
            return;
        }

        $data = $this->get_page_content();
        if ($data === null) {
            $this->state_check_skipped('Could not download page from website');
            return;
        }

        if ((date('m-d') == '00-01') || (date('m-d') == '12-31')) {
            // Allow for inconsistencies around new year
            $this->state_check_skipped('Too close to new year to run check');
            return;
        }

        $current_year = intval(date('Y', tz_time(time(), get_server_timezone())));

        $year = null;
        $matches = array();
        if (preg_match('#(Copyright|&copy;|©).*(\d{4})[^\d]{1,10}(\d{4})#', $data, $matches) != 0) {
            $_year_first = intval($matches[2]);
            $_year = intval($matches[3]);
            if (($_year - $_year_first > 0) && ($_year - $_year_first < 100) && ($_year > $current_year - 10) && ($_year <= $current_year)) {
                $year = $_year;
            }
        } elseif (preg_match('#(Copyright|&copy;|©).*(\d{4})#', $data, $matches) != 0) {
            $_year = intval($matches[2]);
            if (($_year > $current_year - 10) && ($_year <= $current_year)) {
                $year = $_year;
            }
        }

        if ($year !== null) {
            $this->assert_true($year == $current_year, 'Copyright date seems outdated');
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
    public function testStaffChecklist($check_context, $manual_checks = false, $automatic_repair = false, $use_test_data_for_pass = null)
    {
        if ($check_context != CHECK_CONTEXT__LIVE_SITE) {
            return;
        }

        if (!$manual_checks) {
            return;
        }

        require_code('blocks/main_staff_checklist');

        $_hooks = find_all_hooks('blocks', 'main_staff_checklist');
        foreach (array_keys($_hooks) as $hook) {
            require_code('hooks/blocks/main_staff_checklist/' . filter_naughty_harsh($hook));
            $object = object_factory('Hook_checklist_' . filter_naughty_harsh($hook), true);
            if (is_null($object)) {
                continue;
            }
            $ret = $object->run();

            foreach ($ret as $r) {
                list(, $seconds_due_in, $num_to_do) = $r;

                if ($seconds_due_in !== null) {
                    $ok = ($seconds_due_in >= 0);
                    $this->assert_true($ok, 'Staff checklist items for [tt]' . $hook . '[/tt] due ' . (($seconds_due_in == -1) ? '(ASAP)' : display_time_period($seconds_due_in)) . ' ago');
                    break;
                }

                if ($num_to_do !== null) {
                    $ok = ($num_to_do == 0);
                    $this->assert_true($ok, 'Staff checklist items for [tt]' . $hook . '[/tt], ' . integer_format($num_to_do) . ' item(s)');
                    break;
                }
            }
        }
    }
}
