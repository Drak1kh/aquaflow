<?php

use Symfony\Component\Process\Process;
use Tests\TestCase;

pest()->extend(TestCase::class);

test('document preview provides accessible original download print and close actions', function () {
    $view = (string) $this->blade('<x-document-preview />');
    expect($view)->toContain('aria-label="Print document"')->toContain('aria-label="Save as PDF"')
        ->toContain('aria-label="Open original document"')->toContain('aria-label="Download attachment"')
        ->toContain('aria-label="Close document preview"')->toContain('data-document-preview-toolbar');
    $document = new DOMDocument;
    @$document->loadHTML($view);
    $elements = new DOMXPath($document);
    expect($elements->query('//a[@aria-label="Open original document"]')->length)->toBe(1);
    expect($elements->query('//a[@aria-label="Download attachment"]')->length)->toBe(1);
});

test('document preview handles content modes errors ordinary links and stale events', function () {
    $view = $this->blade('<x-document-preview />');
    $document = new DOMDocument;
    @$document->loadHTML((string) $view);
    $state = (new DOMXPath($document))->query('//div[@x-data]')->item(0)->getAttribute('x-data');
    $script = <<<'JS'
        import assert from 'node:assert/strict';
        import vm from 'node:vm';
        import fs from 'node:fs';
        import { pathToFileURL } from 'node:url';
        const { default: documentPreview } = await import(pathToFileURL(process.argv[1]).href);
        const opened = [];
        const activeTimers = new Set();
        const nativeSetTimeout = globalThis.setTimeout, nativeClearTimeout = globalThis.clearTimeout;
        let printed = 0, response = { ok: true, headers: { get: () => 'application/pdf' } };
        Object.assign(globalThis, {
            setTimeout: (...args) => { const timer = nativeSetTimeout(...args); activeTimers.add(timer); return timer; },
            clearTimeout: timer => { nativeClearTimeout(timer); activeTimers.delete(timer); },
            fetch: async () => response,
            window: { location: { href: 'http://localhost/provider/billing', origin: 'http://localhost' } },
        });
        const state = vm.runInNewContext(fs.readFileSync(0, 'utf8'), { documentPreview });
        state.$flux = { modal: name => ({ show() { opened.push(name); } }) };
        const event = (kind = '', type = '', options = {}) => ({
            target: { closest: () => ({ href: 'http://localhost/documents/1?existing=yes', dataset: { documentPreview: kind, documentType: type } }) },
            button: 0, defaultPrevented: false, prevented: false,
            preventDefault() { this.prevented = true; }, ...options,
        });
        const frame = (valid = true) => ({
            contentDocument: { title: 'Water bill B-001', contentType: 'text/html', querySelector: selector => valid && selector === '[data-print-document]' ? {} : null },
            contentWindow: { focus() {}, print() { printed++; } },
        });
        (async () => {
            assert.equal(state.title, 'Document preview');
            const another = documentPreview('Translated preview');
            assert.equal(another.title, 'Translated preview');
            for (const e of [event('', '', { ctrlKey: true }), event('', '', { metaKey: true }), event('', '', { button: 1 }), event('', '', { defaultPrevented: true }), event('attachment', 'unknown'), event('', '', { target: { closest: () => ({ href: 'https://example.com/proof', dataset: {} }) } })]) {
                await state.open(e); assert.equal(e.prevented, false);
            }
            const first = event();
            await state.open(first);
            assert.equal(first.prevented, true); assert.equal(state.loading, true);
            assert.equal(state.title, 'Document preview'); assert.deepEqual(opened, ['document-preview']);
            assert.equal(another.url, null); assert.equal(another.revision, 0); assert.equal(another.loading, false);
            assert.equal(state.url, 'http://localhost/documents/1?existing=yes&preview=1');
            assert.equal(state.originalUrl, 'http://localhost/documents/1?existing=yes');
            const documentSource = { revision: state.revision, url: state.url };
            state.loaded(frame(), documentSource);
            assert.equal(state.ready, true); assert.equal(state.title, 'Water bill B-001');
            state.$refs = { documentFrame: frame() }; state.print(); assert.equal(printed, 1);
            state.reset(); state.loaded(frame(), documentSource);
            assert.equal(state.url, null); assert.equal(state.ready, false);
            await state.open(event());
            state.loaded(frame(false), { revision: state.revision, url: state.url });
            assert.equal(state.ready, false); assert.equal(state.loading, false); assert.equal(state.failed, true);
            await state.open(event('attachment', 'pdf'));
            assert.equal(state.kind, 'pdf'); assert.equal(state.downloadUrl, 'http://localhost/documents/1?existing=yes&download=1');
            const pdfSource = { revision: state.revision, url: state.url };
            state.loaded(frame(false), pdfSource);
            assert.equal(state.ready, false); assert.equal(state.failed, true);
            await state.open(event('attachment', 'pdf'));
            state.loaded({ get contentDocument() { throw Error('Native PDF viewer'); } }, { revision: state.revision, url: state.url });
            assert.equal(state.ready, true); state.print(); assert.equal(printed, 1);
            response = { ok: true, headers: { get: () => 'image/png' } };
            await state.open(event('attachment', 'pdf'));
            assert.equal(state.kind, 'image');
            state.loaded({ naturalWidth: 320 }, { revision: state.revision, url: state.url });
            assert.equal(state.ready, true);
            const oldSource = { revision: state.revision, url: state.url };
            await state.open(event('attachment', 'image'));
            state.failedLoad(oldSource); assert.equal(state.failed, false); assert.equal(state.loading, true);
            state.failedLoad({ revision: state.revision, url: state.url }); assert.equal(state.failed, true);
            response = { ok: false, headers: { get: () => 'text/html' } };
            await state.open(event('attachment', 'image')); assert.equal(state.failed, true); assert.equal(state.url, null);
            response = { ok: true, headers: { get: () => 'image/svg+xml' } };
            await state.open(event('attachment', 'image')); assert.equal(state.failed, true); assert.equal(state.url, null);
            let finish;
            response = new Promise(resolve => { finish = resolve; });
            const pending = state.open(event('attachment', 'pdf'));
            state.reset(); finish({ ok: true, headers: { get: () => 'application/pdf' } }); await pending;
            assert.equal(state.url, null); assert.equal(state.ready, false); assert.equal(state.loading, false);
            response = new Promise(resolve => { finish = resolve; });
            const navigationPending = state.open(event('attachment', 'pdf'));
            const signal = state.controller.signal;
            assert.equal(activeTimers.size, 1);
            state.destroy();
            assert.equal(signal.aborted, true); assert.equal(activeTimers.size, 0);
            finish({ ok: true, headers: { get: () => 'application/pdf' } }); await navigationPending;
            assert.equal(state.url, null); assert.equal(state.ready, false); assert.equal(state.loading, false);
            console.log('Viewer interaction checks passed');
        })().catch(error => { state.reset(); console.error(error); process.exitCode = 1; });
        JS;
    $process = new Process(['node', '--input-type=module', '-e', $script, base_path('resources/js/document-preview.js')]);
    $process->setInput($state);
    $process->mustRun();
    expect(trim($process->getOutput()))->toBe('Viewer interaction checks passed');
});
