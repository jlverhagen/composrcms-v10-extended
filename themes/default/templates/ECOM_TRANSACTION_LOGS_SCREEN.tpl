{TITLE}

{+START,IF_PASSED,REVIEW_URL}
	<p>
		{+START,IF,{REVIEW_ONLY}}<strong>{!POINTSTORE_REFUND_REVIEW}</strong> &middot; <a href="{ALL_URL*}">{!ALL_TRANSACTIONS}</a>{+END}
		{+START,IF,{$NOT,{REVIEW_ONLY}}}<a href="{REVIEW_URL*}">{!POINTSTORE_REFUND_REVIEW}</a>{+END}
	</p>
{+END}

{RESULTS_TABLE}

<form title="{!PRIMARY_PAGE_FORM}" method="get" action="{$URL_FOR_GET_FORM*,{$SELF_URL,0,1}}" autocomplete="off">
	{$HIDDENS_FOR_GET_FORM,{$SELF_URL,0,1},type_code,id,start}

	<div>
		<p>
			<label for="type_code"><span class="field_name">{!PRODUCT}:</span> <select id="type_code" name="type_code">{PRODUCTS}</select></label>
			<label class="horiz_field_sep" for="id"><span class="field_name">{!IDENTIFIER}:</span> <input maxlength="80" id="id" name="id" size="10" value="{+START,IF_PASSED,FILTER_ID}{FILTER_ID*}{+END}" type="text" /></label>
			<input onclick="disable_button_just_clicked(this);" class="button_micro buttons__filter" type="submit" value="{!FILTER}" />
		</p>
	</div>
</form>

