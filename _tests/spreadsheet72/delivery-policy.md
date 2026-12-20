# Private XLSX delivery policy and acceptance

Applies only to the offline #72 member pilot. Keep excel_support excluded. Nothing here authorizes distribution or a change to installed sites.

## Choosing a delivery method

- For up to 10,000 selected members, immediate download is a reasonable first choice. Above that, use the queue to avoid tying the response to request timeouts. This is guidance, not a guarantee of size or speed.
- Enforce 1,048,576 bytes on the completed workbook for both methods. The queue uses the same workbook generator and holds encoded data in the database. It does not raise the ceiling. Keep the ten-minute owner-only collection window and check permissions again before delivery.
- Count the heading in the 100,000-row worksheet limit. A one-header export can contain at most 99,999 members. Cell, column, XML and expanded text budgets may stop it sooner. Never truncate silently, publish a partial file, change the selection, email an attachment or fall back to another format automatically.
- If a selection is too large, narrow it or deliberately choose CSV with the same approved fields and filters. Use the corrected opt-in and validated-membership task. Verify the target installation contains that correction first. The historical CSV task can include opt-outs. Keep non-ID sorting outside the streaming claim.
- For a future increase above 1 MiB, first verify bounded file-backed storage outside the web root, per-owner and global quotas, worker admission against available scratch space, and automatic crash cleanup. Include CSV, worksheet, ZIP, completed output and any validation spools in the budget. Never infer a safe worker count from compressed output alone.

## Measurements

Run hard_stop.py with the absolute path to the PHP binary and a private scratch directory. It creates a fresh directory per case. Add --clean-orphans only for approved cleanup. The supervisor kills its own child after 10,000 synthetic rows, verifies an empty pending output and absent final output, then retries the 25,000-row case in fresh storage. Completed test workbooks remain for verification until approved cleanup.

Synthetic ID plus 50-character low-compressibility text, PHP CLI 8.2.36, 8.3.37, 8.4.28 and 8.5.13. Each size ran once per version. Each run wrote, read and compared every row, then independently checked ZIP integrity. Largest observed elapsed times and sampled scratch bytes across the four runs are shown below.

| Rows | XLSX bytes | Peak sampled scratch bytes | Write seconds | Read seconds |
| ---: | ---: | ---: | ---: | ---: |
| 1,000 | 45,351 | 238,452 | 0.022 | 0.028 |
| 10,000 | 440,254 | 2,535,942 | 0.182 | 0.222 |
| 25,000 | 1,097,259 | 6,402,947 | 0.438 | 0.537 |
| 50,000 | 2,191,904 | 12,847,592 | 0.890 | 1.066 |
| 100,000 | 4,381,122 | 30,117,936 | 1.725 | 2.090 |

The PHP allocator reported a 2 MiB peak in each standalone run. This excludes native allocations, the CMS, database access, CSV generation and concurrent requests. Scratch was sampled every 5 ms and can miss short peaks. This is a small sizing study, not a production capacity guarantee. Every killed CLI writer left three scratch entries totaling 2,095,664 bytes. The supervisor removed only its own verified entries after process exit.

## Package and interruption checks

From the repository root, build the additive fixtures into fresh paths with:

```sh
python3 _tests/spreadsheet72/package_fixture.py 1 /private/output/base.tar
python3 _tests/spreadsheet72/package_fixture.py 2 /private/output/expanded.tar
```

The independent sheet72_pack identity uses the existing private grants and jobs schema. Both archives target CMS version 10. Revision 1 includes the registry, workbook and adapter. Revision 2 adds the corrected CSV task copy, the pilot task and the Admin Zone screen. It deliberately does not distribute the scheduler wrapper, fixture bootstrap, sign-in helpers or legacy addon. This exercises Core archive handling on an existing installation, not a signed Hub package, standalone schema installation or database migration.

On the retained closed fixture use Core install_addon with a verified local archive path. Check every registered filename and SHA-256 against the archive in a fresh request. Exercise the sequence below on each PHP pool.

1. Install the base and round-trip a leading-zero ID and Unicode text.
2. Select only sources_custom/sheet72_pack_csv.php from the expanded archive. Require all three original entries plus that entry.
3. Install the full expansion twice. Require exactly six entries after each pass. Verify the guidance on the form, immediate and queued responses, collection and expiry.
4. Uninstall and check files, module and registrations. Install the expansion directly and repeat removal. For the shared-file case on PHP 8.2, seed a second synthetic owner of the adapter and require the exact file to survive removal of the first owner. Retire the synthetic reference before final cleanup.

The installer correction adds previously unregistered extracted files on successful upgrades and preserves existing registrations. Uninstall checks for any remaining owner after removing the current registration. Removed or renamed files and migrations between unrelated addons need separate review. A private harness directory created under root initially prevented extraction. Correcting that directory alone allowed a retry. The historical installer then extracted six files while registering three, reproducing the separate ownership defect.

For hard-stop queue acceptance use only the isolated pool, single-lock scheduler and synthetic records. Stop the specific child at the completed CSV boundary and again after saving the result but before queue acknowledgement. Verify child identity against its dedicated FPM master and configuration. At the first boundary check waiting status and zero payload bytes, verify and remove the orphaned test CSV, then retry and check the workbook. At the second boundary compare the existing payload and expiry byte for byte after replay. Both passed on all four pools. Cleanup depended on the private supervisor and operator checks. Ordinary Core cron does not inherit this lock or orphan recovery automatically.
