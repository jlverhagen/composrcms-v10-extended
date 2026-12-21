<?php
// Core owns this contract. Never load it from an incoming addon.
// Reserved for the first export-only package. No release is approved yet.
final class ExtendedAddonPolicy
{
    public const PACKAGE = 'member_xlsx_export';
    public const LAST_UNSUPPORTED = '2026.12.1-alpha.42';
    public const API_FIELD = 'extended_install_api';
    public const API = 1;
    public const CORE_FILES = ['sources/hooks/systems/tasks/download_member_csv.php'];
    // Reviewed archive SHA-256 => exact addon version. Keep empty until signed
    // catalogue, package and installed acceptance all agree.
    public const ARCHIVES = [];
    public const CORE_VERSIONS = [];
    public const RETIRED = ['sources_custom/sheet72_pack_csv.php'];

    public static function supported(): bool
    {
        foreach (array_unique([get_file_base(), get_custom_file_base()]) as $root) {
            foreach (array_merge(self::RETIRED, ['sources_custom/hooks/systems/tasks/download_member_csv.php']) as $path) {
                if (file_exists($root . '/' . $path) || is_link($root . '/' . $path)) {
                    return false;
                }
            }
        }
        $task = get_file_base() . '/' . self::CORE_FILES[0];
        if (!is_readable($task)) {
            return false;
        }
        require_code('hooks/systems/tasks/download_member_csv');
        return Hook_task_download_member_csv::STREAM_API === 1
            && method_exists(Hook_task_download_member_csv::class, 'write_member_csv');
    }
    public const ZONE = 'adminzone';
    public const MODULE = 'admin_member_xlsx_export';
    public const PRIVATE_DIR = 'extended-addon-private';
    public const MARKER = 'extended-addon-maintenance.tmp';
    public const RUN = 'extended_addon_run';
    public const GUARDED = 'extended_addon_guarded';

    // Ambiguous legacy paths require manual review. Never load or remove them.
    public const PATHS = array(
        'excel_support' => array(
            'sources_custom/files2.php',
            'sources_custom/files_spout.php',
            'sources_custom/spout',
        ),
        'sheet72_pack' => array(
            'sources_custom/sheet72_pack_adapter.php',
            'sources_custom/sheet72_pack_csv.php',
            'sources_custom/sheet72_pack_recovery.php',
            'sources_custom/sheet72_pack_scratch.php',
            'sources_custom/sheet72_pack_workbook.php',
            'sources_custom/hooks/systems/tasks/sheet72_pack.php',
            'sources_custom/hooks/systems/cron/sheet72_pack.php',
            'adminzone/pages/modules_custom/admin_sheet72_pack.php',
        ),
        self::PACKAGE => array(
            'sources_custom/member_xlsx_export_adapter.php',
            'sources_custom/member_xlsx_export_recovery.php',
            'sources_custom/member_xlsx_export_scratch.php',
            'sources_custom/member_xlsx_export_workbook.php',
            'sources_custom/hooks/systems/tasks/member_xlsx_export.php',
            'sources_custom/hooks/systems/cron/member_xlsx_export.php',
            'adminzone/pages/modules_custom/admin_member_xlsx_export.php',
        ),
    );

    public static function accepts(array $entries, ?array $selection, string $archive, string $version): bool
    {
        $expected = self::payload();
        $actual = array_column($entries, 'path');
        $full = array_merge($expected, ['addon.inf']);
        sort($expected);
        sort($actual);
        sort($full);
        if ($selection !== null) {
            sort($selection);
            if ($selection !== $expected && $selection !== $full) {
                return false;
            }
        }
        if ($actual !== $full || !is_file($archive) || (self::ARCHIVES[hash_file('sha256', $archive)] ?? null) !== $version) {
            return false;
        }

        $db = $GLOBALS['SITE_DB'];
        $previous = $db->query_select_value_if_there('addons', 'addon_version', ['addon_name' => self::PACKAGE]);
        $installed = $previous !== null;
        if ($installed && version_compare((string)$previous, $version, '>')) {
            return false;
        }
        if (!$installed && $db->query_select('addons_files', ['id'], ['addon_name' => self::PACKAGE], '', 1)) {
            return false;
        }
        foreach ($expected as $path) {
            $owners = $db->query_select('addons_files', ['addon_name'], ['filename' => $path]);
            $file = get_custom_file_base() . '/' . $path;
            if (is_link($file) || ($installed
                ? (count($owners) !== 1 || $owners[0]['addon_name'] !== self::PACKAGE || !is_file($file))
                : ($owners || file_exists($file)))) {
                return false;
            }
        }
        return true;
    }

    public static function payload(): array
    {
        return array_merge(self::PATHS[self::PACKAGE], [
            'sources_custom/hooks/systems/addon_registry/' . self::PACKAGE . '.php',
        ]);
    }
}
