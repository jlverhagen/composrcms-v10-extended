# Member Filedumps listing policy

The profile Library tab, the member link and the My Files miniblock use the same rule. A signed-in owner or a viewer with the existing `assume_any_member` privilege may see the listing. The File Dump addon and its table must be present. The member link also checks zone and page access. The stock More link uses the profile subject and respects page access.

The addon looks up each description by its containing folder and basename and renders it as text. It retains natural sorting and segment encoding. The listing skips linked entries and files that cannot be read or measured. This is a listing-time check. Files may still change between listing and download.

## Deployment limits

Update the five addon files together. Review custom copies of CNS_MEMBER_PROFILE_FILEDUMP.tpl for the subject parameter and clear compiled templates. No file moves, database migrations, permission grants or server configuration changes are included.

Existing URLs still use the public uploads directory. Hiding a profile listing does not make an existing URL private. Do not use this feature to distribute confidential material. Direct delivery, upload permissions and server policy need separate review.

Folders still use usernames. Before a rename, deletion or name reuse, review the original folder, nested metadata and account history independently. Never infer historical ownership from a matching name. Keep ambiguous material out of use pending administrator review. There is no automatic migration or ownership transfer in this change.

## Regression checks

Run `php docs/extended/probes/member-filedumps-isolated.php` in a disposable environment with its own temporary directory. The older installed probe requires its own historical W15 fixtures. For a fresh installation use a local addon archive, synthetic owner, administrator and unrelated member, and identical basenames at the root and in a subfolder. Check the two different descriptions, natural order, member link and More destination. Confirm the unrelated profile viewer has no Library tab. Preserve all existing installations and member files.
