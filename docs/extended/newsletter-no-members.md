# Newsletter No Members

Install the updated `newsletter_no_members` addon with Conversr and Newsletter. Existing installations retain the old removal behavior until the addon files are updated. Verify the installed cron hook before allowing the next scheduled run. No changes to the shared scheduler or database schema are required.

In **Admin Zone > Tools > Newsletter membership report**, super administrators can inspect 25 subscription links at a time. Keep the report private. Each row contains the subscribed email address, newsletter ID, interest level and a Conversr match status. The report includes older accounts and reads current data, so a subsequent visit reflects late confirmation. Concurrent edits can shift page boundaries.

The daily and backlog hook entry points perform no operations. There is no removal, mail dispatch, automatic resubscription or consent inference. A subscriber's join time cannot date an individual list choice. Previously removed links cannot be reconstructed from this report.

- A confirmed match means a single exact member email, an empty email confirmation code and, when Unvalidated is installed, a validated account. It says nothing about list consent or delivery eligibility.
- Duplicate member matches and addresses differing under a matching database collation are ambiguous. Empty addresses skip lookup. The report does not merge, trim or rewrite addresses.
- The report uses separate site and forum connections, with at most 25 member lookups per page and two candidates per lookup. It lists subscription links even if no corresponding member exists.

Run `php tools/extended/test_newsletter_no_members.php` on PHP 8.2 through 8.5. For installed checks use disposable synthetic data and compare all subscriber and link columns before and after upgrade, repeated hook calls with and without backlog, and report navigation. The W15 removal probes document historical behavior only.
