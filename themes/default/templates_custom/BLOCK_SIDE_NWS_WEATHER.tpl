<section class="box box___block_side_nws_weather" aria-label="{!NWS_TITLE}" style="overflow-wrap:anywhere"><div class="box_inner">
    <h2>{!NWS_TITLE}</h2>
    <p><strong>{LOCATION*}</strong></p>
    <h3>{!NWS_ALERT_HEADING}</h3>
    {+START,LOOP,ALERTS}
        <p><strong>{EVENT*}</strong><br />{HEADLINE*}<br />{!NWS_UNTIL} {UNTIL*}</p>
    {+END}
    {+START,IF_EMPTY,{CHECKED}}<p>{!NWS_ALERT_UNAVAILABLE}</p>{+END}
    {+START,IF_NON_EMPTY,{CHECKED}}
        {+START,IF_EMPTY,{ALERTS}}<p>{!NWS_NONE}</p>{+END}
        <p>{!NWS_CHECKED} {CHECKED*}</p>
    {+END}
    <p><a href="https://www.weather.gov/">{!NWS_SOURCE}</a></p>
    <p>{!NWS_NOTICE}</p>
    <h3>{!NWS_FORECAST_HEADING}</h3>
    {+START,IF_EMPTY,{ROWS}}<p>{!NWS_MISSING}</p>{+END}
    {+START,IF_NON_EMPTY,{ROWS}}
        <p>{!NWS_ISSUED} {ISSUED*}</p>
        <dl>
            {+START,LOOP,ROWS}
                <dt>{LABEL*} <strong>{VALUE*}</strong></dt>
                <dd>{START*} {!NWS_TO} {FINISH*}</dd>
            {+END}
        </dl>
    {+END}
</div></section>
