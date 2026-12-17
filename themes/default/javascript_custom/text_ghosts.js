function show_ghost(message)
{
	var div=document.createElement('div');
	div.style.position='absolute';
	div.className='ghost';
	div.textContent=message;
	div.setAttribute('aria-hidden','true');
	div.style.pointerEvents='none';
	var reduced=window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var limit=reduced?1:36;
	for (var counter=0;counter<limit;counter++)
	{
		window.setTimeout(build_ghost_func(div,counter,limit), counter*100);
	}
	window.setTimeout(function() { if (div.parentNode) div.parentNode.removeChild(div); }, 3600);
	document.body.appendChild(div);
}

function build_ghost_func(div,counter,limit)
{
	return function() {
		if (!div.parentNode) return;
		div.style.fontSize=(1+0.05*counter)+'em';
		set_opacity(div,1.0-counter/limit/1.3);
		div.style.left=((get_window_width()-find_width(div))/2+get_window_scroll_x())+'px';
		div.style.top=((get_window_height()-find_height(div))/2-20+get_window_scroll_y())+'px';
	}
}
