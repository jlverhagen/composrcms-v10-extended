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

Still open: live NWS schema and response-header validation including transient errors and Retry-After, unsupported coverage, packaged install/upgrade/removal, opt-in InnoDB, full scheduler and interruption recovery, Admin Zone saves, FPM/browser presentation, stale-page behaviour and accessibility. No distribution approval.
