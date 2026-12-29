# Transliteration compatibility review (#223)

## Decision for this batch

Keep the installed engine, existing mappings, URL records and administrator
settings unchanged. The optional addon is a legacy UTF-8 table fallback for
the two-argument Core call. It ignores the rule string. It does not implement
ICU rule evaluation, locale-specific behavior or an equivalent PHP intl API.
The startup hook defers to an existing function. Without either provider,
Core has separate iconv and German substitution paths outside this matrix.

## Evidence on 28 December 2026

Private CLI probes at 7d94a647 ran in fresh processes on PHP 8.2.37,
8.3.38, 8.4.29 and 8.5.14. All eight isolated and eight installed
combinations passed. Native runs used real intl with ICU 78.3. Each
fallback run omitted intl entirely. No system PHP settings were changed.

| Fixture | Table fallback | ICU 78.3 |
| --- | --- | --- |
| CAFÉ through Core transliterate_string | CAFE | cafe |
| CAFÉ through _generate_moniker | cafe | cafe |
| Щука through _generate_moniker | shchuka | suka |
| Second resource titled Cafe in the same test scope | cafe-2 | cafe-2 |

Core requests Any-Latin, Latin-ASCII and Lower() in character_sets.php.
The later lowercase pass in urls2.php accounts for the first matching
stem. Changing engines can still change the stem for the same title.
The Cyrillic result records one ICU version, not a linguistic standard.

The private MyISAM probe exercised suggest_new_idmoniker_for on a synthetic
page. Repeating the first title created no additional record. Renaming it
to Tea deprecated cafe. Switching back reactivated cafe without moving
cafe-2. A stored manual choice survived another automatic suggestion.
The probe removed its scoped rows and an independent count found zero left.
These were sequential calls in one process per configuration. They do not
establish HTTP routing, redirect behavior or concurrent uniqueness.

## Reproducing the checks

Run docs/extended/probes/transliteration-223.php with argument fallback
under PHP -n and intl under PHP with the extension enabled. It loads the
actual hook and Core functions with short plain-text fixtures and minimal
service substitutes. It fails if the requested engine is absent.

The installed probe transliteration-223-installed.php deliberately reuses
the closed synthetic translation221 MyISAM fixture described in
[the translation review](translation-221.md). Use its private socket,
non-root owner and isolated network namespace. Keep PHP mail disabled,
sendmail_path=/bin/false, allow_url_fopen=0 and session storage private.
Keep cURL loaded for unrelated CMS bootstrap dependencies. For fallback
use a process-only PHP_INI_SCAN_DIR with the normal modules except intl.
Run once per engine with the same arguments as above. It invokes the startup
hook explicitly, overrides only request-local options and writes temporary
moniker records. Never run it against an existing user site.

## Provenance and remaining review

The registry points to the Artistic licence of
[Behat Transliterator](https://github.com/Behat/Transliterator).
The vendored class instead identifies Doctrine 1.2.3 material and an
LGPL notice, credits Konsta Vesterinen, Jonathan H. Wage and Henri Sivonen's
UTF-8 work, and describes a port of Sean M. Burke's Text::Unidecode
with a 0.04 reference. The CMS integration files carry CPAL headers.
These are source notices, not a finding that one licence covers all files.
The archived upstream project does not identify the exact imported snapshot.
Retain all notices pending a file-level comparison of the class, validator
and banks against historical sources. Do not infer redistribution terms
from a modern upstream branch alone.

The earlier [W15 evidence](php-w15-transliteration-2026-12-03.json)
covers 44,636 stored non-ASCII entries and truncated UTF-8. This batch
does not replace that exhaustive comparison. Before any mapping change,
check cross-request resolution of active and deprecated paths, reuse of
deprecated names by another resource, nested scopes, concurrent creation,
manual choices and cross-engine edits with a reversible migration plan.
Packaged install/removal and FPM/browser routing are also outstanding.
