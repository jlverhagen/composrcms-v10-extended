<article class="youtube_channel_video" style="margin:1em 0;display:flex;flex-wrap:wrap;gap:1em;align-items:flex-start;{+START,IF,{$OR,{$EQ,{STYLE},1},{$EQ,{STYLE},4}}}flex-direction:column;{+END}">
    <div style="min-width:0;max-width:100%;overflow-wrap:anywhere;{+START,IF,{$OR,{$EQ,{STYLE},2},{$EQ,{STYLE},3}}}flex:1 1 16em;{+END}">
        <h4><a href="{VIDEO_URL*}" rel="noreferrer">{VIDEO_TITLE*}</a></h4>
        <p>{DURATION_NUMERIC*}
            {+START,IF_NON_EMPTY,{UPLOAD_DATE}} &middot; <time datetime="{UPLOAD_DATE*}">{$FROM_TIMESTAMP,%d %B %Y,{$TO_TIMESTAMP,{UPLOAD_DATE}}}</time>{+END}
            {+START,IF_NON_EMPTY,{VIEWS}} &middot; {VIEWS*} views{+END}
            {+START,IF_NON_EMPTY,{RATING_LIKES}} &middot; {RATING_LIKES*} likes{+END}
        </p>
        {+START,IF,{$NEQ,{STYLE},3}}
            <p style="white-space:pre-wrap">{+START,IF,{$EQ,{DESCRIPTION_TYPE},short}}{DESCRIPTION_SHORT*}{+START,IF,{DESCRIPTION_SHORTENED}}&hellip;{+END}{+END}{+START,IF,{$NEQ,{DESCRIPTION_TYPE},short}}{DESCRIPTION*}{+END}</p>
        {+END}
    </div>
    <div style="width:{PLAYERWIDTH*}px;max-width:100%;text-align:{PLAYERALIGN*};{+START,IF,{$NEQ,{STYLE},1}}order:-1;{+END}">
        {+START,IF,{$AND,{SHOWPLAYER},{EMBEDPLAYER_ALLOWED}}}
            <button type="button" class="button_screen" data-youtube-load="player" data-video="{VIDEO_ID*}" data-title="{VIDEO_TITLE*}" data-width="{PLAYERWIDTH*}" data-height="{PLAYERHEIGHT*}">Load YouTube player for {VIDEO_TITLE*}</button>
        {+END}
        {+START,IF,{NOTHUMBPLAYER}}
            <button type="button" class="button_screen" data-youtube-load="preview" data-video="{VIDEO_ID*}" data-title="{VIDEO_TITLE*}" data-thumb="{THUMB_INDEX*}">Load YouTube thumbnail for {VIDEO_TITLE*}</button>
        {+END}
        <p>Loading media connects to YouTube. <a href="{VIDEO_URL*}" rel="noreferrer">Watch on YouTube</a></p>
    </div>
</article>
{+START,IF,{$EQ,{COUNT},{MAX_VIDEOS}}}
    {+START,IF_NON_EMPTY,{FOR_MORE_URL}}<p>{FOR_MORE_LEAD*} <a href="{FOR_MORE_URL*}" rel="noreferrer">{+START,IF_NON_EMPTY,{FOR_MORE_TEXT}}{FOR_MORE_TEXT*}{+END}{+START,IF_EMPTY,{FOR_MORE_TEXT}}More videos{+END}</a></p>{+END}
{+END}
