{$,The page editor uses this marker. Only an active nested preview should suppress another list.}
{$SET-,has_comcode_page_children_block,1}
{+START,IF,{$NOT,{$GET,child_preview_active,1}}}
	{$SET-,child_preview_active,1}

	{+START,IF_ARRAY_NON_EMPTY,CHILDREN}
		<h2>{!PAGES}</h2>
		{+START,LOOP,CHILDREN}
			<div class="box"><div class="box_inner">
				{$SET,PAGE,{$PREG_REPLACE,<h1[^<>]*>.*</h1>,,{$PREG_REPLACE,<figure[^<>]*>.*</figure>,,{$PREG_REPLACE,<div class="box staff_actions">.*</div>,,{$PREG_REPLACE,Comments.*,,{$LOAD_PAGE,{PAGE},{ZONE},1,1}},Us},Us},Us}}
				{$SET,IMAGE,{$?,{$IN_STR,{$GET,PAGE},<img},{$PREG_REPLACE,^.*(<img[^>]*>).*$,\1,{$GET,PAGE},sU},}}

				<h3>{TITLE*}</h3>

				{+START,IF_NON_EMPTY,{$GET,IMAGE}}
					<div class="right float_separation">
						{$PREG_REPLACE, class="[^"]*",,{$PREG_REPLACE, width="\d+" height="\d+", width="100",{$GET,IMAGE}}}
					</div>
				{+END}

				{$STRIP_TAGS,{$TRUNCATE_LEFT,{$GET,PAGE},400,0,1},<div><p><em><i><b><strong><br>}

				<p>
					<a class="button_screen_item buttons__more" href="{$PAGE_LINK*,{ZONE}:{PAGE}}"><span>{!VIEW}</span></a>
				</p>
			</div></div>
		{+END}
	{+END}

	{$SET-,child_preview_active,0}
{+END}
