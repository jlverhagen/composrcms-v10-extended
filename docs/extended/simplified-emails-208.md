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

## Remaining acceptance

Open synthetic messages offline in representative mail clients. Inspect long titles, RTL text, narrow screens, zoom, dark mode, link readability, image blocking and the plain alternative. Confirm actual distributed package hashes and reconcile the historical #209 Hub assertions that expected two 12px declarations. Check the Admin Zone conflict workflow and partial selections before deployment. No SMTP, deliverability, assistive technology or real mail-client claim is made.
