# Homepage profiles in the Setup Wizard

After installation, choose **Configure**. The opening screen offers two optional homepage profiles above the full wizard. Use **Full-size preview**, review the changes, then choose **Create homepage**. The back link leaves the site unchanged. Existing classic and custom profiles remain in the full wizard. That separate workflow can still change content and uninstall addons.

| Profile | Required bundled features | Homepage | Owner tasks |
| --- | --- | --- | --- |
| Knowledge Base | Search, Wiki, Catalogues with FAQs | Search form, Wiki and FAQ links | Add articles and answers, review editing and guest access |
| Club / Nonprofit | News and Calendar | Calendar and news blocks with links to both modules | Add events and announcements, check membership permissions |

Both retain the installed theme, panels, menus, addons, rules and permissions. The default sidebar can include newsletter signup. Mail delivery needs configuration. No payments, subscriptions, sample entries, new users, remote packages or indexing jobs are provisioned. Site-zone links can require login. Site visibility never changes. Run the classic wizard separately only if you intend to change its settings.

## When creation is available

The installer records the stock English welcome page digest on fresh setup. Creation requires English as the default language, the stock welcome page as the root zone default, a local writable custom page directory supporting hard links, an unchanged original and no custom override. Upgrades without a baseline, shared custom roots, completed setup and previously applied starters are preview-only. Missing dependencies also block creation. A custom profile with the same ID takes precedence in the classic wizard. The starter publishes a complete new file by an exclusive link, never by replacing a destination. Edit the resulting welcome page in the CMS. Removing it does not re-enable starters.

## Updating the previews

1. Keep the hooks in `sources/hooks/modules/admin_setupwizard_installprofiles`, STARTER strings in `lang/EN/config.ini`, Setup Wizard templates and CSS, the setupwizard addon registry and `data/files.bin` inventory together. The Hub builder regenerates distribution checksums from this inventory.
2. Use one fresh, private installation per profile with the default theme, English, no demo content and the stock panels. Apply through the wizard. Use only a loopback fixture for guest access. Log out and load the root page. Check the actual links using an authorized account.
3. Capture the rendered guest content from the login bar through the end of the blocks, excluding the rotating banner and footer. No browser chrome, identities or session URLs. The first captures used a 1536 by 673 CSS viewport, with 980 by 525 and 980 by 608 content regions for Knowledge Base and Club respectively. Calendar dates and statistics will vary. These are genuine browser captures from alpha.43 with the candidate installer and profile changes.
4. Save the JPEG captures as `data/starter_knowledge_base.jpg` and `data/starter_club_nonprofit.jpg`. The same local file supplies the small and enlarged views. Update alternate text and descriptions when changing a layout. Check keyboard operation, the mobile layout and access with images disabled.
5. Run `php docs/extended/probes/starter-profiles.php` under PHP 8.2 through 8.5. Verify both installation types and compare hooks, language strings, templates, CSS and images to the full, quick, manual and upgrader payloads. Recheck cancellation, repeated submissions, an editor saving during review, missing features and preservation of unrelated content.
