<article class="starter_choice">
    <h3>{NAME*}</h3>
    {+START,IF_NON_EMPTY,{IMAGE}}
        <details class="starter_preview">
            <summary><img src="{IMAGE*}" alt="{ALT*}" /><span>{!STARTER_PREVIEW}</span></summary>
            <div tabindex="0" role="region" aria-label="{NAME*}"><img src="{IMAGE*}" alt="{ALT*}" /></div>
        </details>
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
