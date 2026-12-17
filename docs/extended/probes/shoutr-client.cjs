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
const ctx = vm.createContext({
    document: {body, createElement: () => ({style: {}})},
    parent: {document: {getElementsByTagName: () => [{}, {}]}, frames: {}},
    location: {href: 'about:blank', reload() { reloads++; }},
    setTimeout(fn, ms) { timers.set(++serial, {fn, ms}); return serial; },
    clearTimeout(id) { timers.delete(id); },
    matchMedia: () => ({matches: reduced}),
    keep_stub: () => '', do_ajax_request(url, callback) { requests.push({url, callback}); },
    get_inner_html: node => node.html, set_inner_html(node, html) { displayed.push(html); },
    set_opacity() {}, get_window_width: () => 640, get_window_height: () => 480,
    find_width: () => 50, find_height: () => 30, get_window_scroll_x: () => 0, get_window_scroll_y: () => 0
});
ctx.window = ctx;
for (const file of ['shake', 'text_ghosts', 'shoutbox']) {
    vm.runInContext(fs.readFileSync(root + '/themes/default/javascript_custom/' + file + '.js','utf8'), ctx);
}
const batch = (...ids) => ({childNodes: ids.map(id => ({nodeName:'div',getAttribute:()=>String(id),html:'msg'+id}))});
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
shake.childNodes[0].html = '((SHAKE))';
reduced = false;
tick(13); respond(shake);
equal(effects, 3);
equal(second.cursor, 12);
equal(displayed.length, 8);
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
equal(displayed.slice(8), ['msg1']);
tick(12);
const firstReply = requests.at(-1);
tick(13);
equal(requests.at(-1).url.includes('room_id=13&message_id=12&'), true);
respond(batch(13));
ctx.call_ajax_method(firstReply.callback,{},batch(8));
equal(displayed.slice(9), ['msg13','msg8']);
equal([room.cursor,second.cursor,empty.cursor], [8,13,1]);
equal([...timers.values()].filter(t=>t.ms===10000).length,3);
const tpl = fs.readFileSync(root + '/themes/default/templates_custom/BLOCK_SIDE_SHOUTBOX.tpl','utf8');
equal(tpl.includes('window.top'),false);
equal(tpl.includes('id="shoutbox_message"'),false);
equal(tpl.includes('sb_chat_check({LAST_MESSAGE_ID%},-1,sb_room_id)'),true);
console.log('SHOUTR_NODE_SUMMARY ' + JSON.stringify({node: process.version, assertions, scripts: 4, failures: [],
    known_iframe_counter_bug_reproduced: false, limits: 'Synthetic DOM, timers and AJAX only. Browser and CMS integration pending.'}));
