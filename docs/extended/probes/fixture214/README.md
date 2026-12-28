# Disposable catalogue fixture generator (Core #214)

## Closure review

The proposed scope for [Core #214](https://github.com/jlverhagen/composrcms-v10-extended/issues/214) is a developer CLI for one dedicated, non-commerce catalogue on an isolated stock installation. The operator provisions the installation, catalogue and category. The tool generates unvalidated entries. It makes no claim about throughput or performance.

| Issue requirement | Evidence and boundary |
| --- | --- |
| Disposable instance and acknowledgement | Before CMS bootstrap the CLI checks the private checkout, non-root owner, socket, database location, marker and isolation settings. Preview and apply are separate. The operator must still supply a trusted checkout and exclusive instance. |
| Discovery | The installed CLI resolves category, addon records, available columns and field IDs. It checks every field against the supported text profile. |
| Bounded and repeatable generation | The seed and profile identify the plan. Zero validates only. The 1,000-entry maximum was exercised offline. Installed testing reached 51 entries across two pages and multiple processes. |
| Side effects and settings | The CLI requires isolated networking and disabled PHP mail. The entries are unvalidated and mass import mode is process-local. No persistent configuration override needs restoring. Provisioning sets the private site closed separately. |
| Ownership and cleanup | One ordinal per confirmation. The journal, expected values and stored rows must agree. Changed, unowned and ambiguous entries remain in place. |
| Release boundary | The historical loader and registry remain excluded under the [existing publication decision](../../php-w15-stress-test-exclusion-2026-12-03.json). This directory adds no addon, web interface, scheduler, installation step or Hub selection. |

### Profile decisions

| Profile | Coverage |
| --- | --- |
| Plain short and long text with empty options | Installed acceptance used a short title and long body on MyISAM, PHP 8.2–8.5. Offline tests also cover single-type and mixed profiles at 1 and 32 fields, nonsequential IDs, and refusal at 33 fields. |
| Stock contacts, links, projects and FAQs | Unsupported field types include pictures, URLs, translated text, integers and member references. The installer snapshot had no stock catalogue matching the supported profile. Synthetic tests exercise rejection by field type. |
| Products, shopping carts and orders | Commerce categories are rejected on the installed path. Product-specific field mapping, order state and payment effects require a separate design. |
| Other historical workloads | Accounts, authors, points, groups, relationships, subscriptions, forums, chat, tickets, content trees, media, polls, quizzes, calendar, banners, pages, logs and statistics are outside this generator. No legacy path is called as a fallback. |

Expanding a profile would require its own discovery, ownership, notification and cleanup tests. The merge decision can be made independently of any future profile work.

### Recovery limits for reviewers

A pending operation blocks new writes until reconciled. An intent alone can only be preserved. This retires the key without adopting or deleting a row. An old completion without a receipt cannot be selectively removed. A partial table deletion, torn journal, changed schema or conflicting content may require retaining the entire disposable batch for manual inspection. The supported recovery case is a local process interruption with the database and durable journal available together. Independent writers, additional addon references, machine power loss, storage corruption and InnoDB recovery have not been qualified.

The installed evidence below applies to the runtime at `dd290ed0`. The closure review changes only this document and offline tests. It does not repeat the installed matrix.

## Offline planning

The plan.py probe accepts an offline metadata snapshot on standard input and prints one JSON page on standard output. It has no apply or cleanup command. It never loads Composr, contacts a server, alters settings or calls the retired stress_test loader. The legacy publication exclusion continues to apply.

Run from this directory with Python 3.11 or newer and the supplied synthetic example.

```sh
python3 -B test_plan.py -v
python3 -B plan.py --ack-disposable --seed trial --target 2 < example.json
python3 -B plan.py --ack-disposable --seed trial --target 75 < example.json
```

For the last example, repeat with the same input and arguments, adding `--offset 50 --resume RUN` where RUN is the first page's run value. The next offset counts entries already planned. A null next value marks the end. A target of zero validates metadata and yields an empty page. Targets allow 0 through 1,000 entries, at most 50 per page. Inputs are limited to 64 KiB and 32 fields. No output page is emitted on validation failure.

## Input and scope

Use only synthetic metadata. The instance and seed are opaque labels. The category represents one selected catalogue_categories row. Supply its id and c_name, plus every matching catalogue_fields row projected to id, c_name, cf_type and cf_options. The initial profile accepts plain short_text and long_text fields with empty options. All fields receive synthetic text, including optional fields. Unsupported fields reject the entire plan. No product, cart, member or forum profile is implemented.

Core's actual_add_catalogue_entry in sources/catalogues2.php resolves a category to its catalogue and uses field IDs as map keys. The plan reflects that convention. Keys and generated values are stable across reordered input and page boundaries. Changes to the snapshot identity, target, seed or supported field schema invalidate the resume identity.

## Installed catalogue generator

The separate installed.php CLI uses the offline planner internally. It accepts only a trusted fresh stock checkout on a private Linux test host. It is a developer probe outside the addon payload. Neither a JSON snapshot nor a plan digest establishes that a site is disposable.

### Provisioning contract

Use an empty private directory created with `mktemp -d /var/tmp/fixture214.XXXXXX`, mode 0700, owned by an unprivileged disposable account (tested with nobody). Put a clean trusted checkout in its core subdirectory. Keep the whole workspace outside all served directories. Never copy an existing site's configuration or data. Use a fresh network namespace with only loopback for the database, PHP and test process. Do not run a web server, scheduler or mail worker. The checks protect against accidental targeting. They assume a trusted checkout, provisioning operator and filesystem.

1. Initialize a separate MariaDB data directory at db, with networking disabled, absolute socket path db.sock under the private directory and MyISAM as default. Use local socket authentication for nobody. Create an empty fixture214 database and load stock core/install.sql into it exactly once. This SQL replaces tables and must never run on an existing installation.
2. Create a private instance file in the workspace containing 32 random lowercase hexadecimal characters. Create a separate unprefixed MyISAM table `fixture_guard (instance char(32) primary key)` and insert only this marker. Set the disposable cms_config row for site_closed to c_value 1 and c_set 1 before first bootstrap. On the empty stock profile the other values are an empty c_value_trans and c_needs_dereference 0.
3. Render core/_config.php.template literally to core/_config.php with DOMAIN set to fixture214.invalid, BASE_URL to http://fixture214.invalid, ADMIN_PASSWORD to 64 fresh random lowercase hex characters, DB_SITE to fixture214, DB_SITE_USER to nobody and DB_SITE_PASSWORD empty. Preserve all other bytes. The runner validates this template before bootstrapping. No live configuration is accepted.
4. In the isolated CMS CLI create a dedicated non-commerce catalogue and category through actual_add_catalogue, actual_add_catalogue_field and actual_add_catalogue_category. Use a short_text title and long_text body with empty options for the matrix. Record the returned category ID. The stock products and contacts profiles are unsupported. The runner checks the installed catalogues and unvalidated addons, category, field definitions and required storage columns. It derives field IDs from the live private schema. It never creates accounts, changes settings or imports a supplied map.

### Preview and confirm

From the workspace, in the isolated unprivileged shell with /usr/bin/python3.11 and PHP mysqli available, set CATEGORY to the synthetic category ID. Use a new seed per test. Example for a two-entry plan

```bash
probe=core/docs/extended/probes/fixture214
fixture_php() {
    php85 -d mysqli.default_socket="$PWD/db.sock" -d sendmail_path=/bin/false \
        -d disable_functions=mail -d allow_url_fopen=0 "$probe/installed.php" \
        --ack-disposable "$CATEGORY" trial 2 "$@"
}
fixture_php
```

Inspect the snapshot and page. Preview does not bootstrap Composr or open the journal. To confirm that exact profile and target, pass the page.run digest as the final argument with `fixture_php "$RUN"`. Zero validates and exits without writes. The digest covers the instance, catalogue, category, supported field IDs and types, seed, target and planner version. It is an identity check, not authentication.

Each confirmed invocation creates at most four entries, stopping earlier if the CMS query count reaches 140 before another insert. This leaves room beneath the stock 250-query guard. The planner still reads pages of 50. Repeat the same confirmed command until verified equals target. The worker holds an exclusive nonblocking lock on the marker file. It checks previously completed entries against the recorded ID, marker, category, validation and expected text values. It refuses unowned markers. Entries use the native CMS API with validation, comments, rating and trackbacks off. Process-local mass import mode suppresses mention handling. The network and PHP mail restrictions remain necessary.

## Ownership and recovery

Keep the append-only entries.jsonl with its private database. Each create records a durable intent, then a receipt containing the returned ID and fingerprints of the observed rows, then completion. The planner supplies the instance-bound marker and expected text. Before creation the runner checks the predicted next auto-increment ID for existing data and refuses an unexpected returned ID. This assumes the documented dedicated instance with no other writers.

Use the same category, seed and target as the original run. Select one zero-based ordinal. For example, with the fixture_php wrapper above, preview removal of the second entry with

```bash
fixture_php --cleanup 1
```

Review the action, key and database ID. To apply that specific preview, pass its confirm value as the last argument, for example `fixture_php --cleanup 1 "$TOKEN"`. A generation digest cannot confirm cleanup. The confirmation binds the action, instance profile, journal length, selected record and observed database state. Another journal append requires a new preview. The runner rechecks under database table locks. Deleted entries stay retired. Use a fresh seed for new generation. Other completed siblings can still be selected for cleanup.

If an invocation stops, preview `fixture_php --recover 1` for the interrupted ordinal. Confirm with `fixture_php --recover 1 "$TOKEN"` only after inspecting the proposed action.

| Action | Effect |
| --- | --- |
| preserve | An intent has no returned-ID receipt. Retire the key in the journal, leave all database rows untouched and unblock independent runs. |
| complete | A complete receipt matches the current rows. Record completion without another insert. |
| discard-partial | A receipt recorded a partial write. Remove only those matching rows. |
| resume-removal | Verify progress and continue an interrupted removal. |
| remove | Remove one completed fixture with its matching receipt. |

The tool requires exact receipt matches for the entry, short and long field rows, SEO keywords and description, and the stock site catalogue-entry sitemap key. It checks for duplicate markers, other field storage, ratings, trackbacks and URL monikers. It issues scoped deletes in that order with children first and the entry last. It keeps global action logs and unrelated records. It does not run general CMS deletion hooks or rewrite references. This scope assumes the stock offline plain-text profile. Do not add external references or dependent addons.

A flushed removal intent precedes deletion. Each table has a durable progress record. On replay, completed groups must be absent, the current group may be unchanged or absent, and later groups must still match. A partial group, changed data, malformed journal or unrecognized state stops the worker. Preserve that batch for review. Never truncate the journal to retry. Older completions without fingerprints are readable for verification but cannot authorize deletion. A preserved intent may leave a partial entry for manual review.

### Initial private acceptance before receipt-based recovery

Run `bash "$probe/test_installed.sh" "$CATEGORY" freshseed` only on a prepared disposable instance. The script explicitly confirms writes. The two-field MyISAM matrix passed zero, one, two, replay, stale confirmation and invalid targets on PHP 8.2–8.5. PHP 8.5 also resumed 51 entries across planner pages. The combined result was 63 unique unvalidated entries, 63 short values, 63 long values and zero logged messages. Five offline tests passed in that batch. The closure review expanded the offline suite to seven passing tests.

The initial 50-write implementation hit the native query guard during insert 12. The final four-write cap passed without disabling that guard. Separate checks rejected a mismatched marker, network-enabled process, incorrect socket, unsupported or missing category, changed field profile and held lock. A deliberate long-value insert failure left one extra incomplete entry with a short value. The PHP 8.5 process returned status 3. PHP 8.2 refused replay with status 2 and all counts remained unchanged. This is interruption containment only. No performance, InnoDB, live-site or general addon compatibility claim is made.

### Recovery acceptance

Run `bash "$probe/test_lifecycle.sh" "$CATEGORY" newseed` with another fresh seed on the same kind of disposable installation. The script creates synthetic entries, tries invalid approvals, removes individual siblings and simulates exits using temporary copies of the CLI. The expected incomplete-invocation diagnostic is followed by recovery. No fault switches are present in the installed runner.

Private MyISAM testing passed generation and selective cleanup on PHP 8.2 through 8.5. The 51-entry test crossed a planner page and cleanup selected ordinal 50 independently. The original 64 rows including the older incomplete entry were retained on a clone. The original journal prefix matched. Text edits, SEO edits, parent changes, swapped tokens, stale confirmations and replay were refused. Logged mail remained empty.

Additional isolated database triggers stopped a long-value insert and a long-value deletion. Recovery discarded the recorded partial insert and resumed the interrupted deletion. Process exits after the receipt and between DELETE and progress append were also exercised. A complete receipt was finalized without reinsertion, and a missing current group was recognized on resume. These tests cover local process interruptions, not host power loss or arbitrary MyISAM corruption.
