<section class="box box___block_side_google_search"><div class="box_inner">
	{+START,IF_NON_EMPTY,{TITLE}}<h3>{TITLE*}</h3>{+END}

	<div id="cse-search-form">
		<div class="gcse-searchbox-only" data-resultsUrl="{$PAGE_LINK*,_SELF:{PAGE_NAME}}" data-queryParameterName="q"></div>
		<script async="async" src="https://cse.google.com/cse.js?cx={ID_URL*}"></script>
	</div>

	{$REQUIRE_CSS,google_search}
</div></section>
