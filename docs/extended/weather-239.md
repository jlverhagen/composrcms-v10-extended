# Weather replacement candidate (#239)

This is an offline design and CLI fixture. Provider selection and live use remain pending. Nothing registers a block, contacts a provider or changes the #240 exclusion. Keep the five legacy files, shared translations, cached_weather_codes and existing block parameters intact. Never send old labels, WOEIDs or member locations to a new provider. No uninstall, conversion or automatic fallback to Yahoo.

## Proposed first version

Use a distinct optional addon and block, disabled until an administrator explicitly configures one public forecast point. Accept bounded decimal latitude and longitude, truncate to at most four decimals before transmission and cache lookup, and require an explicit IANA timezone and C or F. Use an escaped local label. No geocoder, IP lookup, visitor input, browser requests or arbitrary URLs. Explain the coordinate and service contact disclosure before enabling.

Evaluate [MET Norway Locationforecast compact](https://api.met.no/doc/locationforecast/HowTO) via server-side HTTPS. Follow the [terms](https://api.met.no/doc/TermsOfService) with an identifying application/version User-Agent and current public operator contact. No provider key in the proposed flow. Limit traffic well below 20 requests per second in aggregate and review deployment volume before distribution. Display linked credit to MET Norway, a [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/) link and a note on sample selection, local time and temperature conversion per the [licence](https://api.met.no/doc/License). [Open-Meteo](https://open-meteo.com/en/terms) has a non-commercial free tier, which limits its suitability as a general default.

[ForecastJSON](https://api.met.no/doc/ForecastJSON) uses UTC instants with variable spacing. Show time-labelled temperatures only. Never present samples as actual observations or daily highs and lows. Ignore provider HTML, links, images and symbols. Use local templates and fixed attribution links.

## Proposed refresh policy, still unimplemented

- Use scheduled single-flight refresh with jitter. Cache by schema, provider and normalized point. Do unit and timezone conversion at display time. Invalidate rendered variants on settings changes. Never serve an earlier location on a miss or when disabled.
- Pin the HTTPS endpoint, verify TLS, disable redirects and bound time and bytes during transfer. Respect Expires and send If-Modified-Since from Last-Modified. Reuse a 304 only with a matching valid body. Do not advance the forecast issue time on a 304.
- Validate the entire response before replacing a good entry. Check returned point correspondence with provider rounding, reject older updates and protect against late writers. Back off on failures and honor Retry-After. Suppress repetitive staff notices, omit payloads, coordinates and contact details, and record recovery once.
- Label stale results with their issue time. Proposed ceiling is six hours past expiry, 24 hours from issue or no future samples, whichever comes first. Otherwise show a local unavailable message. Do not send notifications on visitor page views.

## Evidence and limits

Run `php docs/extended/probes/weather-239.php`. At 485d34c2, lint and 47 checks per runtime passed privately on PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 with URL streams and common network functions disabled. Synthetic inputs cover repeated local hours with distinct offsets, Celsius/Fahrenheit, mixed time steps, omitted period summaries, ignored provider markup, invalid shapes and dates, stale/future metadata, ordering, bounds and invalid trailing entries. The probe consumes typed settings, checks coordinate shape and range only, and limits output to 1-12 remaining samples within 24 hours. These bounds are experimental.

The earlier weather-diagnostic.php exercises the legacy Yahoo shapes separately. Neither test establishes live provider compatibility. Still needed are provider approval, request and cache implementation, concurrent refresh and failure recovery tests, package lifecycle and preservation checks on disposable installs, CMS/FPM and browser rendering, accessibility, privacy and security review. Keep #239 open.
