var sb_rooms={};
var sb_next_shake=0;

function sb_motion(room,enabled)
{
	room.motion=enabled;
	var controls=document.getElementsByClassName('shoutr_motion_'+room.id);
	for (var i=0;i<controls.length;i++) controls[i].checked=enabled;
}

function sb_bind_motion(room)
{
	var key='shoutr.motion.'+room.id;
	var enabled=false;
	try { enabled=window.sessionStorage.getItem(key)==='1'; } catch (e) {}
	sb_motion(room,enabled);
	var controls=document.getElementsByClassName('shoutr_motion_'+room.id);
	for (var i=0;i<controls.length;i++)
	{
		controls[i].onchange=function() {
			sb_motion(room,this.checked);
			try { window.sessionStorage.setItem(key,this.checked?'1':'0'); } catch (e) {}
		};
	}
}

// Repeated blocks share a poll. Keep every copy readable, with one live status per room.
function sb_live_views(room)
{
	var views=document.getElementsByClassName('shoutr_live_'+room.id);
	var primary=null;
	for (var i=0;i<views.length;i++)
	{
		var view=views[i];
		if (!primary && view.getClientRects().length && !view.closest('[aria-hidden="true"],[inert]') && window.getComputedStyle(view).visibility==='visible')
		{
			primary=view;
			if (view.getAttribute('role')!=='status')
			{
				view.setAttribute('role','status');
				view.setAttribute('aria-atomic','true');
			}
		}
		else if (view.getAttribute('role')==='status')
		{
			view.removeAttribute('role');
			view.removeAttribute('aria-atomic');
		}
	}
	return views;
}

function sb_chat_check(last_message_id,last_event_id,room_id)
{
	// Older single-room templates supply the room as a global.
	if (typeof room_id=='undefined') room_id=window.sb_room_id;
	if (typeof room_id!='number') return;
	var room=sb_rooms[room_id];
	if (!room)
	{
		room=sb_rooms[room_id]={id:room_id,cursor:(last_message_id===null)?-1:last_message_id,timer:null,busy:false};
		sb_bind_motion(room);
		sb_live_views(room);
	}
	if (room.stopped || room.busy || (room.timer!==null)) return;
	room.busy=true;
	var url="{$FIND_SCRIPT*,messages}?action=new&no_reenter_message=1&room_id="+room_id+"&message_id="+room.cursor+"&event_id="+last_event_id;
	var complete=function(ajax_result_frame,ajax_result) {
		room.busy=false;
		// The CMS passes XML or a null frame for some errors. Check the request itself.
		var status=request && request.status;
		request=null;
		if ((status===401) || (status===403))
		{
			room.timer=null;
			room.stopped=true;
			var views=sb_live_views(room);
			for (var i=0;i<views.length;i++) views[i].textContent='Live updates paused. Reload this page to check your access.';
			return;
		}
		room.timer=window.setTimeout(function() {
			room.timer=null;
			sb_chat_check(room.cursor,-1,room_id);
		},10000);
		if (ajax_result) sb_handle_signals(ajax_result,room);
	};
	// Composr only invokes the second callback on a transport failure.
	var request=do_ajax_request(url+keep_stub(false),[complete,complete]);
}

function sb_handle_signals(ajax_result,room)
{
	var messages=ajax_result.childNodes,previous=room.cursor;
	var pending=[],seen={};
	for (var i=0;i<messages.length;i++)
	{
		if (messages[i].nodeName!='div') continue;
		var source=messages[i].getAttribute('room_id');
		if (source && source!==String(room.id)) continue;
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
	var lines=[],shake=false;
	for (var j=0;j<pending.length;j++)
	{
		room.cursor=pending[j].id;
		if (previous==-1) continue;
		var node=pending[j].node;
		var quote=node.getElementsByTagName('blockquote')[0];
		var message=(quote || node).textContent.trim();
		if (message==='((SHAKE))') shake=true;
		else if (message)
		{
			var author=node.getElementsByClassName('chat_message_by')[0];
			lines.push((author?author.textContent.trim()+' - ':'')+message);
		}
	}

	// Keep the latest batch readable without replaying chat markup or moving the page.
	var motion=room.motion && !(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
	if (lines.length)
	{
		var live=sb_live_views(room);
		for (var k=0;k<live.length;k++) live[k].textContent=lines.join(' • ');
		if (motion) show_ghost(lines[lines.length-1]);
	}
	if (motion && shake && Date.now()>=sb_next_shake)
	{
		sb_next_shake=Date.now()+30000;
		do_shake();
	}

	// Refresh only our own frame, once per batch. Parent DOM access is unnecessary.
	if (pending.length && (previous!=-1) && (window.parent!==window) && (!/[?&]posted=1(&|#|$)/.test(window.location.href)))
	{
		// Reloading the frame would discard drafts in any block, including other rooms.
		var inputs=document.getElementsByName('shoutbox_message');
		for (var n=0;n<inputs.length;n++)
		{
			if ((inputs[n]===document.activeElement) || inputs[n].value) return;
		}
		window.location.reload();
	}
}
