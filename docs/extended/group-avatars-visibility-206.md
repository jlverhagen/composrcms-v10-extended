# Group avatar visibility and limits (#206)

This audit change applies to the show_group_avatars miniblock. It has not been published in the signed Hub catalogue.

The block renders profile details inline. Require view_profiles and access to the members page before reading directory records. This also applies when the author did not specify a group. Guests without those permissions now see no directory. For an explicit group, follow the groups module's g_hidden, see_hidden_groups and membership checks for both numeric IDs and translated names. Hidden groups unavailable to the viewer get the same response as a missing group. A club flag alone does not imply a hidden group. No changes to explicit primary or approved secondary membership selection were made.

The existing default 200 is also the new maximum. A zero limit skips the member query, and negative limits use Core's normalization to one. The member query selects ID and avatar URL only. Sorting and the cost of each rendered member box still matter. Missing names are skipped. Avatar links have an image label, lazy loading and a no-referrer policy. Remote images can still contact their hosts.

## Checks

Run `php docs/extended/probes/show-group-avatars-isolated.php .` in Core. PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 each passed 239 cases with 3,324 assertions.

Private checks on each version used an alpha.35 copy upgraded with the published alpha.36 archive, the candidate miniblock, and a local-only MariaDB socket. The fixture selected synthetic viewers in separate FastCGI requests and rendered uncached blocks through do_block. It checked a guest, a member without directory permission, a profile-enabled outsider, a hidden-group member and an administrator. Numeric and translated-name filters agreed. Approved secondary and primary members appeared for authorized viewers. Pending membership was excluded. The outsider saw the public list and the missing-group response for the hidden group. Zero and one limits, username order, avatar labels and tooltip markup passed.

Remaining work includes interactive tooltip and keyboard behavior, page-level caching, large-group query cost, multilingual ambiguity, remote image policy and signed package replay. Markup checks do not establish browser behavior.
