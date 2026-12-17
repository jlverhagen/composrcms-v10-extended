// Run from the Core checkout with node docs/extended/probes/shoutr-client.cjs
const fs = require('node:fs'), vm = require('node:vm'), assert = require('node:assert/strict');
const root = process.argv[2] || require('node:path').resolve(__dirname, '../../..');
let assertions = 0;
function equal(actual, expected) { assertions++; assert.deepEqual(actual, expected); }
const timers = new Map(), displayed = [], children = [];
let serial = 0, reloads = 0, requests = [], reduced = false, animation, effects = 0;
const body = {
    appendChild(node) { children.push(node); node.parentNode = this; },
    removeChild(node) { children.splice(children.indexOf(node), 1); node.parentNode = null; },
    animate() { effects++; return animation = {}; }
};
const storage = new Map(), fields = {};
let now = 100000;
function liveRegion() {
    const attributes = {role:'status','aria-atomic':'true'};
    return {
        visible:true,
        getClientRects() { return this.visible ? [{}] : []; },
        closest() { return this.excluded ? this : null; },
        getAttribute(name) { return attributes[name] ?? null; },
        setAttribute(name,value) { attributes[name]=value; },
        removeAttribute(name) { delete attributes[name]; },
        set textContent(value) {
            this.text=value;
            if (this.getAttribute('role')==='status') displayed.push(...value.split(' • '));
        },
        get textContent() { return this.text; }
    };
}
for (const id of [12,13,14,15]) {
    fields['shoutr_motion_'+id] = [{},{}];
    fields['shoutr_live_'+id] = [liveRegion(),liveRegion()];
}
const ctx = vm.createContext({
    getComputedStyle:node=>({visibility:node.visibility || "visible"}),
    Date:{now:()=>now},
    sessionStorage:{getItem:key=>storage.get(key),setItem:(key,value)=>storage.set(key,value)},
    document: {body, getElementsByName:()=>[], getElementsByClassName:key=>fields[key] || [],
        createElement: () => ({style: {},setAttribute(k,v) { this[k]=v; }})},
    parent: {document: {getElementsByTagName: () => [{}, {}]}, frames: {}},
    location: {href: 'about:blank', reload() { reloads++; }},
    setTimeout(fn, ms) { timers.set(++serial, {fn, ms}); return serial; },
    clearTimeout(id) { timers.delete(id); },
    matchMedia: () => ({matches: reduced}),
    keep_stub: () => '', do_ajax_request(url, callback) { const xhr={url, callback, status:200}; requests.push(xhr); return xhr; },
    set_opacity() {}, get_window_width: () => 640, get_window_height: () => 480,
    find_width: () => 50, find_height: () => 30, get_window_scroll_x: () => 0, get_window_scroll_y: () => 0
});
ctx.window = ctx;
for (const file of ['shake', 'text_ghosts', 'shoutbox']) {
    vm.runInContext(fs.readFileSync(root + '/themes/default/javascript_custom/' + file + '.js','utf8'), ctx);
}
const batch = (...ids) => ({childNodes: ids.map(id => ({nodeName:'div',getAttribute:key=>key==='id'?String(id):null,
    getElementsByTagName:()=>[],getElementsByClassName:()=>[],textContent:'msg'+id}))});
