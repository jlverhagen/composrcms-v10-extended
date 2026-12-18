# Theme Debug access checks (#75)

December 17, 2026. Core audit branch, optional theme_debug addon.

Opening the diagnostic page previously replaced group theme grants. It now checks the same admin_themes page access used by the theme editor and rejects guests before listing themes. A delegated manager can inspect only themes available to that member. The optional Guest preview requires assume_any_member, Guest access to the start page and Guest access to the theme. It uses the fallback language's Guest name, as expected by the CMS identity switcher. The diagnostic intentionally requires a theme grant even when the normal zone default could be displayed without one.

The page no longer edits permissions. It cannot reconstruct permissions overwritten by older versions. Owners who used the old page should compare grants against a known-good backup before deciding whether to restore any. This change leaves the CSS analyser and Theme Wizard repair tool alone.

## Private verification

Four fresh W04 database and PHP-FPM copies ran under PHP 8.2, 8.3, 8.4 and 8.5. The only non-default themes available to the page were three synthetic fixtures. The stock default provided runtime templates. All versions passed syntax and runtime checks.

- Guest and an ordinary member could not open the page.
- The synthetic administrator saw diagnostics for all three fixtures. Only the public theme offered Guest preview. Its generated query resolved through the native identity switcher and theme resolver to the Guest account and intended theme. A restricted theme resolved to default for Guest.
- A delegated theme manager saw exactly two themes through a group grant and a member grant. The private theme and its diagnostic marker stayed hidden. The manager had no Guest switch link.
- The same requests returned the same preview links on repeat. Denying Guest access to the landing page removed the remaining Guest link.
- All group and member category access rows matched their starting snapshots. MariaDB triggers on both tables recorded zero inserts, updates or deletes. All tested files matched the candidate and the private PHP and database workers stopped.

These were private FastCGI tests with synthetic identities. No shared installation, live theme, browser session or signed catalogue was changed.

## Reproduction

Only use the isolated W04 environment. Set W to the private workspace, C to the Core checkout and B to a new private directory. Copy pages/minimodules_custom/theme_debug.php to candidate.php and docs/extended/probes/theme-75.py to test.py under B. Run docs/extended/probes/theme-75-run.sh with bash once per version (82, 83, 84, 85). Use new copies for each pass. The runner requires stopped W04 sources, network namespaces, socket-only MariaDB and disabled mail.
