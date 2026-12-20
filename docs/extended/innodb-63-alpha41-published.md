# Core #63 | Published alpha.41 and Health Check

## 2026-12-19 acceptance

Release 2026.12.1-alpha.41 at bfe07e01 (PR #292). All six uploaded files matched the GitHub SHA-256 digests. The archive verifier counted 6,266 core files, 6,265 upgrader files and 6,265 integrity entries. Private published-package logs recorded four fresh installs, an installer guard pass and eight alpha.40 upgrades across PHP 8.2 through 8.5. Six MyISAM and six InnoDB installations each reported 207 tables on the intended engine. The four fresh installs reported 152 FULLTEXT indexes each. See the separate candidate report for the wider prepublication matrix.

The shared Admin Dashboard showed alpha.41 and closed status. The upgrader decache action succeeded. The closed flag was 1 and no InnoDB option row was set. Of 248 tables, 246 were MyISAM. Both InnoDB Sales Portal tables dated to November 12. The NuSearch cron hook was absent. No indexing or conversion was requested or started.

Compared PHP paths from the manual installer excluding paths beginning with install, data_custom/ and sources_custom/. All 2,002 present files matched byte for byte. None of the 270 absent files had an installed addon file registration. This is a scoped PHP comparison, not an integrity scan of custom code or non-PHP assets.

## Optional Health Check follow-up

The candidate hook checks exact physical engine metadata on the writer, permits automatic REPAIR only for confirmed MyISAM, and evaluates the final repair status. Failed or unavailable metadata leaves the finding unresolved. No shared repair or addon update was performed.

Run php docs/extended/probes/health-check-repair-test.php and php docs/extended/probes/innodb-maintenance-test.php from Core. Each of PHP 8.2, 8.3, 8.4 and 8.5 passed 15 hook cases and 12 Core regression cases. A separate socket-only MariaDB 10.5.29 fixture used the actual candidate hook with a mysqli adapter and two populated disposable tables per PHP version. Healthy checks issued no repair. Injected CHECK failures led to one real MyISAM repair and no InnoDB repair. Both rows survived. No deliberate corruption. The instance was stopped.

Keep automatic repair disabled on mixed and InnoDB sites pending signed addon packaging and installed acceptance. This change is outside alpha.41. Keep #63 open for broader acceptance and the migration decision.
