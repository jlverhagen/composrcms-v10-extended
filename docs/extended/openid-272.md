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

## Decision pending

Prefer retaining the legacy adapter for existing installations with a clear Development warning. Keep modern OpenID Connect work separate. Before changing the selector, decide whether to retain named shortcuts or offer only an explicitly configured legacy provider or manual identifier. Do not infer provider support from icon rendering. Keep ordinary local administrator access available. Any provider acceptance needs an owned test environment and separate synthetic accounts.
