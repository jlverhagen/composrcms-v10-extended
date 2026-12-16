// Run from the Core checkout with node docs/extended/probes/shoutr-client.cjs
const fs = require('node:fs'), vm = require('node:vm'), assert = require('node:assert/strict');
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
    vm.runInContext(fs.readFileSync('themes/default/javascript_custom/' + file + '.js','utf8'), ctx);
}
const batch = (...ids) => ({childNodes: ids.map(id => ({nodeName:'div',getAttribute:()=>String(id),html:'msg'+id}))});
ctx.sb_last_message_id = 1;
ctx.sb_handle_signals(batch(2,3,4));
assert.equal(ctx.sb_last_message_id, 4);
assert.deepEqual(displayed, ['msg2','msg3','msg4']);
assert.equal(reloads, 1);
Object.defineProperty(ctx.parent, 'document', {get() { throw Error('unexpected parent access'); }});
ctx.sb_chat_check_response(null, batch(7,5,6,6,4,'8x'));
assert.deepEqual(displayed.slice(3), ['msg5','msg6','msg7']);
assert.equal(reloads, 2);
ctx.sb_chat_check_response(null, null);
const polls = [...timers.values()].filter(t => t.ms === 10000);
assert.equal(polls.length, 1);
polls[0].fn();
assert.equal(requests, 1);
ctx.sb_last_message_id = -1;
ctx.sb_handle_signals(batch(10,9));
assert.equal(ctx.sb_last_message_id, 10);
assert.equal(displayed.length, 6);
body.removeChild(children[0]);
for (const t of timers.values()) if (t.ms < 10000) t.fn();
assert.equal(children.length, 0);
ctx.do_shake();
ctx.do_shake();
assert.equal(effects, 1);
animation.oncancel();
ctx.do_shake();
assert.equal(effects, 2);
animation.onfinish();
reduced = true;
ctx.do_shake();
assert.equal(effects, 2);
timers.clear();
ctx.show_ghost('still');
assert.deepEqual([...timers.values()].map(t=>t.ms),[0,3600]);
ctx.location.href = 'about:blank?posted';
ctx.sb_handle_signals(batch(11));
assert.equal(reloads, 2);
console.log('Shoutr client checks passed');
