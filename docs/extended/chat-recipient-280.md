# Private chat recipients after a rename (#280)

Chat module 13. The comparison baseline is Core 2045ee49c3e356f1fae81f43f71bbd9ed4de6827.

## Pre-change evidence

The [#204 replay](shoutr-author-history-2026-12-16.md) lost the intended recipient's marker after a rename in 12 of 12 responses across PHP 8.2–8.5. That test did not establish delivery to a replacement account.

- The schema in `site/pages/modules/chat.php` records the author in `chat_messages.member_id`. The recipient is part of the private tag in translated Comcode. There is no recipient column.
- Both side_shoutbox blocks use Core's `chat_post_message` and the current `chat_get_shoutbox_history`. Polling and history share `chat_get_room_content` in `sources/chat.php`. The private tag handler previously looked up the supplied name on each read. Changing only Shoutr would miss other readers.
- CNS can treat an unmatched numeric name as a member ID. SMF looks up memberName against ID_MEMBER. A successful lookup alone does not establish ownership at the time of an old message.
- Moderation edits in `cms/pages/modules/cms_chat.php` replace the message. Room cleanup in `sources/chat2.php` and individual deletion must account for any new metadata. System-generated notices, bot commands, private topic mirroring and translated content need explicit tests.

## Approved policy and behavior

- Store the directory type and ordered pairs of target names and member IDs in nullable `chat_messages.c_recipients` alongside the message on the same insert. There is no follow-up claim, external lookup table or cleanup job. Normal row deletion removes the binding. Source text remains readable for moderation.
- CNS and SMF use exact account names with a single matching directory row. Numeric IDs do not substitute for a name. Guests, unknown names, case mismatches, ambiguous matches and unsupported directories cannot submit a new private message. The reserved bot command is separate. Public chat does not depend on a recipient lookup.
- Room access remains a prerequisite. Filter each private segment by recorded identity. The author is checked by member ID. Never resolve a historical name for delivery. A changed provider or missing or inconsistent metadata cannot grant recipient access. Suppress malformed private markup. This assumes stable member IDs within a directory. Treat ID reuse and replacing a directory with another of the same type as migrations requiring separate review.
- **Legacy private text becomes sender-only in ordinary chat, even if the intended recipient never changed their name.** No historical username backfill. Existing moderation permissions remain in place. Edits must retain the ordered private targets, including their original spelling. Use a new message to address a different person.
- Preserve public portions of mixed rows in the room. Omit private-bearing rows from shared RSS feeds. Skip general bot forwarding, IM topic copies and IM invitation previews for private-bearing submissions. Existing copies outside chat history are not changed. Leave history page limits unchanged.

## Single-message moderation

The edit form carries a revision of the message ID, room, author, posting time, stored and translated source, styling and recipient metadata. On submission, serialize edits and form deletes for that message, read from the writer, recheck room and moderation access and compare the revision. Reload and review before retrying a rejected save. Forms opened before rollout need a reload. Custom forms must preserve the hidden field. This is a comparison of content, not a monotonically increasing edit counter.

MySQL-family installations use a named database lock on the writer. The fallback uses a local file lock and requires a shared lock domain. The guarantee applies to cooperating single-message handlers. Bulk cleanup, direct database writes, independent database writers and changes reverted to identical values are outside that guarantee. The delete helper is now internal. No separate caller was found in Core.

## Rollout

Back up the complete site and forum together. Pause chat traffic and scheduled writers. Review custom posting hooks, directory identity rules and cached output. Install matching Core files, upgrade the site Chat module from 12 to 13, verify the new nullable field and clear rendered caches before resuming. New installations use the same additive field operation. No engine conversion or account changes are needed. No Hub package change is required for the current Shoutr block.

For rollback keep readers stopped. Older code would resolve names again. Restore a matched backup and reconcile any new history privately before reopening. Do not drop the binding column as a standalone rollback.

## Private verification

Initial runtime revision [c5e1dc0](https://github.com/jlverhagen/composrcms-v10-extended/commit/c5e1dc015e655e95cd56702d4340f75d61bfc4fe). No shared deployment.

1. Run `php docs/extended/probes/chat-recipient-280.php`. PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 each passed 64 isolated checks with synthetic CNS and SMF directory shapes. These cover duplicate and missing names, missing accounts, repeated targets, guests, provider changes, escaped labels, malformed tags and metadata, and rename and reuse.
2. On socket-only MyISAM and InnoDB restores, seed a version 12 message for an ordinary synthetic recipient. Confirm recipient access before upgrade. Run the native Chat upgrade and verify original counts, null bindings and author-only legacy visibility. Separately uninstall and reinstall the module in a disposable empty-history database. Confirm version 13, one default room and the nullable field.
3. Post one public marker with private segments for two different recipients and a second private message for the first. Read as the author, each recipient and an unrelated account. Rename author and first recipient, assign the former recipient name to the unrelated account, then repeat. Restore the names and compare to the initial snapshot.
4. All 384 visibility comparisons passed across two engines, four PHP versions, four readers, two name states and six paths (room history, native shoutbox, Shoutr, backlog poll, live poll and the download query). Each comparison checks five marker presences or absences. The renamed author retained all markers. The original recipient retained only its new private markers and public text. The replacement account saw only public text.
5. All 88 additional visibility checks passed with room access withdrawn or a simulated missing author. Every original room and history row matched after restoration. Polling also appended three normal exit notices on MyISAM. They were retained. The initial fixture run encountered native flood control and a missing XML include in the CLI harness. Retried the throttled message separately and loaded the XML module before polling.
6. Both engines on all four runtimes passed RSS public-control and private exclusion checks, accepted same-target moderation edits, rejected retargeting and rejected an unknown recipient. The edited row retained its original member ID and no unknown-target message was saved.

## Browser and moderation follow-up

Tested [9ab6966](https://github.com/jlverhagen/composrcms-v10-extended/commit/9ab6966766bdab17e4fa1da4426802ca4893670f) for moderation. The browser exercise preceded the moderation change, which only touched the CMS edit handler and its language string.

- On the private InnoDB restore, post a mixed public message with two bound recipients and a separate unbound historical message addressed to the signed-in reader. Native flood control delayed one fixture post. Retry it separately. In Chrome, read the native shoutbox, Shoutr and backlog XML using a signed-in synthetic recipient. Repeat after renaming the author and the other recipient and assigning the other recipient's old name to a third account. All six views showed public text and the reader's own new marker, excluded the other and historical markers and reflected the current author. The signed-in reader kept its name in this exercise. The installed CLI matrix above covers renaming the intended recipient.
- Six cookie-free HTTP controls contained no private markers. Guest blocks were empty and polling retained public text. Restored the synthetic names and verified the original private router byte for byte. This was a loopback PHP server with restricted read routes and scripts disabled, covering server-rendered output and XML only.
- Before the revision check, two simultaneous edits of one message both reported success and a third stale save overwrote the result. After the change, the first replay rejected the competing edit and subsequent stale edit and delete.
- For each engine and PHP pair (8.2/8.5, 8.3/8.4, 8.4/8.2, 8.5/8.3), seed a fresh bound message per case. Read the revision from the actual CMS edit form. Hold two independent CLI workers at a barrier after loading the row under the same synthetic administrator, then release them into the submit handler. Race two distinct edits and then an edit against a form delete on another row.
- All 16 races had exactly one successful writer. Six deletes left the row absent and six edits of those deleted rows returned missing resource. Ten edit wins retained the original binding, rejected stale deletes without changes and accepted a fresh same-target edit. Both engines also rejected a changed target with a valid revision, a missing revision and another row's revision. The initial text and binding survived these controls.
- Repeated the 64 isolated recipient checks and existing Shoutr isolated probe on each PHP version without failures. Reviewed the SMF driver's memberName and ID_MEMBER mapping and the existing room cleanup paths. No Hub changes needed.

## Closure review

Final runtime [626d6c1](https://github.com/jlverhagen/composrcms-v10-extended/commit/626d6c1c4ef11272468cb5b4b0a1f031112a118d) changes SMF recipient resolution only. The SMF driver displays realName and looks up memberName. Enter the exact account name. Display-only matches and account names that also match another member's display name are rejected. A later display-name change does not move an existing binding. SMF guest ID 0 and member ID 1 are distinct.

- The expanded CLI probe passed 71 checks per PHP version, 284 total. This supersedes the earlier isolated count. The CNS reader, storage, moderation and browser paths are unchanged from the preceding acceptance runs.
- The first standalone fixture lacked a driver connection and the temporary-table setup failed. Retried using two separately prefixed six-row synthetic tables on the socket-only disposable database. Verified MyISAM and InnoDB engine selection. Used the Core SMF driver's guest, login and display-name methods and the Core database adapter against these rows. All eight engine/runtime combinations passed, including case mismatch, display-only, shared display/login, duplicate login and valid member 1 controls. No SMF installation or external directory was used.
- Recommend closure after integration verification for the recipient identity and historical-message policy in #280. Review downstream custom readers and forms before rollout. Keep the existing history pagination. The Shoutr block delegates storage and rendering to Core.

## Remaining limits

No installed SMF directory, multilingual restore, non-MySQL lock test, browser moderation POST, FPM or JavaScript polling cycle, process interruption, or end-to-end bot and IM delivery was exercised in this follow-up. SMF coverage uses synthetic directory rows. Treat a directory swap, provider migration or member ID reassignment as a separate history review before reopening chat.
