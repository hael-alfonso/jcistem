const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '../../public/assets/js/admin.js'), 'utf8');

function renderWithFontLoader(load) {
    const charts = [];
    class Chart {
        static defaults = { font: {}, plugins: { legend: { labels: {} } } };
        constructor(context, options) { charts.push(options); }
    }
    const canvas = { dataset: { chart: 'bar', payload: '{"labels":["JCI Carmona"],"values":[1]}' }, getContext: () => ({}) };
    const document = {
        fonts: { load },
        querySelectorAll: (selector) => selector === 'canvas[data-chart]' ? [canvas] : [],
        getElementById: () => null,
        addEventListener: () => {},
    };
    vm.runInNewContext(source, { Chart, window: { Chart }, document });
    return charts;
}

test('canvas charts wait for both regular and bold brand fonts without blocking controls', async () => {
    const pending = [];
    const charts = renderWithFontLoader((font) => new Promise((resolve) => pending.push({ font, resolve })));
    assert.deepEqual(pending.map((p) => p.font), ['400 11px "Plus Jakarta Sans"', '700 11px "Plus Jakarta Sans"']);
    assert.equal(charts.length, 0);
    pending[0].resolve([]);
    await new Promise(setImmediate);
    assert.equal(charts.length, 0);
    pending[1].resolve([]);
    await new Promise(setImmediate);
    assert.equal(charts.length, 1);
});

test('charts still render if a font download fails', async () => {
    const charts = renderWithFontLoader(() => Promise.reject(new Error('Network unavailable')));
    await new Promise(setImmediate);
    assert.equal(charts.length, 1);
});
