# YouTube Channel block reference

Use the `youtube_channel` Comcode block to list public uploads from one channel or videos from one playlist. These settings describe the stock 10.01 templates. See the [installation and cron notes](youtube-channel-247.md#operation) for server setup.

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
