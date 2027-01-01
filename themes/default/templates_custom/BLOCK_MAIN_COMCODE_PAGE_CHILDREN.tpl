{$SET-,has_comcode_page_children_block,1}
{+START,IF_ARRAY_NON_EMPTY,CHILDREN}
	<h2>{!PAGES}</h2>
	{+START,LOOP,CHILDREN}
		<article class="box"><div class="box_inner">
			<h3>{TITLE*}</h3>
			{+START,IF_PASSED,THUMBNAIL}
			{+START,IF_NON_EMPTY,{THUMBNAIL}}
				<div class="right float_separation">
					<img src="{THUMBNAIL*}" width="100" alt="" loading="lazy" />
				</div>
			{+END}
			{+START,IF_NON_EMPTY,{EXCERPT}}<p>{EXCERPT*}</p>{+END}
			{+END}
			<p><a class="button_screen_item buttons__more" href="{$PAGE_LINK*,{ZONE}:{PAGE}}" aria-label="{!VIEW} {TITLE*}"><span>{!VIEW}</span></a></p>
		</div></article>
	{+END}
{+END}
