<?php
// Run only with the CLI. No CMS bootstrap, network or real storage.
if (PHP_SAPI !== 'cli') exit(2);
error_reporting(E_ALL);
set_error_handler(function ($n, $s) { throw new ErrorException($s, 0, $n); });
function check275($ok) { if (!$ok) throw new RuntimeException('Failed dashboard fixture'); }
class DashboardStore {
    public $rows = [];
    public function create_table($t, $fields) { $this->rows[$t] = []; }
    public function query_insert($t, $row) { $this->rows[$t][] = $row; }
    public function query_select($t) { return $this->rows[$t]; }
    public function query_delete($t) { $this->rows[$t] = []; }
}
function get_base_url() { return 'https://example.invalid'; }
function get_site_name() { return 'Owner'; }
function require_lang($n) {}
function do_lang($n) { return $n; }
function post_param_string($n, $default) { return $GLOBALS['edit']; }
function fixup_protocolless_urls($link) { return $link; }
function decache($name) {}
function log_it($name) {}
function get_block_ajax_submit_map($map) { return ''; }
function get_self_url() { return '/adminzone/'; }
function do_template($name, $map) { return $map; }
$SITE_DB = new DashboardStore();
require $argv[1] . '/sources/blocks/main_staff_website_monitoring.php';
require $argv[1] . '/sources/blocks/main_staff_checklist.php';
(new Block_main_staff_checklist())->install();
$tasks = implode("\n", array_column($SITE_DB->rows['staff_checklist_cus_tasks'], 'task_title'));
check275(str_contains($tasks, 'uptimerobot.com') && str_contains($tasks, 'search.google.com'));
check275(!str_contains($tasks, 'compo.sr') && !str_contains($tasks, '<iframe'));
$block = new Block_main_staff_website_monitoring();
$block->install();
$edit = null;
$before = $SITE_DB->rows;
$view = $block->run([]);
check275($before === $SITE_DB->rows && $view['SITES_BEING_WATCHED'] === [get_base_url() => get_site_name()]);
$edit = "https://one.invalid\nhttps://two.invalid/?q=a=Two";
$view = $block->run([]);
check275($view['SITES_BEING_WATCHED'] === ['https://one.invalid' => 'https://one.invalid', 'https://two.invalid/?q=a' => 'Two']);
$edit = null;
check275($block->run([])['GRID_DATA'] === $view['GRID_DATA']);
echo PHP_VERSION . " PASS\n";
