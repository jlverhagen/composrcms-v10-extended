# YouTube Channel block reference

Use the `youtube_channel` Comcode block to list public uploads from one channel or videos from one playlist. These settings describe the stock 10.01 templates. See the [installation and cron notes](youtube-channel-247.md#operation) for server setup.

[Upgrading from the original block](#upgrading-from-the-original-block) covers compatibility, migration examples and template changes.

## Quick start

Configure the YouTube Data API v3 key in the Admin Zone and run Composr cron. This example shows up to 15 eligible videos, five per page, with a medium thumbnail to the left of each description and a player button for every embeddable video.

```text
[block name="username=holleywoodstudio" max_videos="15" max_videos_per_page="5" player_load="click" thumbnail_layout="left" thumbnail_size="medium" thumbnail_load="auto"]youtube_channel[/block]
```

Automatic thumbnails contact YouTube immediately. For click-to-load images, change `thumbnail_load` to `click`. The first visit registers the feed. A pending message can appear until cron runs. Page navigation uses cached metadata.

## Choosing a source

Copy the identifier from the channel or playlist address. Replace the placeholders below with the actual values. The block does not extract identifiers from full URLs or search by channel display title.

| YouTube address or identifier | Block attribute | Lookup |
| --- | --- | --- |
| `youtube.com/user/holleywoodstudio` | `name="username=holleywoodstudio"` | Legacy username |
| Same legacy username, shorthand | `name="holleywoodstudio"` | Legacy username |
| `youtube.com/@ExampleHandle` | `name="@ExampleHandle"` | Channel handle |
| Same handle, explicit form | `name="handle=ExampleHandle"` or `name="handle=@ExampleHandle"` | Channel handle |
| `youtube.com/channel/UC_CHANNEL_ID` | `name="id=UC_CHANNEL_ID"` | Channel ID, including its initial `UC` |
| `youtube.com/playlist?list=PLAYLIST_ID` | `playlist_id="PLAYLIST_ID"` with `name` omitted | Playlist |

**A bare channel ID is treated as a username.** Use `id=` for a channel ID. A handle and a legacy username can differ even for the same channel. For a custom `/c/` address, use the channel's actual handle or ID.

```text
[block name="@ExampleHandle"]youtube_channel[/block]
[block name="id=UC_CHANNEL_ID"]youtube_channel[/block]
[block playlist_id="PLAYLIST_ID"]youtube_channel[/block]
```

## Upgrading from the original block

**All 20 original parameter names still work. Output and refresh behavior have changed.** This comparison covers the [original Extended block, version 12](https://github.com/jlverhagen/composrcms-v10-extended/blob/eab005dc50f8610079712d8241b6a161e387c6d7/sources_custom/blocks/youtube_channel.php) as shipped before #247 and the 10.01 addon (block version 13). Start with a copy of your existing Comcode. The six additions are `max_videos_per_page`, `pagination_id`, `player_load`, `thumbnail_load`, `thumbnail_layout` and `thumbnail_size`.

### Before upgrading

1. Back up the site files, database, original Comcode and theme overrides. Install the matching Core installer changes before upgrading the addon. Use the addon upgrade path. If the installer reports a customized file, preserve and compare it with the new stock file before proceeding.
2. Confirm Composr cron runs with PHP cURL and access to YouTube Data API v3. The old block fetched metadata while serving a page. The new block registers a source when viewed, then cron fills its cache. Open a test page, allow a scheduled refresh and reload. A pending message on the first visit is expected. Clearing the page cache alone will not fetch videos.
3. Keep the existing site key and update interval. The interval now controls background refreshes in minutes (5–1440). Inline overrides require Sodium in the rendering and cron environments. To use the site key, omit the entire `api_key` attribute. Avoid copying keys into examples, screenshots or support requests.

### What changes for existing Comcode

| Original settings | Behavior in 10.01 and migration advice |
| --- | --- |
| `name`, `playlist_id`, `title` | Keep legacy usernames, `username=`, `id=`, playlist IDs and titles. A nonempty name still wins. The new `@` and `handle=` forms select a handle. Use the identifier alone, without a full URL. |
| `api_key` | Explicit overrides still win, including an empty override. Check the cron and Sodium requirements above if an old feed stays unavailable. |
| `show_player` | The old stock player loaded immediately. Omit `player_load` to retain the first N positions with click controls. Explicit `click` or `auto` applies to **all** eligible positions when N is positive. Zero still disables players. Use a nonnegative count instead of relying on legacy overflow or negative-value behavior. |
| `embed_allowed` | The old `0` setting could request an embed despite provider restrictions. That override no longer works. The stock layout supplies a watch link for videos that cannot be embedded. |
| `start_video`, `max_videos` | Previously, unavailable entries could use up positions within the first API page. The new block counts eligible videos after filtering, then selects the requested range. Check manually split lists for shifted entries. Both settings clamp independently to 1–50. Replace a zero maximum with an explicit positive limit. Pagination remains off unless requested. |
| `thumbnail`, `nothumbplayer` | Keep valid numeric choices. Thumbnails now require a click unless `thumbnail_load="auto"` is set. An image no longer doubles as a watch link. Use the title or watch link. An index above 7 now clamps to 7 instead of resetting to 0. Set `nothumbplayer` explicitly when changing placement. |
| `style`, `description_type` | Styles 1–4 keep their broad placement but use new responsive markup. Style 3 omits descriptions. Provider text no longer runs through Comcode. Plain web addresses can become links. Short descriptions use up to 250 characters and can end within a word. Recheck theme CSS and line wrapping. |
| `player_width`, `player_height`, `player_align` | Use integer pixels in the documented ranges and left, center or right. Replace percentage or CSS dimensions with numeric values. The layout limits width to available space. |
| `formoreurl`, `formorelead`, `formoretext` | Replace relative links with absolute HTTP(S) URLs. Invalid links hide the footer. Lead and link text are escaped. To display the URL itself as before, set the same URL as `formoretext`. Otherwise empty text displays “More videos”. |
| `template_main`, `template_style` | Keep valid suffixes. Rename suffixes containing characters other than ASCII letters, digits, underscores or hyphens and update the corresponding filenames. Review the template changes below before enabling a customized layout. |

### Common migration choices

Keep the first two player positions in a five-video block. Both players now wait for a click. No new settings are required.

```text
[block name="username=holleywoodstudio" max_videos="5" show_player="2"]youtube_channel[/block]
```

To approximate the original immediate loading for the first two players, split the range. The second block shows only thumbnails and watch links. This creates two containers and contacts YouTube on page load. Use it only where immediate third-party requests are appropriate.

```text
[block name="username=holleywoodstudio" max_videos="2" player_load="auto"]youtube_channel[/block]

[block name="username=holleywoodstudio" start_video="3" max_videos="3" show_player="0" thumbnail_load="auto" title=""]youtube_channel[/block]
```

### Custom templates and final checks

- Compare your overrides with the [outer template](../../themes/default/templates_custom/BLOCK_YOUTUBE_CHANNEL.tpl) and [video template](../../themes/default/templates_custom/BLOCK_YOUTUBE_CHANNEL_STYLE.tpl). The wrapper CSS class changed from `box___block_main_quotes` to `box___block_youtube_channel`. Use the current outer template's navigation fields if you enable pagination.
- `VIDEO_PLAYER`, `EMBEDVIDEO`, `THUMBNAIL` and `THUMBNAIL_0` through `THUMBNAIL_7` are empty by design. Copy the current media controls, including their article class, permission conditions and data attributes. Keep the watch link for users without JavaScript. Existing custom HTML can still load external media immediately.
- Remove assumptions about stars, dislike counts, favorite counts and rating percentages. These fields are empty. Render views and likes only when present. Dates now describe the video rather than playlist insertion. Durations can display “Live now”. Counts refer to the rendered page.
- Use the stock description rendering or escape raw description fields as text. Test with a non-embeddable entry, a long description, a narrow window and keyboard navigation. Verify the first and last videos of each range after cron completes. If you need to roll back, restore matching backed-up files and database together.

## Parameter reference

Use quoted values and the lower-case option names shown here. Defaults apply when an attribute is omitted.

### Source and heading

| Parameter | Default | Options and behavior |
| --- | --- | --- |
| `name` | Empty | Selects the channel using the [formats above](#choosing-a-source). A nonempty name takes precedence over the playlist, even if the channel lookup fails. |
| `playlist_id` | Empty | Used only when name is omitted or blank. Supply one source. Channel and playlist IDs accept ASCII letters, digits, hyphens and underscores. All source identifiers are limited to 160 bytes and exclude control characters. |
| `api_key` | Site setting | Legacy override for this block. Omit it to inherit the Admin Zone key. An explicit empty override prevents inheritance. Prefer the site setting because inline keys remain in editable Comcode. Cron needs Sodium for overrides. |
| `title` | `YouTube` | Heading above the list. An empty title hides the heading. |

### Range and pagination

| Parameter | Default | Options and behavior |
| --- | --- | --- |
| `start_video` | `1` | First eligible entry, counting from 1 in the cached feed. Clamped to 1–50. |
| `max_videos` | `25` | Total entries to select across all pages, clamped to 1–50. Fewer appear if the snapshot has fewer remaining entries. |
| `max_videos_per_page` | `0` | Zero or less shows the full selection. Positive values are capped at the selected limit. Previous and Next appear only when needed. |
| `pagination_id` | Empty | Optional label such as `sidebar`. Give different labels to copies of the same source, start, limit and page size so they can page independently. |

The block filters the feed before counting positions. It keeps public recordings with positive durations and active broadcasts marked **Live now**. Upcoming broadcasts and offline zero-duration entries do not take up slots. The start position is local to the cached feed, not an API page token. Cron reads at most two pages of 50 playlist entries each.

To put videos 1–10 and 11–20 in separate blocks on the same page, use the following.

```text
[block name="username=holleywoodstudio" start_video="1" max_videos="10" max_videos_per_page="10" player_load="click"]youtube_channel[/block]

[block name="username=holleywoodstudio" start_video="11" max_videos="10" max_videos_per_page="10" player_load="click"]youtube_channel[/block]
```

### Players

| Parameter | Default | Options and behavior |
| --- | --- | --- |
| `player_load` | Omitted | Omit for legacy click buttons limited by show_player. Explicit `click` shows a button for every eligible video. Explicit `auto` loads every eligible iframe immediately without autoplay. Neither overrides disabled players or YouTube embedding restrictions. |
| `show_player` | `1` | `0` disables players. With player_load omitted, a positive N allows players in the first N positions of the selected range, counted across pages. With explicit click or auto, any positive value enables all eligible positions. |
| `embed_allowed` | `1` | Legacy `0` or `1` flag passed to custom templates. Stock templates always honor the provider's embedding permission. Use show_player to disable players. |
| `player_align` | `center` | `left`, `center` or `right` within the media area. Unrecognized values use center. |
| `player_width` | `480` | Width in pixels, clamped to 200–3840 and constrained by available space. |
| `player_height` | `270` | Height in pixels, clamped to 200–2160. |

The watch link remains available even when embedding is unavailable. Click controls require JavaScript. Player and thumbnail loading are independent.

### Layout, descriptions and thumbnails

| Parameter | Default | Options and behavior |
| --- | --- | --- |
| `style` | `1` | `1` details above media, `2` media left and details right, `3` media left and summary right without description, `4` media above details. Side-by-side layouts can wrap. Stock templates fall back to 1. Custom style templates can interpret other values. |
| `description_type` | `long` | `long` shows the full description. `short` shows up to 250 characters and adds an ellipsis when shortened. Stock descriptions link HTTP(S) addresses and common bare domains. Bare domains use HTTPS. |
| `thumbnail_layout` | `default` | `default` places the thumbnail in the media area. `above` places it above the description. `left` puts it beside the description with a 1px divider. Style 3 has no description or divider. |
| `thumbnail_load` | `click` | `click` displays a load button. `auto` requests the image immediately. |
| `nothumbplayer` | Depends on layout | For rows with a player, `0` hides the thumbnail and `1` shows it. Defaults to 0 for default placement and 1 for above or left. Rows without players always offer a thumbnail. |
| `thumbnail_size` | Omitted | `small`, `medium`, `large`, `standard` or `max`. A recognized size overrides the numeric thumbnail choice. |
| `thumbnail` | `0` | Legacy image or frame selector, clamped to 0–7. See the mapping below. |

| Numeric choice | Named size or frame | Source dimensions |
| --- | --- | --- |
| 0 | `small` | 120 × 90 |
| 1 | `medium` | 320 × 180 |
| 2 | `large` | 480 × 360 |
| 3, 4, 5 | First, middle or last preview frame respectively | 120 × 90 |
| 6 | `standard` | 640 × 480 |
| 7 | `max` | 1280 × 720 |

Availability varies by video, especially for choices 3–7. Images can shrink to fit the layout. Omit thumbnail_size when choosing a numbered frame.

### Footer and custom templates

| Parameter | Default | Options and behavior |
| --- | --- | --- |
| `formoreurl` | Empty | Absolute HTTP or HTTPS URL. A valid URL adds a link after the last video on each displayed page. Missing or invalid URLs hide the entire footer. |
| `formorelead` | Empty | Plain text immediately before the footer link. |
| `formoretext` | `More videos` | Link text. Empty text uses the default label. |
| `template_main` | Empty | Suffix for the outer template, including the heading and pagination. For example, `compact` selects `BLOCK_YOUTUBE_CHANNEL_compact.tpl`. |
| `template_style` | Empty | Suffix for the individual video template. For example, `compact` selects `BLOCK_YOUTUBE_CHANNEL_STYLE_compact.tpl`. |

Supply only the suffix using ASCII letters, digits, underscores or hyphens. Empty or invalid suffixes select stock templates. Install the matching template before selecting a valid suffix. Custom templates control which of the display settings they implement.
