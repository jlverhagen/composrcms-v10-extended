<?php
// Core owns this contract. Never load it from an incoming addon.
// Only the matching alpha.44 test package can use this contract.
final class ExtendedAddonPolicy
{
    public const PACKAGE = 'member_xlsx_export';
    public const LAST_UNSUPPORTED = '2026.12.1-alpha.42';
    public const API_FIELD = 'extended_install_api';
    public const API = 1;
    public const CORE_FILES = ['sources/hooks/systems/tasks/download_member_csv.php'];
    // SHA-256 and version of the reviewed Hub TAR. Rebuild for every Core target.
    public const ARCHIVES = ['1ed42f1acbf567d261d730378098acf8dd2540cd36c60f38b54e8e78fee5c221' => '10.02'];
    public const CORE_VERSIONS = ['2026.12.1-alpha.44'];
    public const RETIRED = ['sources_custom/sheet72_pack_csv.php'];

    // One reviewed Core target per artifact until a range is rehearsed.
    public static function contract(string $target): array
    {
        return [
            'distribution' => 'composrcms-v10-extended', 'minimum' => $target, 'maximum' => $target,
            'install_api' => self::API, 'csv_stream_api' => 1, 'schema' => 2, 'scope' => 'export',
            'dependencies' => [], 'conflicts' => ['excel_support', 'sheet72_pack'],
        ];
    }

    public static function metadata(string $target, string $version): array
    {
        $contract = self::contract($target);
        return [
            'name' => self::PACKAGE, 'version' => $version,
            'extended_distribution' => $contract['distribution'],
            'min_cms_version' => $target, 'max_extended_version' => $target,
            self::API_FIELD => (string)self::API, 'member_csv_stream_api' => (string)$contract['csv_stream_api'],
            'extended_scope' => $contract['scope'], 'extended_schema' => (string)$contract['schema'],
            'dependencies' => '', 'requires_absent' => implode(',', $contract['conflicts']),
            'incompatibilities' => implode(',', $contract['conflicts']), 'finalise_registration' => '1',
        ];
    }

    public static function matchesMetadata(array $info): bool
    {
        $target = $info['min_cms_version'] ?? null;
        $version = $info['version'] ?? null;
        if (!is_string($target) || !is_string($version) || $version === '') {
            return false;
        }
        foreach (self::metadata($target, $version) as $key => $value) {
            if (($info[$key] ?? null) !== $value) {
                return false;
            }
        }
        return PHP_VERSION_ID >= 80200 && PHP_VERSION_ID < 80600 && extension_loaded('zip');
    }

    // Called only after normal signature, validity and source checks.
    public static function catalogueIssue(string $source, array $entry): ?string
    {
        $contract = $entry['extended_compatibility'] ?? null;
        $target = $contract['minimum'] ?? null;
        if ($source !== 'extended-hub' || $entry['id'] !== self::PACKAGE || !is_string($target)
            || $entry['cms_compatibility']['minimum'] !== '10.0.52' || $entry['php_compatibility']['minimum'] !== '8.2') {
            return 'Unsupported export source or compatibility metadata';
        }
        $expected = self::contract($target);
        ksort($expected);
        ksort($contract);
        if ($contract !== $expected) {
            return 'Incompatible export scope, dependencies, schema or API';
        }
        if ((self::ARCHIVES[$entry['sha256']] ?? null) !== $entry['version']
            || !in_array($target, self::CORE_VERSIONS, true)) {
            return 'No approved export build for this Core version';
        }
        if (!addon_package_version_supported(self::metadata($target, $entry['version']))) {
            return 'Core version, CSV stream, ZIP or installer support unavailable';
        }
        if (addon_install_exclusion(self::PACKAGE, []) !== null) {
            return 'Existing spreadsheet files or registration require review';
        }
        return null;
    }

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

    public const RECEIPT = 'member_xlsx_export_schema';

    // Bind completed registration to the physical and CMS schema, never to
    // changing statistics (index cardinality, next id) or exported data.
    public static function schemaReceipt($db): ?string
    {
        $shape = [2, $db->get_table_prefix()];
        foreach (['grants', 'jobs'] as $suffix) {
            $table = self::PACKAGE . '_' . $suffix;
            if (!$db->table_exists($table, true)) {
                return null;
            }
            $full = $db->get_table_prefix() . $table;
            $engine = $db->query_value_if_there("SELECT ENGINE FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='" . db_escape_string($full) . "'");
            if ($engine === null) {
                return null;
            }
            $columns = [];
            foreach ($db->query('SHOW FULL COLUMNS FROM ' . $full) as $row) {
                $columns[] = [$row['Field'], $row['Type'], $row['Null'], $row['Default'], $row['Extra'], $row['Collation']];
            }
            $keys = [];
            foreach ($db->query('SHOW INDEX FROM ' . $full) as $row) {
                $keys[] = [$row['Key_name'], $row['Seq_in_index'], $row['Column_name'], $row['Non_unique'],
                    $row['Sub_part'], $row['Index_type'], $row['Collation']];
            }
            sort($keys);
            $shape[] = [$engine, $columns, $keys,
                $db->query_select('db_meta', ['m_name', 'm_type'], ['m_table' => $table], ' ORDER BY m_name'),
                $db->query_select('db_meta_indices', ['i_name', 'i_fields'], ['i_table' => $table], ' ORDER BY i_name')];
        }
        return '2:' . hash('sha256', serialize($shape));
    }

    // Check before extraction and again under the module migration lock.
    public static function canInstallData($db): bool
    {
        $name = self::PACKAGE;
        if ($db->query_select('task_queue', ['id'], ['t_hook' => $name], '', 1)
            || $db->query_select('values', ['the_name'], null,
                "WHERE the_name IN ('member_xlsx_export_migration','member_xlsx_export_bridge') OR LEFT(the_name,26)='member_xlsx_export_review_'", 1)) {
            return false;
        }
        $receipt = $db->query_select_value_if_there('values', 'the_value', ['the_name' => self::RECEIPT]);
        if ($receipt === null) {
            foreach ([$name . '_grants', $name . '_jobs'] as $table) {
                if ($db->table_exists($table, true)
                    || $db->query_select('db_meta', ['m_name'], ['m_table' => $table], '', 1)
                    || $db->query_select('db_meta_indices', ['i_name'], ['i_table' => $table], '', 1)) {
                    return false;
                }
            }
            return true;
        }
        return $receipt === self::schemaReceipt($db)
            && !$db->query_select($name . '_grants', ['owner_id'], null, 'WHERE enabled<>0', 1)
            && !$db->query_select($name . '_jobs', ['id'], null,
                "WHERE LENGTH(job_payload)<>0 OR BINARY job_state NOT IN ('expired','failed','too_large','denied','cancelled')", 1);
    }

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
        if (!$installed && (!self::canInstallData($db)
            || $db->query_select('modules', ['module_version'], ['module_the_name' => self::MODULE], '', 1)
            || $db->query_select('addons_dependencies', ['addon_name'], ['addon_name' => self::PACKAGE], '', 1)
            || $db->query_select('addons_files', ['id'], ['addon_name' => self::PACKAGE], '', 1))) {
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
