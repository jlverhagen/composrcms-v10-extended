# Maintaining the Spanish and Tamil language packs

Both packs are partial community translations. English fallback is expected for missing strings. An existing empty key can be meaningful, such as `date_withinweek_joiner`. Keep the English fallback available. Do not infer translation quality from the number of keys.

## Where the translations came from

The v10 registry descriptions record Transifex as the original source. Extended reviews changes in the Core repository. There is no scheduled Transifex refresh or guarantee that a CMS release will include new translations. The ES registry keeps the existing contributor list. The [first Tamil registry](https://github.com/jlverhagen/composrcms-v10-extended/commit/fe2080d23b020bad185b6ac56185c098a14a1d3d) credited Rajesh Kumar. A [later pack refresh](https://github.com/jlverhagen/composrcms-v10-extended/commit/aff6377e5177218f9c635229fba6c1a9504709e5) changed the author to unknown. Neither record establishes who reviewed the current pack.

## Reproduce the comparison

From a clean Core checkout, record `git rev-parse HEAD` and run

```sh
python3 tools/extended/language_inventory.py
python3 tools/extended/language_inventory.py --review
python3 tools/extended/language_inventory.py --json > language-inventory.json
python3 -m unittest discover -s tools/extended -p test_language_inventory.py
php tools/extended/test_language_dates.php --require-locales
```

Use Python 3.9+ and PHP 8.2–8.5. The date probe is standalone. It passes literal pack settings to the native Core formatter in UTC and checks the C locale plus Spanish and Tamil system locales. Without the strict flag an unavailable system locale prints SKIP. Check the actual locale names in the output. This probe does not test browser rendering or install the packs.

The inventory reads literal paths from each language registry. The payload fingerprint hashes sorted lines of lowercase SHA-256, two spaces, repository path and LF, including the registry. It differs from the archive checksum. File contents must decode as UTF-8 for INI comparison. Keys are case-sensitive single-line entries from [strings]. Values can contain equals signs. Duplicate entries fail the check.

For each listed INI filename, take the union of the matching `lang/EN` and `lang_custom/EN` keys, preferring custom values on overlap. This measures repository coverage. An installation can have a different set of addons. Missing counts English-only keys and orphan counts pack-only keys. Matched includes empty and identical values. The review list compares sets of literal numeric tokens such as `{1}`. Reordering, repetition, Tempcode behavior and the correctness of words require separate review.

### Baseline at 9db8b284

| Pack | Files | INI | Pack entries | English keys | Matched | Missing | Orphans | Placeholder flags |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| ES | 131 | 107 | 5,187 | 10,130 | 5,172 | 4,958 | 15 | 34 |
| TA | 115 | 98 | 3,216 | 9,806 | 3,216 | 6,590 | 0 | 18 |

Each pack has two empty values. These denominators exclude English files with no matching pack file. Do not publish them as whole-CMS percentages. The December 1 report used a different reference snapshot. Taking only the custom English file where both exist reproduces the earlier 32/16 placeholder and 140/86 orphan counts. Including base English quiz strings adds two review items per language. Both translated QUIZ_MISTAKE_EXPLAINED variants include {3}. Check the quiz feedback policy and the arguments passed by `sources/quiz.php` before changing either.

### Ownership and review queue

The JSON field `outside_pack` lists 40 ES and 9 TA INI files outside the two registries. It says nothing about their presence in other addons or installers. For example, `lang_custom/ES/member_comments.ini` has an apparently truncated forum name. Neither registry for language_ES or member_comments lists it. Confirm the text and choose a single package owner before adding it. Keep local edits and historical keys until usage and upgrade behavior have been checked.

## Contributing and accepting an update

1. Open a Core PR referencing #170. Identify the language, files, original source and revision, permission to redistribute, credit preferences and fluent reviewer. Keep UTF-8, key names, formatting tags and intended empty values intact.
2. Compare both inventories. For each changed placeholder inspect the English text and caller, then render with distinct sample values. Record why each difference is intentional or corrected. Start with ES NOT_USERNAME, _EDIT_MENU and EDITING_CONTENT_IN_LANGUAGE_STAFF, plus TA _PAID_SUBSCRIPTION_STARTED, _CALENDAR_SPECIFIC and CALENDAR_SPECIFIC_WEEK. Check Spanish dictionary settings with a speaker and the installed spell-check backend.
3. Test regular, verbose and yearless dates across PHP versions. ES uses UTF-8 locale names and a 24-hour clock. The old %k appended the hour to the day and %i could print literally. TA avoids the English %o suffix, which left “3rd” in Tamil output. Confirm preferred formats with speakers.
4. Use disposable installs for English fallback, Extended catalogue strings, Tamil glyphs, fonts, mobile wrapping and default Comcode pages. Check dated links and local policies before proposing page changes. Never replace an existing site's content to run these checks.
5. For pages sharing a codename across languages, use a disposable installation with multilingual content enabled. Alternate ES and TA on cold and warm requests and verify body and interface separately. In single-language mode the page cache can reuse one body across languages. Use distinct page names there. See [installed evidence](php-w15-languages-109.md). Do not change an existing site's database mode as part of a translation update.
6. Build both packages privately with the Hub publisher, compare payloads and report checksums, PHP versions, missing locales, reviewer decisions and remaining gaps. Publication is a separate release decision.

## Technical review of the 52 flags at ee480860 (#170)

* Both packs now use the catalogue title in slot 3 (the mail caller supplies no fourth value), literal club labels, the username in manual reset instructions, and the rejected phrase or symbol in validation feedback. Duplicate submission prompts show elapsed time and the proceed action. In both quiz formats the caller supplies the correct answer as 3, but the English explained variants intentionally omit it. Show the submitted answer and explanation without introducing a separate answer disclosure.
* ES restores the activity and leader links, member ID in the comment quote and closing bold tag, uninstall links, username, staff language switch, menu ID, digest site, notification type and theme codename. The RSS parser supplies just the error. Keep the shopping greeting because the caller supplies the display name as 2. The fourteen staff tips use the brand and relevant support URLs from main_staff_tips. Two tips had drifted to unrelated actions.
* TA repairs the three malformed calendar owner tokens and the upload filename, restores the reciprocal friendship URL, group and site details, subscriber sign-off, fatalistic-mode control and staff chat context. Invite mail must use the join URL in 4, not the recommendation target in 2.
* The Spanish dictionary variant matches the dictionary so sources/spelling.php passes an empty spelling selector. Both regular and verbose joiners end with a literal space in each language. Preserve it when editing. Keep both empty values per pack. The installation redirect string also has an empty English value. The within-week joiner is deliberately empty.
* The remaining 15 ES-only keys span legacy UI, configuration, date, map, tip and upgrade strings. Retain them. No other literal addon registry claims the 40 ES and 9 TA files outside the packs. The corrected ES member_comments.ini belongs with Spanish translations once safe adoption of unregistered files is verified. Its English counterpart belongs to member_comments. No package boundary changes here. See #317 for upgrade, speaker, dictionary, mobile and default page follow-up. The packaged privacy, guide and administration texts contain examples and older external URLs. Review them locally before use.

Run the tests above and the header regression with `php tools/extended/test_header_menu_language.php`. Only the ES shopping greeting should currently appear in the placeholder report. Any new difference needs an explicit caller review.
