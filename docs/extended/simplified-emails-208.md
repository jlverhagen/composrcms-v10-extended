# Simplified Emails - Core #208

## What changes

The default HTML wrapper leaves out the stock logo, visible subject heading, copyright and site URL footer. The subject remains in the mail header and escaped HTML title. The plain wrapper contains only the cleaned message. Neither wrapper strips links, signatures or other branding already present in the message.

Core mail_wrap still renders Comcode, requests email CSS and substitutes the CSS placeholder. Keep CSS and pre-rendered HTML under trusted application control. The template escapes the title but deliberately accepts the already-rendered body. It does not sanitize arbitrary HTML or CSS. Direct HTML input, complete HTML documents and callers choosing other wrappers can bypass the standard HTML template. No transport or queue setting changes.

The body uses 100% font size and a unitless 1.5 line height. The nested container inherits sizing. Theme and message styles can still affect individual elements. No configuration switch was added. The language attribute uses the recipient language supplied by mail_wrap and falls back to the current language if omitted. Direction still comes from the translated dir value.

## Preserving administrator changes

Install matching Core safeguards first. Back up the default theme MAIL.tpl and MAIL.txt overrides, registry and addon registration before changing the addon. Core checks the existing files before ordinary package extraction and before uninstall. An existing path must be a readable regular file with a known digest and exactly one owner, simplified_emails. Unknown versions, links, unowned paths and edits require review. Missing paths do not need replacement permission. The check is specific to this addon and does not validate incoming package provenance or serialize concurrent file edits.

Keep any conflicting originals outside the installation. Review and merge local changes explicitly. A customized default override remains protected from later upgrade or removal. Do not assume uninstall reconstructs pre-existing overrides. During release preparation, check the digests in simplified_emails_file_conflict against both the previous and candidate package payloads. Record new known digests before changing those files again. A new package with unrecognized bytes could otherwise require manual review on the next change.

## Private verification, December 27, 2026

The socket-only disposable MyISAM installation used the alpha.45 archive with the same mail.php and original addons2.php bytes as release fac1f117. The PHP CLI mail function was disabled and a test double wrote synthetic MIME to a private file. Sendmail was disabled, SMTP sockets and manual mail transport were off, the network namespace had no external interface and the queue remained empty. The 33 synthetic calls included setup, exploratory and repeated captures. No message was delivered.

- The original wrapper produced an English language attribute with RTL direction for a synthetic Arabic recipient. The revised wrapper produced ar/rtl and en/ltr. The synthetic language copied English strings and changed direction. It does not establish translation quality. A separate call without LANG fell back to English on all four runtimes.
- PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 each passed normal and attachment cases for both languages, 16 captures in all. Independent parsing checked MIME structure, UTF-8 parts, title escaping, Unicode subject, body, CSS insertion, absence of stock branding, plain text and attachment bytes. The initial plain-text assertion was corrected to retain Core's double-asterisk emphasis.
- A theme without overrides fell back to the simplified defaults. A synthetic alternate theme with its own HTML and text wrappers took precedence and survived uninstall with unchanged hashes. Stock HTML branding and the plain title returned on clean removal.
- Before the guard, direct installation replaced synthetic defaults and removal left both paths absent. The originals were restored from fixture copies. After the change, unowned HTML, text-only and identical-but-unowned text collisions were refused. Clean install of the previous files, upgrade, two-pass extraction and registration, and clean removal passed. Edited HTML and text each blocked both reinstallation and removal with edits and registration intact.
- The fixture was stopped and removed. Compact evidence and synthetic captures were retained privately.

## Repeating the MIME checks

Use an offline disposable installation with an inert transport. Never point the test at an existing mail server. Capture the complete RFC 5322 message for one synthetic member at fixture@example.invalid, using a subject containing Résumé, an ampersand, literal <tag> and fourteen repetitions of 世界. Use the Comcode body `Owned 208 café\n\n[b]Format[/b]` with actual line breaks. For the attachment case use fixture.txt containing mail208 and one LF. Pass the synthetic capture to the standard-library verifier.