const start = id => ctx.sb_chat_check(-1,-1,id);
// Exercise the CMS success/failure selector in the same VM as the client.
const ajax = fs.readFileSync(root + '/themes/default/javascript/ajax.js','utf8');
vm.runInContext(ajax.match(/function call_ajax_method\([\s\S]*?\n\}/)[0],ctx);
const respond = data => ctx.call_ajax_method(requests.at(-1).callback,data ? {} : null,data);
function tick(room) {
    const id = ctx.sb_rooms[room].timer;
    const timer = timers.get(id);
    timers.delete(id);
    timer.fn();
}
ctx.sb_chat_check(1,-1,12);
const room = ctx.sb_rooms[12];
start(12);
equal(requests.length, 1);
respond(batch(2,3,4));
equal(room.cursor, 4);
equal(displayed, ['msg2','msg3','msg4']);
equal(reloads, 1);
equal(children.length,0);
equal(fields.shoutr_live_12[1].textContent,'msg2 • msg3 • msg4');
function motion(id,enabled) {
    const box=fields['shoutr_motion_'+id][0];
    box.checked=enabled;
    box.onchange();
}
motion(12,true);
equal(fields.shoutr_motion_12[1].checked,true);
equal(storage.get('shoutr.motion.12'),'1');
Object.defineProperty(ctx.parent, 'document', {get() { throw Error('unexpected parent access'); }});
start(12);
equal(requests.length, 1);
tick(12);
respond(batch(7,5,6,6,4,'8x'));
equal(displayed.slice(3), ['msg5','msg6','msg7']);
equal(reloads, 2);
tick(12);
respond(null);
equal([...timers.values()].filter(t => t.ms === 10000).length, 1);
tick(12);
equal(requests.length, 4);
equal(requests.at(-1).url.includes('room_id=12&message_id=7&'),true);
respond(batch());
start(13);
respond(batch(10,9));
const second = ctx.sb_rooms[13];
equal(second.cursor, 10);
equal(displayed.length, 6);
equal(children.length,1);
equal(children[0].textContent,'msg7');
equal(children[0]['aria-hidden'],'true');
equal(children[0].style.pointerEvents,'none');
body.removeChild(children[0]);
for (const t of timers.values()) if (t.ms < 10000) t.fn();
equal(children.length, 0);
ctx.do_shake();
ctx.do_shake();
equal(effects, 1);
animation.oncancel();
ctx.do_shake();
equal(effects, 2);
animation.onfinish();
reduced = true;
ctx.do_shake();
equal(effects, 2);
for (const [id,t] of timers) if (t.ms < 10000) timers.delete(id);
ctx.show_ghost('still');
equal([...timers.values()].filter(t=>t.ms<10000).map(t=>t.ms),[0,3600]);
ctx.location.href = 'about:blank?posted=1';
tick(13); respond(batch(11));
equal(reloads, 2);
const shake = batch(12);
shake.childNodes[0].textContent = '((SHAKE))';
reduced = false;
equal(second.motion,false);
motion(13,true);
tick(13); respond(shake);
equal(effects, 3);
equal(second.cursor, 12);
equal(displayed.length, 7);
equal(children[0].className, 'ghost');
equal(children[0].style.position, 'absolute');
// A successful empty initial poll must finish backlog suppression.
// A failed poll must leave it intact so that old messages are never animated.
start(14);
const empty = ctx.sb_rooms[14];
respond(null);
equal(empty.cursor, -1);
tick(14); respond(batch());
equal(empty.cursor, 0);
tick(14); respond(batch(1));
tick(14); respond(batch(1));
equal(empty.cursor, 1);
equal(displayed.slice(7), ['msg1']);
tick(12);
const firstReply = requests.at(-1);
tick(13);
equal(requests.at(-1).url.includes('room_id=13&message_id=12&'), true);
respond(batch(13));
ctx.call_ajax_method(firstReply.callback,{},batch(8));
equal(displayed.slice(8), ['msg13','msg8']);
equal([room.cursor,second.cursor,empty.cursor], [8,13,1]);
equal([...timers.values()].filter(t=>t.ms===10000).length,3);
animation.onfinish();
function signal(id) {
    const data=batch(id);
    data.childNodes[0].getElementsByTagName=()=>[{textContent:' ((SHAKE)) '}];
    return data;
}
tick(12); respond(signal(9));
equal(effects,3);
now+=30000;
tick(12); respond(signal(10));
equal(effects,4);
animation.onfinish();
now+=30000;
reduced=true;
const before=children.length;
tick(12); respond(batch(11));
equal(children.length,before);
equal(displayed.at(-1),'msg11');
tick(12); respond(signal(12));
equal(effects,4);
reduced=false;
motion(12,false);
tick(12); respond(signal(13));
equal(effects,4);
equal(storage.get('shoutr.motion.12'),'0');
const plain=batch(14);
plain.childNodes[0].textContent='test ((SHAKE)) phrase';
tick(12); respond(plain);
equal(displayed.at(-1),'test ((SHAKE)) phrase');
equal(room.cursor,14);
const foreign=batch(15);
foreign.childNodes[0].getAttribute=k=>k==='room_id'?'13':'15';
tick(12); respond(foreign);
equal(room.cursor,14);
const restored={id:13};
ctx.sb_bind_motion(restored);
equal(restored.motion,true);
Object.defineProperty(ctx,'sessionStorage',{get(){throw Error('storage unavailable');}});
start(15); respond(batch());
equal(ctx.sb_rooms[15].motion,false);
motion(15,true);
equal(ctx.sb_rooms[15].motion,true);
const formatted=batch(1);
formatted.childNodes[0].getElementsByTagName=()=>[{textContent:'Hello <world>'}];
formatted.childNodes[0].getElementsByClassName=()=>[{textContent:'By Sam'}];
tick(15); respond(formatted);
equal(fields.shoutr_live_15[1].textContent,'By Sam - Hello <world>');
equal(children.at(-1).textContent,'By Sam - Hello <world>');
equal(children.at(-1).innerHTML,undefined);
// In a frame a poll for one room must preserve a draft in another block.
ctx.location.href = 'about:blank';
const draft = {value:'unfinished'};
ctx.document.getElementsByName = name => name === 'shoutbox_message' ? [{value:''},draft] : [];
const beforeDraft = reloads;
tick(15); respond(batch(2));
equal(reloads,beforeDraft);
equal(ctx.sb_rooms[15].cursor,2);
equal(fields.shoutr_live_15[1].textContent,'msg2');
draft.value = '';
ctx.document.activeElement = draft;
tick(15); respond(batch(3));
equal(reloads,beforeDraft);
ctx.document.activeElement = null;
tick(15); respond(batch(4));
equal(reloads,beforeDraft+1);
// Duplicate views remain readable, but only a rendered copy announces each batch.
const views=fields.shoutr_live_15;
const statusRoles=nodes=>nodes.map(n=>n.getAttribute('role'));
equal(statusRoles(views),['status',null]);
equal(statusRoles(fields.shoutr_live_12),['status',null]);
views[0].visible=false;
tick(15); respond(batch(5,6));
equal(statusRoles(views),[null,'status']);
equal(views[1].getAttribute('aria-atomic'),'true');
equal(views[0].textContent,views[1].textContent);
equal(displayed.slice(-2),['msg5','msg6']);
views[0].visible=true;
views[1].excluded=true;
views.push(liveRegion());
const oldCount=displayed.length;
tick(15); respond(batch(7,7));
equal(statusRoles(views),['status',null,null]);
equal(views.map(v=>v.textContent),['msg7','msg7','msg7']);
equal(displayed.length,oldCount+1);
views.shift();
tick(15); respond(batch(8));
equal(statusRoles(views),[null,'status']);
equal(displayed.length,oldCount+2);
views.shift();
tick(15); respond(batch(9));
equal(statusRoles(views),['status']);
equal(displayed.at(-1),'msg9');
tick(15); respond(batch(9));
equal(displayed.length,oldCount+3);
views[0].visibility='hidden';
tick(15); respond(batch(10));
equal(statusRoles(views),[null]);
equal(displayed.length,oldCount+3);
equal(views[0].textContent,'msg10');
// A signed-out tab must stop polling the affected room without losing a draft.
const duplicateViews = fields.shoutr_live_12;
draft.value = 'unsent';
const beforeDenied = displayed.length;
const previousCursor = room.cursor;
tick(12);
const denied = requests.at(-1);
denied.status = 401;
ctx.call_ajax_method(denied.callback,denied,null);
equal(room.busy,false);
equal(room.timer,null);
equal(room.cursor,previousCursor);
equal(draft.value,'unsent');
equal(displayed.length,beforeDenied+1);
equal(duplicateViews[0].textContent,duplicateViews[1].textContent);
equal(duplicateViews[0].textContent.includes('Live updates paused'),true);
const countAfterDenied = requests.length;
start(12);
equal(requests.length,countAfterDenied);
tick(13);
requests.at(-1).status=0;
respond(null);
equal(timers.get(second.timer).ms,10000);
tick(13);
requests.at(-1).status=503;
respond(null);
equal(timers.get(second.timer).ms,10000);
tick(13);
respond(batch(21));
equal(second.cursor,21);
tick(13);
requests.at(-1).status=403;
respond(null);
equal(second.timer,null);
equal(second.cursor,21);
equal(displayed.at(-1),duplicateViews[0].textContent);
const tpl = fs.readFileSync(root + '/themes/default/templates_custom/BLOCK_SIDE_SHOUTBOX.tpl','utf8');
equal(tpl.includes('window.top'),false);
equal(tpl.includes('id="shoutbox_message"'),false);
equal(tpl.includes('sb_chat_check({LAST_MESSAGE_ID%},-1,sb_room_id)'),true);
console.log('SHOUTR_NODE_SUMMARY ' + JSON.stringify({node: process.version, assertions, scripts: 4, failures: [],
    known_iframe_counter_bug_reproduced: false, limits: 'Synthetic DOM, timers and AJAX only. Browser and CMS integration pending.'}));
