{+START,IF,{REVIEW}}{TITLE}{+END}
<h2>{!STARTER_CHOOSE}</h2>
<p>{!STARTER_INTRO}</p>
<div class="starter_choices">{CARDS}</div>
{+START,IF,{REVIEW}}<p><a href="{BACK*}">{!STARTER_BACK}</a></p>{+END}
{+START,IF,{$NOT,{REVIEW}}}<h2>{!STARTER_CLASSIC}</h2><p>{!STARTER_CLASSIC_DESC}</p>{+END}
