var sb_cc_timer=null;
var sb_last_message_id=null;

function sb_chat_check(last_message_id,last_event_id)
{
	sb_last_message_id=last_message_id;
	var url="{$FIND_SCRIPT*,messages}?action=new&no_reenter_message=1&room_id="+window.sb_room_id+"&message_id="+((last_message_id===null)?-1:last_message_id)+"&event_id="+last_event_id;
	do_ajax_request(url+keep_stub(false),sb_chat_check_response);
}

function sb_chat_check_response(ajax_result_frame,ajax_result)
{
	if (window.sb_cc_timer!==null) window.clearTimeout(window.sb_cc_timer);
	window.sb_cc_timer=window.setTimeout(function() {
		sb_chat_check(window.sb_last_message_id,-1);
	},10000);

	if (ajax_result) sb_handle_signals(ajax_result);
}

function sb_handle_signals(ajax_result)
{
	var messages=ajax_result.childNodes,previous=window.sb_last_message_id;
	var pending=[],seen={};
	for (var i=0;i<messages.length;i++)
	{
		if (messages[i].nodeName!='div') continue;
		var raw=messages[i].getAttribute('id') || messages[i].id;
		if (!/^[0-9]+$/.test(raw)) continue;
		var id=parseInt(raw,10);
		if ((id<=previous) || seen[id]) continue;
		seen[id]=true;
		pending.push({id:id,node:messages[i]});
	}

	// Once an empty room has loaded, its first live message is not backlog.
	if ((previous===-1) && !pending.length) window.sb_last_message_id=0;

	pending.sort(function(a,b) { return a.id-b.id; });
	for (var j=0;j<pending.length;j++)
	{
		window.sb_last_message_id=pending[j].id;
		if (previous==-1) continue;
		var html=get_inner_html(pending[j].node);
		if (html.indexOf('((SHAKE))')!=-1) do_shake();
		else show_ghost(html);
	}

	// Refresh only our own frame, once per batch. Parent DOM access is unnecessary.
	if (pending.length && (previous!=-1) && (window.parent!==window) && (window.location.href.indexOf('posted')==-1))
	{
		window.location.reload();
	}
}
