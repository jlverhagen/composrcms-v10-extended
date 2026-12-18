// Standalone event tests for the exact inline client. No browser or network.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const php = fs.readFileSync(path.join(__dirname, '../../../sources_custom/miniblocks/show_group_avatars.php'), 'utf8');
const script = php.match(/<script>([\s\S]+?)<\/script>/)[1];
let now = 1000, touchMode = false;
const timers = new Set(), calls = [], displayed = [];
const links = [41, 42].map(id => Object.assign(new EventTarget(), {id, connected:true, getAttribute: () => String(id)}));
const document = Object.assign(new EventTarget(), {
    body: {classList: {contains: c => c === 'touch_enabled' && touchMode}},
    currentScript: {previousElementSibling: {querySelectorAll: () => links}},
    documentElement: {contains: link => link.connected}
});
const client = {
    document, Date: {now: () => now}, do_ajax_request() {},
    setTimeout(fn, delay) {assert.equal(delay, 180); timers.add(fn); return fn;},
    clearTimeout(fn) {timers.delete(fn);},
    load_snippet(name, post, done) {calls.push({name, done});},
    activate_tooltip(link, event, result) {displayed.push([link.id, result]);},
    deactivate_tooltip() {}
};
client.window = client;
vm.runInNewContext(script, client);
function fire(index, type) {
    assert.equal(links[index].dispatchEvent(new Event(type, {cancelable:true})), true);
}
function tick() {for (const fn of timers) {timers.delete(fn); fn();}}
function reply(i, text) {calls[i].done({status:200, responseText:text});}
fire(0, 'touchstart'); fire(0, 'mouseenter'); fire(0, 'focus'); fire(0, 'click'); tick();
assert.equal(calls.length, 0);
now += 801;
touchMode = true;
fire(1, 'mouseenter'); tick();
assert.equal(calls.length, 0);
touchMode = false;
fire(0, 'focus'); fire(0, 'blur'); tick();
assert.equal(calls.length, 0);
fire(0, 'focus'); tick();
fire(1, 'mouseenter'); tick();
assert.equal(calls[1].name,'member_tooltip&member_id=42');
reply(1,'second'); reply(0,'late');
fire(0, 'mouseenter'); tick();
document.dispatchEvent(Object.assign(new Event('keydown'),{key:'Escape'}));
reply(2,'escaped');
fire(1, 'focus'); tick();
links[1].connected = false;
reply(3,'removed');
fire(0, 'focus'); tick();
fire(0, 'touchstart'); reply(4,'tapped');
assert.deepEqual(displayed, [[42,'second']]);
console.log('PASS touch, focus, superseded and detached cards');
