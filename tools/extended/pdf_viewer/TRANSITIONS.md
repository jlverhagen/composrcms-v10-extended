# PDF viewer package transitions

Use this diagnostic on a stopped disposable copy, with independently verified Hub packages. Keep matching database and site snapshots from the same point in time. Verify both before changing anything. Quiesce writers throughout a rollback so that restoring a snapshot cannot discard intervening edits.

```sh
python3 check_transition.py /path/to/site old/pdf_viewer-10.x.tar new/pdf_viewer-10.x.tar
```

Exit 0 means the source package matches byte for byte and no target-only paths exist. Exit 1 calls for review, including when target-only files already match. Exit 2 indicates a usage or input error. Review missing files, local edits and collisions before proceeding. Never assume an identical file is owned by this addon. The check reads only the union of the two payloads. It does not inspect database ownership, custom theme overrides, unrelated files or package authenticity.

After installing, reverse the archive arguments. In the private same-version 10.x trial, Core retained the 400 old-only files alongside all 419 candidate paths. Installing the legacy package again restored its 403 files but left the candidate-only paths. Neither operation should be treated as an exact replacement. Do not delete residual paths based on this report.

For exact rollback restore the paired snapshots, run the original comparison again, compare addon ownership records and custom files with the baseline, then repeat browser checks with existing embeds. Rehearse on a private copy before planning deployment. The staging tool does not update a live installation.

## Ownership checks

Freeze writes and export the complete ownership table from the matching database snapshot. Replace cms_ with the actual prefix. Use UTF-8, tab-separated output without headings, one row per claim. Do not filter to one addon or use DISTINCT. Keep the export private.

```sql
SELECT filename, addon_name FROM cms_addons_files ORDER BY filename, addon_name
```

```sh
python3 check_ownership.py /copy old/pdf_viewer-10.x.tar new/pdf_viewer-10.x.tar before.tsv before
python3 check_ownership.py /copy old/pdf_viewer-10.x.tar new/pdf_viewer-10.x.tar after.tsv additive
python3 test_ownership.py
```

Stop on any nonzero exit. Exit 1 indicates a mismatch and 2 indicates an input problem. Before upgrade every old file must match and be claimed exactly once by pdf_viewer. New-only paths must be absent and unclaimed, even if identical. Check the report before staging the TAR. Keep the preflight and upgrade in one maintenance window and repeat if anything changes.

After upgrade take a fresh export. The additive check expects new bytes on shared paths, intact old-only bytes and exclusive registrations for the union. It documents residual files. It does not authorize their removal. The optional reconciled phase requires just the new set with all old-only paths and claims absent. Do not use it as a cleanup command.

This offline rehearsal assumes trusted complete inputs and a case-sensitive filesystem. It cannot verify export freshness, prove historical authorship or lock a running site. Review theme overrides and unrelated files separately. No installer hook or automatic deletion is included.

## Optional offline quarantine rehearsal

Use migrate.py only on an isolated Linux copy after a successful additive upgrade. It is separate from installation, the scheduled jobs and any publication workflow. No automatic file deletion, expiry or purge is provided. The scripts require Python 3.11, a case-sensitive filesystem and the MariaDB client with local socket authentication. The CLI ignores client defaults. Use a dedicated account with access only to the copy, with SELECT on the ownership table and INSERT/DELETE only for apply or undo as necessary.

New plans accept only the pinned legacy TAR and current staged TAR. Existing plans for the previous private candidate remain usable with their original archives and digest. Reproduce the candidate with SOURCE_DATE_EPOCH=1798175345. Verify package provenance independently. Check for old direct asset references and customizations before proceeding. Stop the web server, jobs and all other writers. Take and verify a paired backup including the full installation and database. Keep it outside the site. The advisory directory lock only excludes cooperating utility runs. The operator confirms the backup and shutdown, the tool cannot enforce them.

Create a new empty 0700 directory on the same filesystem outside **all** web roots, owned by the operator. Use physical paths. Example with Bash variables pointing to a private copy:

```bash
args=(--site "$site" --vault "$vault" --old "$old_tar" --new "$new_tar"
      --socket "$socket" --database "$database" --table cms_addons_files --user "$db_user")
python3.11 migrate.py plan "${args[@]}"
python3.11 migrate.py status "${args[@]}"
```

Review plan.json, including the 400 retired names, the 819 original ownership IDs, the database and directories. Keep a separate copy of the plan and its original printed SHA-256. Do not regenerate it on interruption. Plan creates only this file. Status reports observed counts and does not authorize changes. Set reviewed_digest to the original reviewed value. Run only the chosen action:

```bash
python3.11 migrate.py apply "${args[@]}" --confirm "$reviewed_digest" --offline-backup-verified
```

Apply renames the 400 verified legacy-only files into the vault. Once all are accounted for it explicitly removes just their matching registrations by ID, owner and filename. It retains file bytes and registration data in the vault. Expect status 400 quarantined, 400 unregistered. Repeat the independent reconciled check and private browser tests. Retain the vault and paired backup.

To reverse quarantine, stop writers and verify the backup again:

```bash
python3.11 migrate.py undo "${args[@]}" --confirm "$reviewed_digest" --offline-backup-verified
```

Undo restores missing rows with their original IDs before returning files. Expect status 0 and 0. This restores the additive upgrade, including the new viewer. To return to the legacy viewer use the pre-upgrade paired snapshot.

### Recovery boundaries

After process interruption keep writers stopped, ensure no client is still modifying the database, then run status with the same arguments. A partially moved set should have all rows present. Partially changed rows require the entire retired set in the vault. Resume the chosen action or reverse it with the same plan and original digest. Both actions check actual locations, hashes and claims and can be repeated. Compare exports ordered by primary key because MyISAM can change row order.

On unexpected drift, missing plan, corrupted files, database damage or ambiguous state, preserve the evidence and restore the paired backup on a separate copy. Do not force the operation or clear the vault. This is process interruption recovery, without a cross-filesystem/database transaction or power-loss guarantee. The tool deliberately stops on unrelated registry changes too. Rehearse recovery before any live deployment.

Run python3.11 test_migration.py for temporary-file recovery tests with simulated rows and python3.11 test_ownership.py for the independent checker.
