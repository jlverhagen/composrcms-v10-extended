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

## Rollout

Back up the complete site and forum together. Pause chat traffic and scheduled writers. Review custom posting hooks, directory identity rules and cached output. Install matching Core files, upgrade the site Chat module from 12 to 13, verify the new nullable field and clear rendered caches before resuming. New installations use the same additive field operation. No engine conversion or account changes are needed. No Hub package change is required for the current Shoutr block.

For rollback keep readers stopped. Older code would resolve names again. Restore a matched backup and reconcile any new history privately before reopening. Do not drop the binding column as a standalone rollback.

## Private verification

Runtime revision [c5e1dc0](https://github.com/jlverhagen/composrcms-v10-extended/commit/c5e1dc015e655e95cd56702d4340f75d61bfc4fe). No shared deployment.

1. Run `php docs/extended/probes/chat-recipient-280.php`. PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 each passed 64 isolated checks with synthetic CNS and SMF directory shapes. These cover duplicate and missing names, missing accounts, repeated targets, guests, provider changes, escaped labels, malformed tags and metadata, and rename and reuse.
2. On socket-only MyISAM and InnoDB restores, seed a version 12 message for an ordinary synthetic recipient. Confirm recipient access before upgrade. Run the native Chat upgrade and verify original counts, null bindings and author-only legacy visibility. Separately uninstall and reinstall the module in a disposable empty-history database. Confirm version 13, one default room and the nullable field.
3. Post one public marker with private segments for two different recipients and a second private message for the first. Read as the author, each recipient and an unrelated account. Rename author and first recipient, assign the former recipient name to the unrelated account, then repeat. Restore the names and compare to the initial snapshot.
4. All 384 visibility comparisons passed across two engines, four PHP versions, four readers, two name states and six paths (room history, native shoutbox, Shoutr, backlog poll, live poll and the download query). Each comparison checks five marker presences or absences. The renamed author retained all markers. The original recipient retained only its new private markers and public text. The replacement account saw only public text.
5. All 88 additional visibility checks passed with room access withdrawn or a simulated missing author. Every original room and history row matched after restoration. Polling also appended three normal exit notices on MyISAM. They were retained. The initial fixture run encountered native flood control and a missing XML include in the CLI harness. Retried the throttled message separately and loaded the XML module before polling.
6. Both engines on all four runtimes passed RSS public-control and private exclusion checks, accepted same-target moderation edits, rejected retargeting and rejected an unknown recipient. The edited row retained its original member ID and no unknown-target message was saved.

The installed exercises used the real CMS through private CLI processes with synthetic member contexts. They do not establish browser or HTTP session acceptance, installed SMF behavior, translated-site coverage, concurrent moderation, crash recovery or end-to-end bot and IM delivery. Retain these as closure review items.
