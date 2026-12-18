// Run with Node from any directory. No network or Google credentials required.
'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const read = name => fs.readFileSync(path.join(__dirname, '../../../themes/default/templates_custom', name + '.tpl'), 'utf8');
const side = read('BLOCK_SIDE_GOOGLE_SEARCH');
const main = read('BLOCK_MAIN_GOOGLE_SEARCH_RESULTS');

assert.equal((side.match(/<script\b/g) || []).length, 1);
assert.match(side, /<script async="async" src="https:\/\/cse\.google\.com\/cse\.js\?cx=\{ID_URL\*\}"><\/script>/);
assert.doesNotMatch(side + main, /google\.load|jsapi|gsc-search-box|innerHTML|INSERT_SPAMMER_BLACKHOLE/);
for (const template of [side, main]) assert.match(template, /data-queryParameterName="q"/);

const script = new vm.Script(main.match(/<script>([\s\S]*?)<\/script>/)[1]);
const cases = [
    ['', false], ['?page=-google-search', false], ['?q=', false], ['?q=+%20', false],
    ['?q=0', true], ['?q=caf%C3%A9', true], ['?page=other&q=a%26b', true], ['?search=old', false],
];
for (const [search, expected] of cases) {
    const notice = {hidden: true};
    const document = {getElementById(id) {
        assert.equal(id, 'no_search_entered');
        return notice;
    }};
    script.runInNewContext({URLSearchParams, window: {location: {search}}, document});
    assert.equal(notice.hidden, expected, search);
}
script.runInNewContext({document: {getElementById: () => null}});
console.log('PASS: single loader, eight URL states, missing notice');
