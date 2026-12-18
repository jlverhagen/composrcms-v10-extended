{$REQUIRE_JAVASCRIPT,jquery}
{$REQUIRE_JAVASCRIPT,unslider}

{+START,IF_NON_EMPTY,{WIDTH}}<div style="width: {WIDTH*}; max-width: 100%">{+END}
	<div id="{SLIDER_ID*}" data-slide-label="{!UNSLIDER_SLIDE}" data-pause-label="{!UNSLIDER_PAUSE}" data-play-label="{!UNSLIDER_PLAY}" class="unslider{+START,IF_EMPTY,{WIDTH}{HEIGHT}} responsive{+END}"{+START,IF_NON_EMPTY,{HEIGHT}} style="height: {HEIGHT*}"{+END}>
		<ul>
			{+START,LOOP,SLIDES}
				<li{+START,IF_NON_EMPTY,{SLIDE_COLOR}} style="background-color: #{SLIDE_COLOR%}"{+END}>
					{$TRIM,{$LOAD_PAGE,_unslider_{SLIDE_PAGE},{SLIDE_ZONE}}}
				</li>
			{+END}
		</ul>
	</div>
{+START,IF_NON_EMPTY,{WIDTH}}</div>{+END}

<script>// <![CDATA[
	(function (script) {
		var container=script && script.previousElementSibling;
		if (!container) return;
		var slider={+START,IF_NON_EMPTY,{WIDTH}}container.firstElementChild{+END}{+START,IF_EMPTY,{WIDTH}}container{+END};
		if (!slider) return;
		add_event_listener_abstract(window,'load',function() {
			var base=slider.id || 'unslider', suffix=2;
			if (!slider.id) slider.id=base;
			while (document.getElementById(slider.id) && document.getElementById(slider.id)!==slider) {
				slider.id=base+'-'+suffix++;
			}
			$(slider).unslider({
				fluid: {$?,{FLUID},true,false},
				dots: {$?,{BUTTONS},true,false},
				keys: {$?,{KEYPRESSES},true,false},
				delay: {$?,{$IS_EMPTY,{DELAY}},false,{DELAY%}},
				{+START,IF_NON_EMPTY,{HEIGHT}}balanceheight: false,{+END}
				speed: {SPEED%}
			});
		});
	})(document.currentScript);
//]]></script>
