'use strict';
// Actual bundled scripts in a VM with inert DOM/timer/AJAX services, no browser or network.
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const root = process.argv[2];
let assertions = 0;
function ck(value, message) { assertions++; assert.ok(value, message); }
let timers = [], cleared = [], ajax = [], shakes = [], ghosts = [], frames = [];
const children = [];
const divs = [{style: {position: 'static'}}, {style: {position: 'absolute'}}];
const body = {style: {overflow: 'auto'}, appendChild(n) { children.push(n); }, removeChild(n) { children.splice(children.indexOf(n), 1); }};
const ctx = {
  console: {log() {}},
  document: {body, createElement() { return {style: {}, html: ''}; }, getElementsByTagName(name) { assert.equal(name, 'div'); return divs; }},
  parent: {document: {getElementsByTagName() { return frames; }}, frames: {}},
  location: {href: 'https://fixture.invalid/frame'},
  setTimeout(fn, ms) { timers.push({fn, ms}); return timers.length; },
  clearTimeout(id) { cleared.push(id); },
  keep_stub() { return '&fixture=1'; },
  do_ajax_request(url, fn) { ajax.push({url, fn}); },
  get_inner_html(n) { return n.html; },
  set_inner_html(n, html) { n.html = html; },
  abstract_get_computed_style(n, prop) { return n.style[prop] || ''; },
  set_opacity(n, opacity) { n.opacity = opacity; },
  get_window_width() { return 1000; }, get_window_height() { return 800; },
  get_window_scroll_x() { return 10; }, get_window_scroll_y() { return 20; },
  find_width() { return 100; }, find_height() { return 40; }
};
ctx.window = ctx;
vm.createContext(ctx);
for (const name of ['shake', 'text_ghosts', 'shoutbox']) {
  vm.runInContext(fs.readFileSync(`${root}/themes/default/javascript_custom/${name}.js`, 'utf8'), ctx, {filename: name + '.js', timeout: 1000});
  ck(typeof ctx[{shake: 'do_shake', text_ghosts: 'show_ghost', shoutbox: 'sb_chat_check'}[name]] === 'function', 'script declarations');
}
const originalShake = ctx.do_shake, originalGhost = ctx.show_ghost;
ctx.do_shake = () => shakes.push(true);
ctx.show_ghost = html => ghosts.push(html);
function message(id, html, name = 'div') { return {nodeName: name, html, getAttribute(n) { return n === 'id' ? id : null; }}; }
ctx.sb_room_id = 12;
ctx.sb_chat_check(null, -1);
ck(ajax.length === 1 && ajax[0].url.includes('room_id=12&message_id=-1&event_id=-1') && ajax[0].url.endsWith('&fixture=1'), 'captured poll URL');
ck(ajax[0].fn === ctx.sb_chat_check_response, 'poll callback');
ctx.sb_last_message_id = -1;
ctx.sb_handle_signals({childNodes: [message('5', 'bootstrap')]});
ck(ctx.sb_last_message_id === 5 && ghosts.length === 0 && shakes.length === 0, 'bootstrap suppresses history effects');
ctx.sb_handle_signals({childNodes: [message('5', 'duplicate'), message('6', 'new benign message')]});
ck(ctx.sb_last_message_id === 6 && ghosts.length === 1 && ghosts[0] === 'new benign message', 'new/duplicate signals');
ctx.sb_handle_signals({childNodes: [message('7', '((SHAKE))')]});
ck(ctx.sb_last_message_id === 7 && shakes.length === 1, 'shake signal captured');
ctx.sb_handle_signals({childNodes: [message('99', 'not a div', 'span')]});
ck(ctx.sb_last_message_id === 7, 'non-message nodes ignored');
ctx.sb_chat_check_response(null, null);
ck(timers.length === 0, 'null response returns without scheduling');
ctx.sb_cc_timer = 91;
ctx.sb_chat_check_response(null, {childNodes: []});
ck(cleared[0] === 91 && timers.length === 1 && timers[0].ms === 10000 && typeof timers[0].fn === 'string', 'timer replacement captured; string callback not executed');
// Reproduce existing var-i iframe interference, recorded in #204, not accepted as correct.
frames = [{src: 'different', contentWindow: {}}, {src: 'different2', contentWindow: {}}];
ctx.sb_last_message_id = 0;
ctx.sb_handle_signals({childNodes: [message('1', 'first'), message('2', 'second'), message('3', 'third')]});
ck(ctx.sb_last_message_id === 1, 'known nested-counter defect reproduced in synthetic frame inventory');
frames = [];
ctx.do_shake = originalShake;
timers = [];
ctx.do_shake();
ck(timers.length === 20 && body.style.overflow === 'hidden' && divs[0].style.position === 'relative', 'shake scheduling/state');
ck(typeof divs[0].vector_speed === 'number' && typeof divs[1].vector_speed === 'undefined', 'only static divs selected');
timers[5].fn();
ck(divs[0].style.left.endsWith('px') && divs[0].style.top.endsWith('px'), 'shake callback coordinates');
timers[19].fn();
ck(body.style.overflow === 'auto' && divs[0].style.position === 'static' && divs[1].style.position === 'absolute', 'current cleanup contract');
ctx.show_ghost = originalGhost;
timers = [];
ctx.show_ghost('benign fixture text');
ck(children.length === 1 && children[0].html === 'benign fixture text' && timers.length === 37, 'ghost DOM/timer capture');
ck(children[0].className === 'ghost' && children[0].style.position === 'absolute', 'ghost class and position');
timers[18].fn();
ck(children[0].style.fontSize === '1.9em' && children[0].style.left === '460px' && children[0].style.top === '380px', 'ghost callback geometry');
ck(children[0].opacity < 1 && children[0].opacity > 0, 'ghost opacity');
timers[36].fn();
ck(children.length === 0, 'ghost cleanup capture');
console.log('SHOUTR_NODE_SUMMARY ' + JSON.stringify({node: process.version, assertions, scripts: 3, failures: [], known_iframe_counter_bug_reproduced: true, limits: 'Actual unmodified bundled scripts with synthetic DOM/timer/AJAX/parent services only; no real browser/Tempcode/HTTP/animation/layout/accessibility/privacy/security acceptance. Existing iframe counter defect and string timer callback preserved; #204.'}));
