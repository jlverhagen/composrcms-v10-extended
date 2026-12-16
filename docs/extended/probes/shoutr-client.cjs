// Run from the Core checkout with node docs/extended/probes/shoutr-client.cjs
const fs = require('node:fs'), vm = require('node:vm'), assert = require('node:assert/strict');
const root = process.argv[2] || require('node:path').resolve(__dirname, '../../..');
let assertions = 0;
function equal(actual, expected) { assertions++; assert.deepEqual(actual, expected); }
const timers = new Map(), displayed = [], children = [];
let serial = 0, reloads = 0, requests = 0, reduced = false, animation, effects = 0;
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
    keep_stub: () => '', do_ajax_request() { requests++; },
    get_inner_html: node => node.html, set_inner_html(node, html) { displayed.push(html); },
    set_opacity() {}, get_window_width: () => 640, get_window_height: () => 480,
    find_width: () => 50, find_height: () => 30, get_window_scroll_x: () => 0, get_window_scroll_y: () => 0
});
ctx.window = ctx;
for (const file of ['shake', 'text_ghosts', 'shoutbox']) {
    vm.runInContext(fs.readFileSync(root + '/themes/default/javascript_custom/' + file + '.js','utf8'), ctx);
}
const batch = (...ids) => ({childNodes: ids.map(id => ({nodeName:'div',getAttribute:()=>String(id),html:'msg'+id}))});
ctx.sb_last_message_id = 1;
ctx.sb_handle_signals(batch(2,3,4));
equal(ctx.sb_last_message_id, 4);
equal(displayed, ['msg2','msg3','msg4']);
equal(reloads, 1);
Object.defineProperty(ctx.parent, 'document', {get() { throw Error('unexpected parent access'); }});
ctx.sb_chat_check_response(null, batch(7,5,6,6,4,'8x'));
equal(displayed.slice(3), ['msg5','msg6','msg7']);
equal(reloads, 2);
ctx.sb_chat_check_response(null, null);
const polls = [...timers.values()].filter(t => t.ms === 10000);
equal(polls.length, 1);
polls[0].fn();
equal(requests, 1);
ctx.sb_last_message_id = -1;
ctx.sb_handle_signals(batch(10,9));
equal(ctx.sb_last_message_id, 10);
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
timers.clear();
ctx.show_ghost('still');
equal([...timers.values()].map(t=>t.ms),[0,3600]);
ctx.location.href = 'about:blank?posted';
ctx.sb_handle_signals(batch(11));
equal(reloads, 2);
const shake = batch(12);
shake.childNodes[0].html = '((SHAKE))';
reduced = false;
ctx.sb_handle_signals(shake);
equal(effects, 3);
equal(ctx.sb_last_message_id, 12);
equal(displayed.length, 8);
equal(children[0].className, 'ghost');
equal(children[0].style.position, 'absolute');
// A successful empty initial poll must finish backlog suppression.
// A failed poll must leave it intact so that old messages are never animated.
ctx.sb_last_message_id = -1;
ctx.sb_chat_check_response(null, null);
equal(ctx.sb_last_message_id, -1);
ctx.sb_chat_check_response(null, batch());
equal(ctx.sb_last_message_id, 0);
ctx.sb_chat_check_response(null, batch(1));
ctx.sb_chat_check_response(null, batch(1));
equal(ctx.sb_last_message_id, 1);
equal(displayed.slice(8), ['msg1']);
console.log('SHOUTR_NODE_SUMMARY ' + JSON.stringify({node: process.version, assertions, scripts: 3, failures: [],
    known_iframe_counter_bug_reproduced: false, limits: 'Synthetic DOM, timers and AJAX only. Browser and CMS integration pending.'}));
