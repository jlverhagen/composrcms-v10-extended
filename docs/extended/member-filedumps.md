# Member Filedumps listing policy

The profile Library tab, the member link and the My Files miniblock use the same rule. A signed-in owner or a viewer with the existing `assume_any_member` privilege may see the listing. The File Dump addon and its table must be present. The member link also checks zone and page access. The stock More link uses the profile subject and respects page access.

The addon looks up each description by its containing folder and basename and renders it as text. It retains natural sorting and segment encoding. The listing skips linked entries and files that cannot be read or measured. This is a listing-time check. Files may still change between listing and download.

## Deployment limits

Update the five addon files together. Review custom copies of CNS_MEMBER_PROFILE_FILEDUMP.tpl for both the subject and resolved folder parameters and clear compiled templates. No file moves, database migrations, permission grants or server configuration changes are included.

Existing URLs still use the public uploads directory. Hiding a profile listing does not make an existing URL private. Do not use this feature to distribute confidential material. Private delivery and upload policy are tracked separately in [#327](https://github.com/jlverhagen/composrcms-v10-extended/issues/327).

## Default username folders

With no configuration change, folders still use usernames. **A rename changes which folder is shown. A new account reusing the old name can see the old folder.** Deleting the original account does not remove the folder or its metadata. Before a rename, deletion or name reuse, review the original folder, nested metadata and account history independently. Never infer historical ownership from a matching name. Keep ambiguous material out of use pending administrator review. There is no automatic migration or ownership transfer in this change.

## Opt in to member-ID folders

1. Back up configuration, metadata and files together. Review the current folder inventory, name history, links and account IDs. The metadata member field can identify an uploader or editor, which does not establish the folder owner.
2. Select a dedicated top-level folder in `uploads/filedump` that has never been a member folder. Reserve its name against username reuse, including equivalent spellings on your filesystem. Choose a short ASCII name starting with a letter or digit, using only letters, digits, underscores and hyphens, up to 40 characters. Keep the complete path short. Some File Dump operations store only 80 characters of the path.
3. In the site's existing `_config.php`, set the root. Add only verified exceptions for single existing top-level folders. The following example reserves `profiles` and keeps member 4 on a reviewed original folder. Omit the second line if no exceptions are needed.

```php
$SITE_INFO['member_filedumps_id_root'] = 'profiles';
$SITE_INFO['member_filedumps_legacy_folders'] = array(4 => 'Former name');
```

4. Update the addon files together. Custom templates must use `{FOLDER&}` for the More destination and keep `{MEMBER_ID}` for the block. Clear compiled templates and confirm all PHP workers have reloaded the configuration.
5. Verify a renamed owner, a replacement account and an administrator privately. In the example, member 4 uses `Former name` while member 7 uses `profiles/7`, even if member 7 now has that former name. Do not recycle numeric IDs. Keep retired assignments reserved until reviewed.

The setting selects one directory per member. It neither merges directories nor moves files. Unmapped username folders stay on disk with their existing URLs and are absent from numeric listings. Missing numeric folders have empty listings. Use normal File Dump administration for provisioning. The profile selector does not change File Dump's own browsing and upload rules. Invalid root settings or ambiguous assignments can make the tab unavailable. No ownership inference or automatic username fallback occurs in ID mode.

For rollback, review username reuse and any new files first. Disable the addon while reconciling conflicts. Restore the previous configuration and matched addon files together. Removing the root setting restores username lookup, including its reuse behavior. Do not switch back if a username could select another person's folder or the reserved root.

## Regression checks

Run `php docs/extended/probes/member-filedumps-isolated.php` in a disposable environment with its own temporary directory. The older installed probe requires its own historical W15 fixtures. For a fresh installation use a local addon archive, synthetic owner, administrator and unrelated member, and identical basenames at the root and in a subfolder. Check the two different descriptions, natural order, member link and More destination. Confirm the unrelated profile viewer has no Library tab. Preserve all existing installations and member files.
