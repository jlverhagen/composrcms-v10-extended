# Legacy OpenID selector review (#272)

Reviewed Core 3566381fa4cfadaabd2e37a640b75c9c629159c3. This is a provider-free frontend reproduction. It does not establish whether any provider still accepts legacy OpenID or whether authentication succeeds.

## Baseline

The [installed compatibility report](php-w15-openid-installed-2026-12-12.json) covers 148 native FPM assertions across PHP 8.2–8.5 and four unsubmitted browser renders. The Development addon ships shared user and login overrides. Preserve those files and existing account data when planning any distribution change. [#309](https://github.com/jlverhagen/composrcms-v10-extended/issues/309) separately tracks OpenID Connect.

## Isolated Chrome reproduction

1. Serve a disposable local page with an empty form with ID `openid` and a separate manual field with ID `openid_identifier`. Block external requests and form actions. Do not include credentials or point at an identity provider.
2. Use bundled jQuery 1.8.3, the stock selector in `themes/default/javascript_custom/openid.js` and the desktop rules in `themes/default/css_custom/openid.css`. In the fixture, inline the three bundled images as data URLs, resolve the radius and background tokens, and use the selector's default text with an immediately expiring preference scoped to the fixture path.
3. Confirm all 14 icon links render. Skip Google and Yahoo because those choices attempt immediate submission. Select each remaining option without entering or submitting anything. Check the rendered input and submit control, the independent manual field and the accessible textbox list.

All 12 input-based choices created a field and submit control with computed visibility **hidden**. The independent Other service field remained visible and was the only accessible textbox. Tested AOL, OpenID, MyOpenID, Flickr, Technorati, Wordpress, Blogger, Verisign, Vidoop, ClaimID, LiveJournal and MySpace.

The stylesheet explicitly hides `#openid_inputarea`, positions it absolutely and sets its height to zero. The selector calls `.show()` on that container, which does not clear the hidden visibility. The literal `{{ MEDIA_URL }}` option in the miniblock is unused by this bundled selector. CSS supplies the icon sprite. The fixture verified the sprite and input behavior independently of native CMS asset URL generation.

The private router was restored byte for byte. No login, provider discovery, callback, account linking, account creation or logout was attempted.

## Accepted maintenance policy and 10.01 implementation

Retain legacy OpenID for existing installations as Development software. The stock miniblock now offers a single manual identifier form. It keeps the original same-site POST destination, field name, CMS request protection and spam trap. The stock login template still presents local login first. The miniblock no longer requests the selector script, jQuery or its stylesheet. All 12 package paths remain registered to preserve upgrade ownership. Historical selector assets are dormant. Custom templates or scripts that initialize the old selector independently need separate review.

The login provider, shared user overrides, stored identities and account policy are unchanged. No account conversion is needed. Before upgrading, back up customizations and confirm that a local administrator can sign in. Review local overrides of the miniblock and login template, use the addon installer and clear rendered template and block caches. Keep the previous files and matching registration backup together for rollback.

[Generic OpenID Connect](https://github.com/jlverhagen/composrcms-v10-extended/issues/309) remains deferred. [Optional Google registration and sign-in](https://github.com/jlverhagen/composrcms-v10-extended/issues/383) is a separate feature request.

## Private 10.01 acceptance

- PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 built the same 12 source-matching payload paths with 10.01 metadata and the existing openid-10.x.tar filename.
- In the isolated database, registered a stock version 10 file set and installed the new package through Core on PHP 8.3. Registration advanced to 10.01. All 12 files matched the candidate, ownership count stayed at 12 and member count stayed at seven.
- Include [the manual form probe](probes/openid-manual-272.php) after bootstrapping a disposable CLI CMS with the addon installed. Each of the four runtimes passed nine checks. The older W15 probe and report describe the previous two-form release.
- Chrome displayed the matching visible markup in a private preview with hidden fields omitted and form submission blocked. A synthetic identifier could be entered and Tab focused the submit button. No provider links appeared. The private router was restored byte for byte.

This covers local rendering and a package upgrade. No provider was contacted and no identity was submitted. Discovery, callbacks, linking, account creation and logout remain unverified. The browser preview did not exercise the entire login page.
