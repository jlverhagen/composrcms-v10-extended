# Pagination protection

Core #186. This optional addon adjusts supplied GET page sizes at startup. Modules still own authorization, query cost, defaults and final page size. A row limit does not restrict which records a visitor can access.

## Existing installations

Without configuration the original behavior remains in place. Numeric strings in GET keys containing lowercase `max` are reduced to 100 when their integer value exceeds 100. This also affects unrelated keys such as `max_thread_depth`. Core accepts some trailing slash and fragment forms that the legacy numeric check skips.

## Opt in one page at a time

With the updated addon installed, back up the private site configuration. Add only the required entries to the existing PHP section of `_config.php`. Use actual zone and page names, including the leading colon for the welcome zone. Use integer literals, not quoted numbers.

```php
$SITE_INFO['pagination_protection_limits'] = array(
    'forum:topicview' => array('topic_max' => 5),
    'site:news' => array('module_max' => 20),
    'site:search' => array('search_max' => 25),
);
```

On a configured index page the listed fields replace the legacy substring rule for that entire page. Other fields pass through unchanged. An empty array for a specific route exempts that page from this addon. For example, `'adminzone:admin_lang' => array()` leaves the editor's own limits in charge. There is no automatic privilege exemption. Check every action on a page before exempting it. Remove the rule to restore the legacy behavior. Unlisted routes, non-index requests reaching this hook and invalid page rules retain the original behavior.

| Recognized GET field | Example caller |
| --- | --- |
| max | Content management lists in sources/crud_module.php and Admin Zone translation editor |
| module_max | Gallery and news modules |
| topic_max | Forum topic viewer |
| search_max | Search module |
| revisions_max | Database and file revision listings |

Limits must be integers from 1 through 2147483647. Keep them small enough for the module and host. Unknown keys or invalid limits invalidate the whole page rule. Missing fields retain application defaults, which may exceed the configured value. For supplied fields, numeric values including decimals and scientific notation are bounded before integer conversion. A trailing slash or digits with a hash and word characters are recognized. Nonpositive, empty, malformed and array inputs become 1. Modules may impose additional rules, including the forum's own page-size policy.

Core invokes startup hooks after basic initialization and before the normal page module runs. The integer getter reads GET directly. Earlier reads, copies, POST, REQUEST, offsets, internal queries, non-index bulk tasks and alternate field names have no new enforcement. Do not rely on this addon for an overall SQL or export budget.

## Reproduction

Run `php docs/extended/probes/pagination-protection-isolated.php "$PWD"` from the checkout. This exercises the hook with synthetic routing and the Core integer getter with an adapter. Verify the package independently on a disposable site.

1. Create a public discussion with 17 synthetic posts. As a signed-in administrator request 12 posts. Without any rules verify 12 post IDs.
2. Apply the topic rule above, reload and compare rendered IDs across offsets 0, 5, 10 and 15. Expect 5, 5, 5 and 2 distinct posts with no gaps. Request three and check that only three appear. Confirm the ordered forum queries have matching offsets and limits.
3. Check the Admin Zone translation page with an explicit exemption and a separate unconfigured page. Verify a high unrelated field survives the exact topic rule. Exercise the installed startup path independently of browser rendering.

The private PHP 8.5 browser run used the closed test installation and a synthetic administrator. PHP 8.2–8.5 installed checks observed selected GET fields after real bootstrap, including the dashed admin page name. Only the forum path had SQL and rendered counts verified. Other callers in the table were reviewed in source.
