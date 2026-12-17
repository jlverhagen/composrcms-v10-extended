var sb_shaking=false;

function do_shake()
{
	if (sb_shaking || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) return;

	// The animation has its own lifetime and never overwrites inline styles.
	var body=document.body;
	if (!body || !body.animate) return;
	sb_shaking=true;
	var animation=body.animate([
		{transform:'translate(0,0)'},
		{transform:'translate(-5px,3px)'},
		{transform:'translate(4px,-3px)'},
		{transform:'translate(0,0)'}
	],{duration:160,iterations:3});
	animation.onfinish=animation.oncancel=function() { sb_shaking=false; };
}
