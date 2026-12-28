{+START,IF_NON_EMPTY,{$THUMBNAIL_EDITOR,manual,{URL},{THUMB_URL}}}
	{+START,INCLUDE,MEDIA_IMAGE_WEBSAFE}
		THUMB_URL={$THUMBNAIL_EDITOR,manual,{URL},{THUMB_URL}}
		MANUAL_THUMB=1
	{+END}
{+END}
{+START,IF_EMPTY,{$THUMBNAIL_EDITOR,manual,{URL},{THUMB_URL}}}
	{+START,INCLUDE,MEDIA_IMAGE_WEBSAFE}{+END}
{+END}

{+START,IF_NON_PASSED_OR_FALSE,WYSIWYG_EDITABLE}
	{+START,IF,{$AND,{FRAMED},{THUMB},{$HAS_ZONE_ACCESS,adminzone}}}
		{+START,IF_NON_EMPTY,{$THUMBNAIL_EDITOR,link,{URL},{THUMB_URL}}}
			<p class="associated_link associated_links_block_group">
				<a target="_blank" rel="noopener" href="{$BASE_URL*}/data_custom/upload-crop/upload_crop_v1.2.php?{$THUMBNAIL_EDITOR*,link,{URL},{THUMB_URL}}&amp;thumb_width={$CONFIG_OPTION&*,thumb_width}&amp;thumb_height={$CONFIG_OPTION&*,thumb_width}">Choose thumbnail manually <span class="accessibility_hidden">{FILENAME*} {!LINK_NEW_WINDOW}</span></a>
			</p>
		{+END}
	{+END}
{+END}
