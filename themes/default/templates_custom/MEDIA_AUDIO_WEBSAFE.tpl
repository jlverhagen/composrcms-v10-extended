{+START,SET,media}
	{$SET,player_id,player_{$RAND}}

	{$REQUIRE_JAVASCRIPT,composr_mediaelement}

	{$SET,audio_width,{$?,{$AND,{$EQ,{WIDTH},{$CONFIG_OPTION,default_video_width,1}},{$EQ,{HEIGHT},{$CONFIG_OPTION,default_video_height,1}}},400,{WIDTH}}}
	{$SET,audio_height,{$?,{$AND,{$EQ,{WIDTH},{$CONFIG_OPTION,default_video_width,1}},{$EQ,{HEIGHT},{$CONFIG_OPTION,default_video_height,1}}},30,{HEIGHT}}}

	{+START,IF_NON_PASSED_OR_FALSE,WYSIWYG_EDITABLE}
		{+START,IF_EMPTY,{$METADATA,video}}
			{$METADATA,video,{URL}}
			{$METADATA,video:height,{$GET,audio_height}}
			{$METADATA,video:width,{$GET,audio_width}}
			{$METADATA,video:type,{MIME_TYPE}}
		{+END}
	{+END}

	<div style="max-width: {$MIN*,950,{$GET,audio_width}}px">
	<audio style="max-width: 100%" controls="controls" preload="none" id="{$GET%,player_id}">
		<source type="{MIME_TYPE*}" src="{$ENSURE_PROTOCOL_SUITABILITY*,{URL}}" />
		<a href="{$ENSURE_PROTOCOL_SUITABILITY*,{URL}}">{!AUDIO}</a>
	</audio>
	</div>

	<script>// <![CDATA[
		add_event_listener_abstract(window,'load',function() {
			var track=null;
			{+START,IF,{$NOT,{$INLINE_STATS}}}
				track=function() {
					if (typeof window.ga_track==='function') window.ga_track(null,'{!AUDIO;/}','{URL;/}');
				};
			{+END}
			if (window.composrMediaPlayer) {
				window.composrMediaPlayer(document.getElementById('{$GET%,player_id}'),'{$BASE_URL;/}/data_custom/mediaelement/8.0.2/',track);
			}
		});
	//]]></script>

	{+START,IF_NON_EMPTY,{DESCRIPTION}}
		<figcaption class="associated_details">
			{$PARAGRAPH,{DESCRIPTION}}
		</figcaption>
	{+END}

	{$,Uncomment for a download link \{+START,INCLUDE,MEDIA__DOWNLOAD_LINK\}\{+END\}}
{+END}
{+START,IF_PASSED_AND_TRUE,FRAMED}
	<figure>
		{$GET,media}
	</figure>
{+END}
{+START,IF_NON_PASSED_OR_FALSE,FRAMED}
	{$GET,media}
{+END}
