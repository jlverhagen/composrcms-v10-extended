<section{+START,IF_NON_EMPTY,{PAGE_ANCHOR}} id="{PAGE_ANCHOR*}"{+END} class="box box___block_youtube_channel"><div class="box_inner">
    {+START,IF_NON_EMPTY,{CHANNEL_TITLE}}<h3>{CHANNEL_TITLE*}</h3>{+END}
    {+START,IF_EMPTY,{CHANNEL_ERROR}}{CONTENT}{+END}
    {+START,IF_NON_EMPTY,{CHANNEL_ERROR}}
        {+START,IF,{$IS_ADMIN}}<p>{CHANNEL_ERROR*}</p>{+END}
        {+START,IF,{$NOT,{$IS_ADMIN}}}<p>YouTube videos are currently unavailable.</p>{+END}
    {+END}
    {+START,IF_NON_EMPTY,{PAGE_LABEL}}
        <nav aria-label="{CHANNEL_TITLE*}" style="display:flex;gap:1em;flex-wrap:wrap;align-items:center;justify-content:center">
            {+START,IF_NON_EMPTY,{PREVIOUS_URL}}<a href="{PREVIOUS_URL*}">&larr; {PREVIOUS_LABEL*}</a>{+END}
            <span aria-current="page">{PAGE_LABEL*}</span>
            {+START,IF_NON_EMPTY,{NEXT_URL}}<a href="{NEXT_URL*}">{NEXT_LABEL*} &rarr;</a>{+END}
        </nav>
    {+END}
</div></section>
