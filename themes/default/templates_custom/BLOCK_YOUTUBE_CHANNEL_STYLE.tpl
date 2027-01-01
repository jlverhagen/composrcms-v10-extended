<article class="youtube_channel_video" style="margin:1em 0;display:flex;flex-wrap:wrap;gap:1em;align-items:flex-start;{+START,IF,{$OR,{$EQ,{STYLE},1},{$EQ,{STYLE},4}}}flex-direction:column;{+END}">
    <div style="min-width:0;max-width:100%;overflow-wrap:anywhere;{+START,IF,{THUMB_PLACED}}width:100%;{+END}{+START,IF,{$OR,{$EQ,{STYLE},2},{$EQ,{STYLE},3}}}flex:1 1 16em;{+END}">
        <h4><a href="{VIDEO_URL*}" rel="noreferrer">{VIDEO_TITLE*}</a></h4>
        <p>{DURATION_NUMERIC*}
            {+START,IF_NON_EMPTY,{UPLOAD_DATE}} &middot; <time datetime="{UPLOAD_DATE*}">{$FROM_TIMESTAMP,%d %B %Y,{$TO_TIMESTAMP,{UPLOAD_DATE}}}</time>{+END}
            {+START,IF_NON_EMPTY,{VIEWS}} &middot; {VIEWS*} views{+END}
            {+START,IF_NON_EMPTY,{RATING_LIKES}} &middot; {RATING_LIKES*} likes{+END}
        </p>
        {+START,IF,{$AND,{THUMB_PLACED},{NOTHUMBPLAYER}}}
        <div class="youtube_channel_details" style="{+START,IF,{$AND,{THUMB_LEFT},{$NEQ,{STYLE},3}}}display:grid;grid-template-columns:minmax(0,auto) minmax(55%,1fr);column-gap:0.75em;{+END}">
            <div style="min-width:0">
            {+START,IF,{THUMB_AUTO}}
                <img style="max-width:100%;height:auto" src="https://i.ytimg.com/vi/{VIDEO_ID*}/{THUMB_NAME*}.jpg" alt="{VIDEO_TITLE*}" referrerpolicy="no-referrer" />
            {+END}
            {+START,IF,{$NOT,{THUMB_AUTO}}}
                <button type="button" class="button_screen" style="white-space:normal;max-width:100%;overflow-wrap:anywhere" data-youtube-load="preview" data-video="{VIDEO_ID*}" data-title="{VIDEO_TITLE*}" data-thumb="{THUMB_INDEX*}">Load YouTube thumbnail for {VIDEO_TITLE*}</button>
            {+END}
            </div>
        {+END}
        {+START,IF,{$NEQ,{STYLE},3}}
            <p style="white-space:pre-wrap;{+START,IF,{$AND,{THUMB_LEFT},{NOTHUMBPLAYER}}}border-left:1px solid currentColor;padding-left:0.75em;margin:0;{+END}">{+START,IF,{$EQ,{DESCRIPTION_TYPE},short}}{DESCRIPTION_SHORT*}{+START,IF,{DESCRIPTION_SHORTENED}}&hellip;{+END}{+END}{+START,IF,{$NEQ,{DESCRIPTION_TYPE},short}}{DESCRIPTION*}{+END}</p>
        {+END}
        {+START,IF,{$AND,{THUMB_PLACED},{NOTHUMBPLAYER}}}</div>{+END}
    </div>
    <div style="width:{PLAYERWIDTH*}px;max-width:100%;text-align:{PLAYERALIGN*};{+START,IF,{$NEQ,{STYLE},1}}order:-1;{+END}">
        {+START,IF,{$AND,{SHOWPLAYER},{EMBEDPLAYER_ALLOWED}}}
            {+START,IF,{PLAYER_AUTO}}
                <iframe title="{VIDEO_TITLE*}" width="{PLAYERWIDTH*}" height="{PLAYERHEIGHT*}" style="border:0;max-width:100%" src="https://www.youtube-nocookie.com/embed/{VIDEO_ID*}" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen="allowfullscreen"></iframe>
            {+END}
            {+START,IF,{$NOT,{PLAYER_AUTO}}}
                <button type="button" class="button_screen" data-youtube-load="player" data-video="{VIDEO_ID*}" data-title="{VIDEO_TITLE*}" data-width="{PLAYERWIDTH*}" data-height="{PLAYERHEIGHT*}">Load YouTube player for {VIDEO_TITLE*}</button>
            {+END}
        {+END}
        {+START,IF,{$AND,{NOTHUMBPLAYER},{$NOT,{THUMB_PLACED}}}}
            {+START,IF,{THUMB_AUTO}}
                <img style="max-width:100%;height:auto" src="https://i.ytimg.com/vi/{VIDEO_ID*}/{THUMB_NAME*}.jpg" alt="{VIDEO_TITLE*}" referrerpolicy="no-referrer" />
            {+END}
            {+START,IF,{$NOT,{THUMB_AUTO}}}
                <button type="button" class="button_screen" style="white-space:normal;max-width:100%;overflow-wrap:anywhere" data-youtube-load="preview" data-video="{VIDEO_ID*}" data-title="{VIDEO_TITLE*}" data-thumb="{THUMB_INDEX*}">Load YouTube thumbnail for {VIDEO_TITLE*}</button>
            {+END}
        {+END}
        <p>YouTube hosts the player and thumbnails. <a href="{VIDEO_URL*}" rel="noreferrer">Watch on YouTube</a></p>
    </div>
</article>
{+START,IF,{$EQ,{COUNT},{MAX_VIDEOS}}}
    {+START,IF_NON_EMPTY,{FOR_MORE_URL}}<p>{FOR_MORE_LEAD*} <a href="{FOR_MORE_URL*}" rel="noreferrer">{+START,IF_NON_EMPTY,{FOR_MORE_TEXT}}{FOR_MORE_TEXT*}{+END}{+START,IF_EMPTY,{FOR_MORE_TEXT}}More videos{+END}</a></p>{+END}
{+END}
