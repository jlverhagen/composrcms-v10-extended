<div class="float_surrounder" id="cse">
	<p id="no_search_entered" class="nothing_here" hidden="hidden">{!NO_SEARCH_ENTERED}</p>
	<script>
		(function () {
			var notice = document.getElementById('no_search_entered');
			if (notice) {
				notice.hidden = !!(new URLSearchParams(window.location.search).get('q') || '').trim();
			}
		})();
	</script>
	<div class="gcse-searchresults-only" data-queryParameterName="q"></div>
</div>
