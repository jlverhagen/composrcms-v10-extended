{+START,IF,{$HAS_ACTUAL_PAGE_ACCESS,chat}}
	{$REQUIRE_CSS,shoutbox}

	<section class="box box___block_side_shoutbox"><div class="box_inner">
		<h3>{!SHOUTBOX}</h3>

		{MESSAGES}

		{+START,IF_NON_EMPTY,{LAST_MESSAGE_ID}}
			<p class="shoutr_live_{CHATROOM_ID%}" role="status" aria-atomic="true"></p>
			<label><input type="checkbox" autocomplete="off" class="shoutr_motion_{CHATROOM_ID%}" /> Allow flying messages and screen shakes in this room for this tab</label>
		{+END}

		<form target="_self" action="{$EXTEND_URL*,{URL},posted=1}" method="post" title="{!SHOUTBOX}" autocomplete="off">
			{$INSERT_SPAMMER_BLACKHOLE}

			<div>
				<p class="constrain_field"><label><span class="accessibility_hidden">{!MESSAGE}</span><input autocomplete="off" value="" type="text" name="shoutbox_message" alt="{!MESSAGE}" class="wide_field" /></label></p>
			</div>

			<div class="float_surrounder">
				<input style="margin: 0" onclick="if (!check_field_for_blankness(this.form.elements['shoutbox_message'],event)) return false; disable_button_just_clicked(this); return true" type="submit" value="Send" class="button_screen_item buttons__send" />
				<input style="margin: 0" onclick="this.form.elements['shoutbox_message'].value='((SHAKE))'; disable_button_just_clicked(this);" type="submit" title="Send a shake to this room" value="Shake" class="button_screen_item menu___generic_spare__8" />
			</div>
		</form>

		<script>// <![CDATA[
			add_event_listener_abstract(window,'load',function() {
				var sb_room_id={CHATROOM_ID%};
				{+START,IF_NON_EMPTY,{LAST_MESSAGE_ID}}
					sb_chat_check({LAST_MESSAGE_ID%},-1,sb_room_id);
				{+END}
			});
		//]]></script>
	</div></section>
{+END}
