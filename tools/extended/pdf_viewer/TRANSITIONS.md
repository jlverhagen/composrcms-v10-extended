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