```sh
python3 docs/extended/probes/simplified-emails-mime.py normal85.eml en
python3 docs/extended/probes/simplified-emails-mime.py attachment85.eml en --attachment
python3 docs/extended/probes/simplified-emails-mime.py rtl85.eml ar
```

## Offline client and Admin Zone acceptance, December 27, 2026

A second disposable MyISAM installation used the alpha.45 base, candidate Core files and a private TAR built from the branch payload. The bridge bound only to loopback. The private CMS and database ran without external networking. A synthetic administrator used the ordinary Admin Zone confirmation forms.

- An unowned HTML override blocked installation even when unchecked. Its bytes remained intact and the addon stayed unregistered. After setting the synthetic override aside, selecting only the registry and HTML installed and registered exactly those two files. Uninstall rebuilt the local archive with those two files and metadata. Keep a separate complete package if you plan to reinstall all files.
- Restaging the full archive installed all three paths. Editing MAIL.txt after opening the uninstall confirmation blocked removal, preserving the edit and all three ownership records. After backing up the edit and restoring the original bytes, removal succeeded and the Addons page remained available. Full installation, edit refusal and clean removal passed again with the final wrapping change.
- A long unbroken URL originally caused horizontal scrolling at 320 CSS pixels. The container now supplies word-wrap and overflow-wrap. The guard retains the prior template digests. The updated MIME probe passed all 16 combinations of PHP 8.2-8.5, EN and synthetic AR, with and without the attachment. Match the fixture address to a member before testing direction. An unmapped address fell back to English.
- Mutt 2.2.6 opened the captures offline in a read-only test Maildir at 40 and 80 columns. Plain mode showed the Unicode subject, café and literal `**Format**` emphasis. With multipart/related preferred and text/html autoview through Lynx, a viewer marker confirmed HTML selection and the rendered text retained café and Format. Both attachment views listed fixture.txt. Preferring text/html alone selected plain text for this nested MIME structure.
- Browser previews used the decoded HTML with remote resources blocked. For stress cases add an Arabic or English descriptive link and a visible URL with 96 unbroken path characters. In 320px frames both directions wrapped without a horizontal scrollbar, including at 200% root font size. Body size and line height went from 16/24 to 32/48 CSS pixels. Links were underlined, had accessible names and showed a keyboard focus outline. The default palette measured 16.6:1 for text and 8.5:1 for links. A simulated dark palette measured 15.3:1 and 10.5:1. The wrapper needed no images.
- No mail was delivered. The final queue had zero pending messages. The temporary services and fixture were removed after retaining compact evidence and synthetic backups.

## Scope limits

The browser stress cases added content to offline copies. These checks do not establish native dark mode, graphical mailbox compatibility, screen-reader behavior, SMTP delivery or a general accessibility certification. Client CSS support, theme overrides and arbitrary message content may affect reflow. Before distribution, confirm actual package hashes against the chosen release commit.

## Closure review and Core #209 compatibility

The historical Core #209 audit ran in Hub against the old templates. Its two inline 12px declarations describe that revision only. The companion Hub test change accepts either the complete historical payload or the exact three files reviewed at Core 51d9de46. It rejects mixed revisions. The registry and HTML changed together. Plain text is byte-identical. Each Core checkout supplies its own native probe. The new probe checks relative sizing, wrapping, an explicit AR recipient under an English session and the missing-language fallback.

Private network-isolated runs used Hub 2703c358 with the updated runner and sparse Core checkouts. The candidate included the revised probe. Each row covers PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14.

| Core source | Cases | Assertions | Syntax checks | Identical three-file packages |
| --- | ---: | ---: | ---: | ---: |
| Hub pin 9f0fca28 | 776 | 13,928 | 32 | 4/4 |
| Candidate 51d9de46 | 780 | 14,744 | 32 | 4/4 |

Both runs compared every extracted payload with its source. TAR timestamps depend on the Core revision. Rebuild for the final pin and compare with the full unsigned catalogue before publishing. Keep the existing Hub pin and its historical manifest note until that distribution review. Confirm the target site has the Core preservation checks before offering the revised package and review upgrade detection for the unchanged 10.x version.

Close only after integration checks for the verified scope. Retain the stock-wrapper fallback and the separate backups described above. No change to administrator permissions, mail transport, database engines or theme selection is required.
