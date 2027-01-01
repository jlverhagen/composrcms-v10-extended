# Private chat recipients after a rename (#280)

Proposal for review against Core 2045ee49c3e356f1fae81f43f71bbd9ed4de6827. No runtime or database change.

## Evidence

The [#204 replay](shoutr-author-history-2026-12-16.md) lost the intended recipient's marker after a rename in 12 of 12 responses across PHP 8.2–8.5. That test did not establish delivery to a replacement account.

- The schema in `site/pages/modules/chat.php` records the author in `chat_messages.member_id`. The recipient is part of the private tag in translated Comcode. There is no recipient column.
- Both side_shoutbox blocks use Core's `chat_post_message` and the current `chat_get_shoutbox_history`. Polling and history share `chat_get_room_content` in `sources/chat.php`. The private tag handler currently looks up the supplied name on each read. Changing only Shoutr would miss other readers.
- CNS can treat an unmatched numeric name as a member ID. SMF looks up memberName against ID_MEMBER. A successful lookup alone does not establish ownership at the time of an old message.
- Moderation edits in `cms/pages/modules/cms_chat.php` replace the message. Room cleanup in `sources/chat2.php` and individual deletion must account for any new metadata. System-generated notices, bot commands, private topic mirroring and translated content need explicit tests.

## Proposed policy

1. For new private messages, resolve each recipient at submission. Store a site-controlled binding for each private segment to the provider and stable member ID. Keep the original text for display. An ID typed into a message must never serve as a stored binding. Verify each provider's canonical account semantics before enabling it.
2. Use the stored author ID for sender access and the recorded recipient identity for recipient access. Check room access first. Do not grant an exception for guests, absent accounts, provider changes or reused names. Leave public content and history paging unchanged.
3. Preserve old rows without guessing. For private text lacking reliable historical identity, allow only the verified original sender in ordinary chat views. Even recipients who never renamed could lose access to older private text under this policy. Preserve existing authorized moderation separately. Do not backfill from the current username directory.
4. If a new private recipient cannot be resolved reliably, stop before saving and explain the failure. Keep ordinary public chat available. Treat the reserved bot command separately. Keep existing bindings for unchanged private targets on edits. Never silently reassign an old target during an unrelated edit.

## Rollout and private acceptance plan

- Back up site and forum data together. Test an additive upgrade with existing history and a clean install on MyISAM and opt-in InnoDB. Couple the text and bindings in one row write where feasible. Test interrupted writes and stale edits. Hold readers during deployment and rollback to avoid old code resolving new history by name.
- Repeat the three-reader replay on PHP 8.2–8.5 using synthetic author, recipient and unrelated accounts. Check before and after renames, a replacement account taking the former name, missing users, room access removal, and a missing author. Check sender access independently.
- Cover multiple private segments, public text alongside private segments, duplicate target names, numeric names, malformed or translated tags, edits and deletions. Confirm private content never becomes public when metadata is absent or inconsistent.
- Exercise both blocks, polling, backlog, history downloads and applicable notification or mirror paths. Check pagination separately. Preserve the earlier #204 fixtures and compare against the recorded baseline.
- Verify CNS first. Keep synthetic driver tests distinct from installed SMF acceptance. Do not claim support for an alternate provider until its identity guarantees and rename behavior have been verified.
