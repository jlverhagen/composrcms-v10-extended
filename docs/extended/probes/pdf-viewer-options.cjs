// Bounded actual bundled module/method tests with harmless glyph commands only.
const fs = require('fs');
const vm = require('vm');
const assert = require('assert');
const path = require('path');
const root = process.argv[2];
const baseline = process.argv.includes('--baseline');
const viewer = fs.readFileSync(path.join(root, 'data_custom/pdf_viewer/web/viewer.js'), 'utf8');
const library = fs.readFileSync(path.join(root, 'data_custom/pdf_viewer/build/pdf.js'), 'utf8');
let checks = 0;
function ck(value, message) { checks++; assert.ok(value, message); }
const begin = viewer.indexOf('/* 6 */');
const end = viewer.indexOf('/* 7 */', begin);
ck(begin > 0 && end > begin, 'actual options module boundaries');
const wrapper = viewer.slice(begin, end);
const body = wrapper.slice(wrapper.indexOf('{') + 1, wrapper.lastIndexOf('/***/ })'));
const exportsFixture = {};
const pdfServices = { LinkTarget: { NONE: 0 }, apiCompatibilityParams: {} };
vm.runInNewContext(body, {
  exports: exportsFixture,
  __webpack_require__: id => { if (id === 7) return pdfServices; if (id === 8) return {viewerCompatibilityParams: {}}; throw Error('unexpected module ' + id); }
});
const {AppOptions, OptionKind} = exportsFixture;
ck(AppOptions.get('isEvalSupported') === baseline, 'viewer eval default');
ck(AppOptions.getAll(OptionKind.API).isEvalSupported === baseline, 'option reaches API option map');
ck(!Object.prototype.hasOwnProperty.call(AppOptions.getAll(OptionKind.PREFERENCE), 'isEvalSupported'), 'not a persisted preference');
AppOptions.set('defaultZoomValue', '90');
ck(AppOptions.get('defaultZoomValue') === '90' && AppOptions.get('isEvalSupported') === baseline, 'unrelated setting preserves eval option');
AppOptions.remove('defaultZoomValue');
ck(viewer.includes('apiParameters = _app_options.AppOptions.getAll(_app_options.OptionKind.API);'), 'viewer reads API map (static)');
ck(viewer.includes('loadingTask = (0, _pdfjsLib.getDocument)(parameters);'), 'viewer document call (static)');
if (baseline) { console.log(JSON.stringify({checks, baseline_eval_enabled: true})); process.exit(0); }
// Execute the actual bundled glyph method in isolation. No PDF parsing or DOM.
const start = library.indexOf('value: function getPathGenerator(');
const finish = library.indexOf('\n    }\n  }]);', start);
ck(start > 0 && finish > start, 'actual glyph method boundaries');
const method = library.slice(start + 'value: '.length, finish + '\n    }'.length);
let compileAttempts = 0;
const glyph = vm.runInNewContext('(' + method + ')', {
  Function: function () { compileAttempts++; throw Error('unexpected dynamic compilation'); },
  IsEvalSupportedCached: {value: true},
  _util: {UNSUPPORTED_FEATURES: {font: 'font'}, warn: () => {}}
});
for (const size of [1, 12, 24]) {
  const state = {compiledGlyphs: {}, loadedName: 'fixture', isEvalSupported: AppOptions.get('isEvalSupported'), ignoreErrors: false};
  const commands = [{cmd: 'moveTo', args: [1, 2]}, {cmd: 'scale', args: [1, -1]}];
  const objects = {get: key => { ck(key === 'fixture_path_A', 'glyph lookup'); return commands; }};
  const draw = glyph.call(state, objects, 'A');
  const calls = [];
  draw({moveTo: (...args) => calls.push(['moveTo', ...args]), scale: (...args) => calls.push(['scale', ...args])}, size);
  ck(JSON.stringify(calls) === JSON.stringify([['moveTo', 1, 2], ['scale', size, -size]]), 'non-eval drawing');
  ck(glyph.call(state, objects, 'A') === draw, 'compiled function cached');
}
ck(compileAttempts === 0, 'no dynamic compilation in false-option glyph path');
console.log(JSON.stringify({checks, baseline_eval_enabled: false, dynamic_compile_attempts: compileAttempts, limits: 'Actual extracted bundled AppOptions module and glyph method with explicit module/canvas/cache adapters; benign commands only. Static viewer call-shape checks. No complete browser, worker, PDF parser/render, malicious-document or security acceptance. Bundled library API remains unchanged; deliberate custom JavaScript can override viewer settings.'}));
