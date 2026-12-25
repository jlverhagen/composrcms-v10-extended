# PDF viewer package transitions

Use this diagnostic on a stopped disposable copy, with independently verified Hub packages. Keep matching database and site snapshots from the same point in time. Verify both before changing anything. Quiesce writers throughout a rollback so that restoring a snapshot cannot discard intervening edits.

```sh
python3 check_transition.py /path/to/site old/pdf_viewer-10.x.tar new/pdf_viewer-10.x.tar
```

Exit 0 means the source package matches byte for byte and no target-only paths exist. Exit 1 calls for review, including when target-only files already match. Exit 2 indicates a usage or input error. Review missing files, local edits and collisions before proceeding. Never assume an identical file is owned by this addon. The check reads only the union of the two payloads. It does not inspect database ownership, custom theme overrides, unrelated files or package authenticity.

After installing, reverse the archive arguments. In the private same-version 10.x trial, Core retained the 400 old-only files alongside all 419 candidate paths. Installing the legacy package again restored its 403 files but left the candidate-only paths. Neither operation should be treated as an exact replacement. Do not delete residual paths based on this report.

For exact rollback restore the paired snapshots, run the original comparison again, compare addon ownership records and custom files with the baseline, then repeat browser checks with existing embeds. Rehearse on a private copy before planning deployment. The staging tool does not update a live installation.
