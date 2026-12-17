var sb_rooms={};

function sb_chat_check(last_message_id,last_event_id,room_id)
{
	// Older single-room templates supply the room as a global.
	if (typeof room_id=='undefined') room_id=window.sb_room_id;
	if (typeof room_id!='number') return;
	var room=sb_rooms[room_id];
	if (!room)
	{
		room=sb_rooms[room_id]={cursor:(last_message_id===null)?-1:last_message_id,timer:null,busy:false};
	}
	if (room.busy || (room.timer!==null)) return;
	room.busy=true;
	var url="{$FIND_SCRIPT*,messages}?action=new&no_reenter_message=1&room_id="+room_id+"&message_id="+room.cursor+"&event_id="+last_event_id;
	var complete=function(ajax_result_frame,ajax_result) {
		room.busy=false;
		room.timer=window.setTimeout(function() {
			room.timer=null;
			sb_chat_check(room.cursor,-1,room_id);
		},10000);
		if (ajax_result) sb_handle_signals(ajax_result,room);
	};
	// Composr only invokes the second callback on a transport failure.
	do_ajax_request(url+keep_stub(false),[complete,complete]);
}

function sb_handle_signals(ajax_result,room)
{
	var messages=ajax_result.childNodes,previous=room.cursor;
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
	if ((previous===-1) && !pending.length) room.cursor=0;

	pending.sort(function(a,b) { return a.id-b.id; });
	for (var j=0;j<pending.length;j++)
	{
		room.cursor=pending[j].id;
		if (previous==-1) continue;
		var html=get_inner_html(pending[j].node);
		if (html.indexOf('((SHAKE))')!=-1) do_shake();
		else show_ghost(html);
	}

	// Refresh only our own frame, once per batch. Parent DOM access is unnecessary.
	if (pending.length && (previous!=-1) && (window.parent!==window) && (!/[?&]posted=1(&|#|$)/.test(window.location.href)))
	{
		window.location.reload();
	}
}
