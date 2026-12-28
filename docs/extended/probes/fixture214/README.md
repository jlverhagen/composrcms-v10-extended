# Disposable catalogue fixture planner (Core #214)

This developer probe accepts an offline metadata snapshot on standard input and prints one JSON page on standard output. It has no apply or cleanup command. It never loads Composr, contacts a server, alters settings or calls the retired stress_test loader. The legacy publication exclusion continues to apply.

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

## Gates before any future write path

The two boolean flags and operator acknowledgement describe a fixture. They cannot prove that an installation is disposable or that a snapshot is complete. The run digest detects input changes only. It grants no permission and proves no ownership.

A future runner must independently provision and identify a private instance, isolate outbound effects, discover installed addons and complete schema, and recheck the selected profile before any mutation. Require explicit confirmation bound to the current plan. Preserve administrator access and avoid changing site settings. Record intent before each CMS call and journal returned IDs and expected content independently of transactional rollback. After an interruption, reconcile any uncertain write before proceeding. Cleanup must require proven ownership and unchanged content, preserving unrelated and edited rows. Test this separately against an installed CMS and default MyISAM before claiming execution or cleanup support.

The current tests exercise synthetic planning and CLI behavior only. They provide no PHP, database, performance or installed CMS acceptance evidence.
