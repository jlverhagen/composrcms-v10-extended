# Geocoding transport (#85)

December 17, 2026. Core audit branch.

The Locations Catalogues addon uses one HTTPS XML request helper for category fixes, batch processing and both directions of the AJAX endpoint. The existing Google key option, site language, address encoding and optional AJAX region bias are retained. The unreachable Bing, Yahoo and MapQuest branches and their embedded examples were removed. There was no runtime provider selector.

Core's existing HTTPS JSON forward and reverse lookups and the addon now tell the CMS downloader to refuse redirects and suppress URL-bearing download errors. A missing or blank google_geocode_api_key or a per-host verification override of disable_ssl_for__maps.googleapis.com=1 prevents the request. No alternate provider or plaintext fallback is used. Transport failures leave coordinates unchanged. The batch returns after ten errors without echoing the response.

The live Google tests no longer write an example credential to configuration. They require COMPOSR_TEST_GOOGLE_GEOCODING=1 and a separately configured test key. The IP geolocation test is unchanged.

## Evidence

Run `php docs/extended/probes/geocoding-85.php .` from the Core checkout. PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 each passed syntax checks and 174 offline assertions with a private network namespace and URL file access disabled. The CLI probe uses in-memory HTTP and database adapters, plus a temporary empty bootstrap for the copied AJAX endpoint. It checks request origin, path, redirect policy, query encoding, responses, failure limits, no writes on failure, and live-test opt-in. No live provider, TLS handshake, billing, actual credential or installed-site acceptance was exercised.

The key remains a query parameter inside HTTPS. Avoid recording full request URLs in diagnostics. Previous revisions and packages still contain the legacy strings. No key was checked for validity or rotated. Owners should replace any still-active exposed credentials. Core and the separately packaged addon both need release updates.
