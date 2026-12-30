const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const partial = fs.readFileSync(path.join(__dirname, '../../resources/views/shared/public-fonts.blade.php'), 'utf8');
const script = partial.match(/<script[^>]*>([\s\S]*?)<\/script>/)?.[1];
assert.ok(script, 'The shared connection preference script must be present');

function run(connection) {
    const addedClasses = [];
    const links = [];
    const document = {
        currentScript: { dataset: { fontUrl: 'https://example.test/fonts.css' } },
        documentElement: { classList: { add: (name) => addedClasses.push(name) } },
        createElement: (tag) => ({ tag }),
        head: { appendChild: (link) => links.push(link) },
    };
    vm.runInNewContext(script, { navigator: { connection }, document });
    return { addedClasses, links };
}

test('slow or data-saver connections retain lighter image preferences', () => {
    for (const connection of [{ downlink: 0.8 }, { saveData: true }, { effectiveType: '2g' }]) {
        const result = run(connection);
        assert.deepEqual(result.addedClasses, ['data-saver']);
        assert.equal(result.links.length, 0);
    }
});

test('normal connections retain the default image preferences', () => {
    const result = run({ downlink: 5, effectiveType: '4g' });
    assert.deepEqual(result.addedClasses, []);
    assert.equal(result.links.length, 0);
});

test('brand fonts load directly on every connection and without JavaScript', () => {
    const withoutScripts = partial.replace(/<script[^>]*>[\s\S]*?<\/script>/g, '');
    assert.match(withoutScripts, /<link\s+rel="preload"[^>]+plus-jakarta-sans-latin\.woff2[^>]+as="font"[^>]+crossorigin="anonymous"/);
    assert.match(withoutScripts, /<link\s+rel="stylesheet"[^>]+jci-fonts\.css/);
    assert.doesNotMatch(withoutScripts, /media="print"|<noscript>/);
    assert.doesNotMatch(script, /createElement|fontUrl|\.media\s*=/);
});
