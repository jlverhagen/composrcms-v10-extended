<?php
// Trusted private overlay for #72. Never load policy from an incoming archive.
// One managed package and its mutually exclusive predecessors only.
final class ExtendedAddonPolicy
{
    public const PACKAGE = 'sheet72_pack';
    public const MINIMUM = '2026.12.1-alpha.42';
    public const API_FIELD = 'spreadsheet_install_api';
    public const API = 2;
    public const ZONE = 'adminzone';
    public const MODULE = 'admin_sheet72_pack';
    public const PRIVATE_DIR = 'sheet72-private';
    public const MARKER = 'sheet72-maintenance.tmp';
    public const RUN = 'sheet72_run';
    public const GUARDED = 'sheet72_guarded';

    // Ambiguous legacy paths require manual review. Never load or remove them.
    public const PATHS = array(
        'excel_support' => array(
            'sources_custom/files2.php',
            'sources_custom/files_spout.php',
            'sources_custom/spout',
        ),
        self::PACKAGE => array(
            'sources_custom/sheet72_pack_adapter.php',
            'sources_custom/sheet72_pack_csv.php',
            'sources_custom/sheet72_pack_recovery.php',
            'sources_custom/sheet72_pack_scratch.php',
            'sources_custom/sheet72_pack_workbook.php',
            'sources_custom/hooks/systems/tasks/sheet72_pack.php',
            'sources_custom/hooks/systems/cron/sheet72_pack.php',
            'adminzone/pages/modules_custom/admin_sheet72_pack.php',
        ),
    );

    public static function payload(): array
    {
        return array_merge(self::PATHS[self::PACKAGE], [
            'sources_custom/hooks/systems/addon_registry/' . self::PACKAGE . '.php',
        ]);
    }
}
