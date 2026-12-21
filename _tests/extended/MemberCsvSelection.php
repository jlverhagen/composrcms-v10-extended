<?php
namespace Extended\Tests;

/**
 * Invoke only from an isolated, English-language CMS test bootstrap.
 * Use a fresh nonpersistent MariaDB connection with the sequence engine.
 * Temporary tables shadow the forum tables for the rest of this request.
 */
final class MemberCsvSelection
{
    public static function run(string $privateDataDir, string $engine, bool $legacy = false, bool $streams = false): array
    {
        $db = $GLOBALS['FORUM_DB'];
        if (!in_array($engine, ['MyISAM', 'InnoDB'], true)
            || $privateDataDir === '' || $db->query_value_if_there('SELECT @@datadir') !== $privateDataDir
            || !$db->query_value_if_there('SELECT @@skip_networking') || get_option('site_closed') !== '1'
            || addon_installed('nusearch') || addon_installed('sheet72_pack')
            || addon_installed('excel_support') || !is_guest(1)) {
            throw new \RuntimeException('Expected isolated fixture');
        }
        require_code('hooks/systems/tasks/download_member_csv');
        $file = (new \ReflectionClass(\Hook_task_download_member_csv::class))->getFileName();
        if ($file !== get_file_base() . '/sources/hooks/systems/tasks/download_member_csv.php') {
            throw new \RuntimeException('Expected installed Core task');
        }
        $p = $db->get_table_prefix();
        $db->query("CREATE TEMPORARY TABLE {$p}f_members (PRIMARY KEY (id)) ENGINE=$engine AS
            SELECT 7000+seq AS id, CAST(CONCAT('Test',LPAD(404-seq,4,'0')) AS CHAR(64) CHARACTER SET utf8mb4) AS m_username,
                IF(seq%4=0,7,8) AS m_primary_group, seq%2 AS m_allow_emails_from_staff, 1-seq%2 AS m_allow_emails
            FROM seq_1_to_403");
        $db->query("INSERT INTO {$p}f_members (id,m_username,m_primary_group,m_allow_emails_from_staff,m_allow_emails) VALUES (1,'Guest',7,1,0)");
        $db->query("CREATE TEMPORARY TABLE {$p}f_member_custom_fields (mf_member_id int PRIMARY KEY) ENGINE=$engine");
        $db->query("CREATE TEMPORARY TABLE {$p}f_group_members (gm_member_id int,gm_group_id int,gm_validated int) ENGINE=$engine");
        $db->query("INSERT INTO {$p}f_group_members VALUES (7001,7,1),(7002,7,0),(7004,7,1)");
        if ((int)$db->query_value_if_there("SELECT COUNT(*) FROM {$p}f_members") !== 404) {
            throw new \RuntimeException('Fixture count');
        }

        // Overlapping memberships exercise the per-member lookup at 500+ validated links.
        $db->query("INSERT INTO {$p}f_group_members SELECT 7000+seq,10,1 FROM seq_1_to_200");
        $db->query("INSERT INTO {$p}f_group_members SELECT 7000+seq,11,1 FROM seq_1_to_400");

        $job = new \Hook_task_download_member_csv();
        $counts = [];
        $hashes = [];
        $all = range(1, 403);
        $allowed = $legacy ? $all : range(1, 403, 2);
        $group = array_merge($legacy ? [1, 2] : [1], range(4, 400, 4));
        // An opted-in member with only a pending link must still be excluded.
        $db->query("INSERT INTO {$p}f_group_members VALUES (7003,12,0),(7005,12,1),(7006,12,1)");
        foreach ([
            [false, [], 'ID', $all],
            [true, [], 'ID', $allowed],
            [false, ['7'], 'ID', $group],
            [true, [7], 'ID', $legacy ? $group : [1]],
            [false, [7, 8], 'ID', $all],
            [true, [9], 'ID', []],
            [false, [], 'Username', array_reverse($all)],
            [true, [], 'Username', array_reverse($allowed)],
            [false, [10], 'ID', range(1, 200)],
            [true, [11], 'ID', $legacy ? range(1, 400) : range(1, 399, 2)],
            [false, [11], 'ID', range(1, 400)],
            [false, [10, 11], 'ID', range(1, 400)],
            [true, [7, 10, 11], 'ID', $legacy ? range(1, 400) : range(1, 399, 2)],
            [true, [12], 'ID', $legacy ? [3, 5, 6] : [5]],
            [false, [12], 'ID', $legacy ? [3, 5, 6] : [5, 6]],
            [true, ['7', '7'], 'ID', $legacy ? $group : [1]],
            [false, [12, 7], 'ID', array_merge($legacy ? [1, 2, 3, 4, 5, 6] : [1, 4, 5, 6], range(8, 400, 4))],
        ] as [$allow, $groups, $sort, $indices]) {
            $expected = [['ID', 'Username']];
            foreach ($indices as $n) {
                $expected[] = [(string)(7000 + $n), sprintf('Test%04d', 404 - $n)];
            }
            $fields = $sort === 'Username' ? ['ID'] : ['ID', 'Username'];
            [, $path] = $job->run($allow, 'csv', '', $fields, $groups, $sort)[1];
            $csv = fopen($path, 'rb');
            try {
                foreach ($expected as $i => $row) {
                    if (fgetcsv($csv, escape: '') !== $row) {
                        throw new \RuntimeException('CSV case ' . count($counts) . ' at ' . $i);
                    }
                }
                if (fgetcsv($csv, escape: '') !== false || !feof($csv)) {
                    throw new \RuntimeException('Unexpected CSV length');
                }
                if ($streams && $sort === 'ID') {
                    $out = tmpfile();
                    try {
                        $size = $job->write_member_csv($out, $allow, $fields, $groups, filesize($path));
                        if ($size !== filesize($path) || ftell($out) !== 0 || stream_get_contents($out) !== file_get_contents($path)) {
                            throw new \RuntimeException('Stream mismatch');
                        }
                    } finally {
                        fclose($out);
                    }
                }
                $counts[] = count($indices);
                $hashes[] = hash_file('sha256', $path);
            } finally {
                fclose($csv);
                unlink($path);
            }
        }
        if ($streams) {
            foreach ([[], ['ID', 'ID'], ['Unknown heading']] as $bad) {
                $out = tmpfile();
                try {
                    $job->write_member_csv($out, false, $bad, [], 512);
                    throw new \RuntimeException('Invalid headings accepted');
                } catch (\InvalidArgumentException $expectedError) {
                } finally {
                    fclose($out);
                }
            }
            $out = tmpfile();
            try {
                try {
                    $job->write_member_csv($out, false, ['ID'], [], 11);
                    throw new \RuntimeException('Limit not enforced');
                } catch (\OverflowException $expectedError) {
                    if (ftell($out) > 11 || !rewind($out)) {
                        throw new \RuntimeException('Invalid partial stream');
                    }
                }
                try {
                    $job->write_member_csv($out, false, ['ID'], [], 512);
                    throw new \RuntimeException('Nonempty stream accepted');
                } catch (\InvalidArgumentException $expectedError) {
                }
            } finally {
                fclose($out);
            }
            $db->query_update('f_members', ['m_username' => "Comma,\"quote\"\nCafé"], ['id' => 7001]);
            $out = tmpfile();
            try {
                $job->write_member_csv($out, true, ['Username'], [7], 512);
                if (fgetcsv($out, escape: '') !== ['Username'] || fgetcsv($out, escape: '') !== ["Comma,\"quote\"\nCafé"]
                    || fgetcsv($out, escape: '') !== false) {
                    throw new \RuntimeException('Quoted or single-column data changed');
                }
            } finally {
                fclose($out);
            }
            $db->query_update('f_members', ['m_username' => 'Test0403'], ['id' => 7001]);
        }
        return ['counts' => $counts, 'hashes' => $hashes, 'task' => hash_file('sha256', $file)];
    }
}
