<section id="tray_{!VERSION_ABOUT|,{VERSION}}" class="box box___block_main_staff_new_version">
	<h3 class="toggleable_tray_title">
		<a class="toggleable_tray_button" href="#" onclick="return toggleable_tray(this.parentNode.parentNode,false,'{!VERSION_ABOUT|,{VERSION}}');"><img alt="{!CONTRACT}: {$STRIP_TAGS,{!VERSION_ABOUT,{VERSION*}}}" title="{!CONTRACT}" src="{$IMG*,1x/trays/contract2}" srcset="{$IMG*,2x/trays/contract2} 2x" /></a>

		<a class="toggleable_tray_button" href="#" onclick="return toggleable_tray(this.parentNode.parentNode,false,'{!VERSION_ABOUT|,{VERSION}}');">{!VERSION_ABOUT,{VERSION*}}</a>
	</h3>

	<div class="toggleable_tray">
		<div class="staff_new_versions{+START,IF,{IS_EXTENDED}} staff_extended_version{+END}">
			{VERSION_TABLE}

			{+START,IF_NON_EMPTY,{UPGRADE_URL}}
				<p>{!EXTENDED_RUN_UPGRADER}</p>
				<p><a class="button_screen buttons__proceed" href="{UPGRADE_URL*}"><span>{!EXTENDED_UPGRADE_TO,{UPGRADE_VERSION*}}</span></a></p>
			{+END}

			{+START,IF,{$AND,{IS_EXTENDED},{$IS_ADMIN}}}
				<form method="post" action="{$BASE_URL*}/adminzone/index.php?page=start&amp;cache_blocks=0#extended_version_check" id="extended_version_check">
					{$INSERT_SPAMMER_BLACKHOLE}
					<input type="hidden" name="extended_check_update" value="1" />
					<p><button type="submit" class="button_screen buttons__proceed">{!EXTENDED_CHECK_UPDATE}</button></p>
					<p>{+START,IF_NON_EMPTY,{CHECKED_AT}}{!EXTENDED_LAST_CHECK,{$DATE_AND_TIME*,0,0,0,{CHECKED_AT}}}{+END}{+START,IF_EMPTY,{CHECKED_AT}}{!EXTENDED_CHECK_UNKNOWN}{+END}</p>
				</form>
			{+END}

			{+START,IF,{HAS_UPDATED_ADDONS}}
				<p class="red_alert">
					{!addons:SOME_ADDONS_UPDATED,{$PAGE_LINK*,_SEARCH:admin_addons}}
				</p>
			{+END}

			<div class="img_wrap">
				<img src="{$IMG*,product_logo}" alt="" />
			</div>
		</div>
	</div>
</section>

{+START,IF,{$JS_ON}}
	<script>// <![CDATA[
		handle_tray_cookie_setting('{!VERSION_ABOUT|,{VERSION}}');
	//]]></script>
{+END}
