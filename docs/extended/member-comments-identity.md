# Member Comments and account identity

The stock profile tab now uses `block_main_comments_<numeric member ID>_member_id`. Renaming a member leaves this key intact. Reusing a name gives the replacement account its own discussion and notification category. This assumes member IDs remain unique over time. Do not recycle IDs or restore the forum and member tables from inconsistent snapshots.

Install the updated Core feedback and notification sources together with the matching Member Comments hook and template. Merge any custom profile template manually. It must pass `page={COMMENT_PAGE},param={COMMENT_PARAM}` to main_comments and use the username only as a title. Clear compiled templates after updating. Old username-based overrides bypass this change.

Viewing and posting do not opt a member into these comment categories. Use the profile notification button and advanced channel settings. Existing preferences, including disabled rows, stay in place. The posting exception also applies to custom main_comments blocks using the same reserved key patterns. Forum topic watches are separate. Normal CNS recipient selection joins against existing members. Deleted accounts' saved preferences remain for review and must never be copied to a replacement.

## Backing forum and language changes

Use one backing forum for all viewer languages. The default lookup uses the English Member Comments resource. Translating the tab does not select another forum. The stock addon ships only its English language file. Spanish and Tamil can therefore show an English fallback. The optional Spanish file remains outside the package.

For an existing site, first identify the forum that contains the original discussions. Check forum IDs, permissions, topics and replies, including old Spanish names such as `Comentarios de miembr` and `Comentarios de miembros`. If the forum has been renamed, the default name is ambiguous or multiple languages created separate forums, pin the reviewed ID in `_config.php`. For example, for forum 9 use

```php
$SITE_INFO['member_comments_forum_id'] = 9;
```

Use a positive integer. After editing either configuration setting, confirm PHP has loaded the new configuration before testing or resuming posting. Account for OPcache revalidation and use the site's normal worker reload procedure if needed. Otherwise a request may still use the previous forum or mapping. A missing configured forum makes comments unavailable. On a default lookup miss, known Spanish names and existing profile topic descriptions also stop automatic creation. An empty forum with an arbitrary custom name cannot be identified from its contents. Configure it before enabling the addon. If several forums exist, review each separately. Selecting one never moves or deletes the others. Duplicate topics for the same numeric key in the selected forum require manual review.

Only choose a dedicated profile discussion forum. The tab follows normal profile access and comment privileges. Direct forum browsing has its own permissions. Changing the forum ID does not grant or revoke permissions. Test both routes and any custom visibility rules privately. Keep the existing profile template bindings for the forum, discussion page and parameter.

## Review before rollout

Old topics and subscriptions stay intact in their original forum. They are **detached from profiles by default**. Review them before allowing new profile discussions. Pause posting during reconciliation and take a coordinated backup. On a private copy, inventory candidates with a read-only query using your forum table prefix.

```sql
SELECT id, t_forum_id, t_description, t_description_link
FROM cms_f_topics
WHERE t_description LIKE '%block!_main!_comments!_%!_member' ESCAPE '!'
ORDER BY t_forum_id, id
```

Inspect the actual topic, spacer link, account history, forum visibility, replies and subscriptions. Confirm the numeric owner independently. A matching name alone is insufficient. Leave ambiguous histories, missing owners, duplicate categories across forums and conflicting discussions for administrator review. Do not publish private topic URLs.

For a verified example where member 4 owns topic 77, add this entry to the site's existing PHP configuration array in `_config.php`. Use actual integer IDs and combine reviewed pairs in one array.

```php
$SITE_INFO['member_comments_legacy_topics'] = array(4 => 77);
```

The mapping reuses the original key and subscription choices without rewriting data. It requires the current profile forum, a unique matching topic, a simple legacy name (ASCII letters, numbers, spaces, dot, underscore or hyphen), and an exact numeric profile URL such as `https://example.invalid/site/index.php?page=members&type=view&id=4`. The identifier can follow a translated comment prefix or stand alone. Rewritten, truncated, additional-parameter and alternate-host links are unsupported. A conflicting ID discussion or failed mapping check makes the tab unavailable. Investigate before changing the mapping. Removing a mapping returns to the numeric namespace and leaves the original thread in its forum.

Verify as a permitted viewer and a restricted viewer before deployment. Confirm that the intended thread, post count and notification choices survive a rename. Keep the original configuration and all content for rollback. Reverting to old username-based templates can expose a previous owner's discussion after username reuse. Keep profile comments offline during such a rollback.

## Regression checks

Run `php docs/extended/probes/member-comments-isolated.php` with PHP 8.2 through 8.5. The fixture checks mapping rules and category labels. Installed testing must also use actual accounts, forum and notification records. Test both a new numeric discussion and a reviewed legacy one. Rename the owner, reuse the old name, delete the original owner, then check recipient selection and the preserved rows. Test opt-out and Web-only delivery settings before and after posting through the real profile.

This does not combine forums or migrate forum names across languages, automate ambiguous ownership decisions, change forum permissions or verify external delivery.
