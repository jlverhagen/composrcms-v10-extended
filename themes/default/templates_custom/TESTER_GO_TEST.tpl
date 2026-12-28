<tr class="{$CYCLE,results_table_zebra,zebra_0,zebra_1}">
	<th scope="row" id="case_{ID*}">
		{TEST} {$,Should not be escaped, as may have lists etc taken from inherited section}
	</th>

	<td>
		<div role="radiogroup" aria-labelledby="case_{ID*}">
		<label for="test_{ID*}_0"><input type="radio" id="test_{ID*}_0" name="test_{ID*}" value="0"{+START,IF,{$EQ,{VALUE},0}} checked="checked"{+END} /> {!TEST_INCOMPLETE}</label>
		<label for="test_{ID*}_1"><input type="radio" id="test_{ID*}_1" name="test_{ID*}" value="1"{+START,IF,{$EQ,{VALUE},1}} checked="checked"{+END} /> {!TEST_SUCCESSFUL}</label>
		<label for="test_{ID*}_2"><input type="radio" id="test_{ID*}_2" name="test_{ID*}" value="2"{+START,IF,{$EQ,{VALUE},2}} checked="checked"{+END} /> {!TEST_FAILED}</label>
		</div>
	</td>

	<td>
		<span class="associated_link"><a href="{BUG_REPORT_URL*}" target="_blank" rel="noopener" aria-describedby="case_{ID*}" title="{!CREATE_BUG_REPORT}: {ID*} {!LINK_NEW_WINDOW}">{!CREATE_BUG_REPORT}</a></span>
	</td>
</tr>

