<article class="starter_choice">
    <h3>{NAME*}</h3>
    {+START,IF_NON_EMPTY,{IMAGE}}
        <a href="{IMAGE*}"><img src="{IMAGE*}" alt="{ALT*}" /><br />{!STARTER_PREVIEW}</a>
    {+END}
    <p>{DESCRIPTION*}</p>
    <p>{NEEDS*}</p>
    {+START,IF_EMPTY,{PROBLEM}}
        <form method="post" action="{URL*}">
            {$INSERT_SPAMMER_BLACKHOLE}
            <input type="hidden" name="starter_id" value="{KEY*}" />
            <button class="button_screen buttons__proceed" type="submit">{SUBMIT*}</button>
        </form>
    {+END}
    {+START,IF_NON_EMPTY,{PROBLEM}}<p><strong>{PROBLEM*}</strong></p>{+END}
</article>
