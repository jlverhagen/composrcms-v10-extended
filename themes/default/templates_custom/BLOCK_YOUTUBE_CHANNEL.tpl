<section class="box box___block_youtube_channel"><div class="box_inner">
    {+START,IF_NON_EMPTY,{CHANNEL_TITLE}}<h3>{CHANNEL_TITLE*}</h3>{+END}
    {+START,IF_EMPTY,{CHANNEL_ERROR}}{CONTENT`}{+END}
    {+START,IF_NON_EMPTY,{CHANNEL_ERROR}}
        {+START,IF,{$IS_ADMIN}}<p>{CHANNEL_ERROR*}</p>{+END}
        {+START,IF,{$NOT,{$IS_ADMIN}}}<p>YouTube videos are currently unavailable.</p>{+END}
    {+END}
</div></section>
