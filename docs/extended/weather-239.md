# U.S. National Weather Service weather (#239)

Development only. The owner selected NWS instead of MET Norway. The older weather-239.php probe is historical and does not exercise this addon. Keep Yahoo weather excluded under #240. Leave legacy files, cached_weather_codes, translations, block calls and administrator settings untouched. No automatic migration or geocoding.

## Operator setup

The separate nws_weather addon defaults off. In Site / General set the NWS public location label, signed decimal latitude and longitude (up to four decimal places), IANA timezone such as America/Chicago, and independent temperature (F or C), wind (mph, km/h, m/s or kt) and liquid precipitation depth (in, mm or cm) preferences. West longitudes are negative. Only use a public forecast point within NWS coverage. Enable explicitly and place [block]side_nws_weather[/block]. Invalid or incomplete coordinates or timezone disable requests. A numerically valid point may still lack NWS coverage.

Enable regular Composr cron separately. A one-minute scheduler tick is recommended. No scheduler changes are made by the addon. Only the cron hook uses cURL. It sends the configured point and application User-Agent to api.weather.gov over verified HTTPS. No visitor location, member information, private contact, API key or browser fetch. Public page visitors can infer the area from the label and warnings. See [NWS API policy and limits](https://www.weather.gov/documentation/services-web-api) and [alerts guidance](https://www.weather.gov/documentation/services-web-alerts). NWS publishes open data with rate limits. Do not represent converted samples as official emergency instructions.

## Refresh and display

- Cron requests /alerts/active?point=lat,lon every 120 seconds and /points/lat,lon then /gridpoints/office/x,y every 30 minutes at most under normal operation. It reconstructs the grid path from validated fields, never follows returned URLs and rejects redirects. Each response is limited to 4 MiB and each request to seven seconds.
- Each feed owns one row in nws_snapshots. A conditional update reserves 90 seconds. The completion write requires the same lease. Later runs recover expired leases. Failed requests retain the previous snapshot and retry after 2 to 60 minutes with exponential backoff. First failure logs the feed name only. No email, push or visitor-triggered notices.
- The block reads only the configured point and does not cache its output. After a point change the block may wait until the next due refresh. Existing stored rows are replaced on successful refresh. Unit and timezone changes do not require refetching. Disabling stops display and refresh but retains snapshots. Block uninstall drops only nws_snapshots.
- Active alert summaries use Actual alerts and updates, effective time and the earlier of ends and expires. A successful empty collection is distinct from missing, incomplete or failed data. After a failure, unexpired summaries may remain alongside an unavailable warning until the ten-minute cutoff. No all-clear is inferred from a locally expired alert. Consult official warning channels directly.
- Show up to four intervals per available [grid layer](https://weather-gov.github.io/api/gridpoints) overlapping the next day. Preserve each full interval, including for liquid precipitation amounts. Probability remains a percentage. Omit null values. Forecasts are labelled older after one hour or a failed refresh and hidden after six hours since retrieval or 24 hours from issue. Pages already open do not update automatically.

## Private verification at c18048fe

Run php docs/extended/probes/nws-weather-239.php. PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 each passed lint and 54 synthetic assertions with network functions disabled. An injected transport also exercised the real CMS block install, cron hook, MyISAM snapshot updates, duplicate suppression and compiled Tempcode on the same four versions. Checked escaped alert and location markup, independent units, and transition to an empty alert feed. Four competing PHP 8.4 processes discovered the hook and collectively made one synthetic request per endpoint. No external forecast data was fetched.

## Packaged acceptance at 3e3b7ba6

Private tests used the NWS documentation example 39.7456,-97.0892. Live requests passed for the point, TOP/32,81 grid and active alerts. The temperature layer produced 42 retained intervals in the sample. The alert collection was empty. Nonempty warnings were synthetic. These results do not establish coverage of every office, territory or alert type.

- Built the 14-file addon with Core create_addon. Private archive SHA-256 was 980d685ada51f18c11f51e7e36b6119c8287ef3c349c28e5bd71923359c9ab8c. No Hub or catalogue changes.
- Installed into a clean disposable file tree on the retained MyISAM fixture. Verified block registration, table creation and both feed rows. On an isolated clone, removal unregistered the addon and block and removed the snapshot table.
- Selected InnoDB only for fresh addon table creation on the clone. No conversion of an existing site. PHP 8.2 through 8.5 exercised the installed block and synthetic cron against this InnoDB table. Same-version reinstallation preserved eight explicitly persisted settings, both feed timestamps and JSON hashes, and 14 ownership records. This is not a previous-version upgrade test.
- Invoked the installed cron hook with real NWS transport on both engines under PHP 8.4. Both snapshots refreshed with zero recorded failures. No scheduler was enabled. Browser-side PHP had outbound transport disabled.
- On the authenticated closed-site frontend, the disabled block was empty. With settings supplied through the private CMS option API, the Comcode block displayed the cached forecast, empty alert state and check time. Switching Central to Eastern time, Fahrenheit to Celsius, mph to m/s and inches to mm changed the display. A labelled synthetic warning rendered without interpreting its headline as HTML. A 610-second-old alert snapshot showed unavailable, suppressed the empty-feed message and kept forecast rows. A fresh live refresh restored the original preview.

## Authenticated Site options acceptance at 375f0ce8

The first pass showed that an invalid timezone was accepted by the Site options form even though it suppressed the runtime block. Core now checks for an optional validate_config_submission method when discovering applicable options before saving. The NWS enable hook uses the same parser as the cron hook and block. Install the matching Core change for form validation. The addon alone still checks settings at runtime. Opt-out is allowed with incomplete values, and a previously invalid, unchanged NWS configuration does not block unrelated saves.

On a disposable closed site, an authenticated administrator saved and reloaded the label, coordinates, timezone and independent unit settings. A new point without cached data showed unavailable rather than the previous forecast or an all-clear. Turning the addon off hid the block. Eastern and Pacific time, Celsius, km/h, knots and centimetres were exercised before the fix.

After rebuilding and reinstalling the addon with the matching private Core module:

- The form rejected an invalid time zone, latitude 91 and a five-decimal longitude. The error named each field. Reopening the form confirmed that a simultaneously edited label and the previous coordinates were preserved.
- Disabling with a blank timezone succeeded and suppressed the block. Re-enabling with valid inputs displayed Eastern time, Celsius, m/s and mm on the signed-in Comcode page.
- Restored all eight baseline values through the form and verified Central time, Fahrenheit, mph and inches. Both feed timestamps and unrelated configuration value hashes matched the baseline. The browser fixture used PHP's loopback development server with outbound transport disabled and no running scheduler. Its snapshots will age out normally.
- Reinstalling the revised archive in the separate InnoDB fixture preserved all eight settings and both snapshot hashes and timestamps. The expanded CLI probe passed 59 checks each on PHP 8.2 through 8.5. The logged simulated alert refresh failure is expected.

Remaining review includes live nonempty alert coverage, response-header and Retry-After handling, full scheduler and interruption recovery, FPM, accessibility and wider presentation review. No distribution approval.
