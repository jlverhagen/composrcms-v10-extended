<!DOCTYPE html>
<html lang="{+START,IF_PASSED,LANG}{$LCASE*,{LANG}}{+END}{+START,IF_NON_PASSED,LANG}{$LCASE*,{$LANG}}{+END}" dir="{!dir}">
<head>
<meta http-equiv="Content-Type" content="text/html; charset={$LCASE*,{$CHARSET}}" />
<title>{TITLE*}</title>
{CSS}
</head>
<body style="font-size: 100%; line-height: 1.5" class="email_body">
	<div style="word-wrap: break-word; overflow-wrap: anywhere">
		{CONTENT}
	</div>
</body>
</html>
