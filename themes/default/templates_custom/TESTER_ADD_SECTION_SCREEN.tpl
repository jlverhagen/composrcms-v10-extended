{TITLE}

<form title="{!PRIMARY_PAGE_FORM}" method="post" onsubmit="return check_form(this);" action="{URL*}" autocomplete="off">
	{$INSERT_SPAMMER_BLACKHOLE}

	<div>
		<h2>{!SETTINGS}</h2>

		<div class="wide_table_wrap"><table class="map_table autosized_table form_table wide_table"><tbody>
			{FIELDS}
		</tbody></table></div>

		<h2>{!TESTER_TESTS}</h2>
		<script>// <![CDATA[
			var add_template='{ADD_TEMPLATE;~/}';
			var next_id=1;

			function add_test()
			{
				var t=document.getElementById('tests_container');
				t.removeAttribute('id');
				set_inner_html(t,add_template.replace(/\-REPLACEME\-/g,next_id));
				next_id++;
				var field=t.querySelector('input[type="text"]');
				if (field) field.focus();
			}
		//]]></script>

		{+START,IF_NON_EMPTY,{TESTS}}
			<div>
				{TESTS}
			</div>
		{+END}

		<div id="tests_container">
			 <span style="display: none"></span>
		</div>

		{+START,IF,{CAN_ADD}}
		<p><button class="button_screen buttons__add" id="tester_add" type="button" onclick="add_test();">{!ADD}</button></p>
		{+END}

		<h2>{!PROCEED}</h2>

		<p class="proceed_button">
			<input accesskey="u" class="button_screen buttons__save" type="submit" value="{SUBMIT_NAME*}" />
		</p>
	</div>
</form>

