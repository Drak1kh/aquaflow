<div x-data="{
    url: null,
    originalUrl: null,
    downloadUrl: null,
    title: @js(__('Document preview')),
    kind: 'document',
    loading: false,
    ready: false,
    failed: false,
    revision: 0,
    controller: null,
    timer: null,
    frame: null,
    get sources() { return this.url ? [{ url: this.url, kind: this.kind, revision: this.revision }] : []; },
    async open(event) {
        const link = event.target.closest('a[data-document-preview]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const attachment = link.dataset.documentPreview === 'attachment';
        if (attachment && !['image', 'pdf'].includes(link.dataset.documentType)) return;
        const original = new URL(link.href, window.location.href);
        if (original.origin !== window.location.origin) return;
        event.preventDefault();
        this.reset();
        const revision = this.revision;
        original.searchParams.delete('preview');
        original.searchParams.delete('download');
        this.originalUrl = original.href;
        const download = new URL(original);
        if (attachment) download.searchParams.set('download', '1');
        this.downloadUrl = download.href;
        this.title = link.dataset.documentTitle || @js(__('Document preview'));
        this.kind = attachment ? link.dataset.documentType : 'document';
        this.loading = true;
        const preview = new URL(original);
        preview.searchParams.set('preview', '1');
        this.timer = setTimeout(() => this.failedLoad({ revision }), 20000);
        $flux.modal('document-preview').show();
        if (attachment) {
            this.controller = new AbortController();
            try {
                const response = await fetch(preview.href, { method: 'HEAD', credentials: 'same-origin', cache: 'no-store', signal: this.controller.signal });
                if (revision !== this.revision || this.failed) return;
                const mime = response.headers.get('Content-Type')?.split(';')[0].trim();
                if (!response.ok || !['application/pdf', 'image/jpeg', 'image/png'].includes(mime)) throw new Error('Unavailable attachment');
                this.kind = mime === 'application/pdf' ? 'pdf' : 'image';
            } catch {
                this.failedLoad({ revision });
                return;
            }
        }
        if (revision === this.revision) this.url = preview.href;
    },
    loaded(element, source) {
        if (!this.url || source.revision !== this.revision || source.url !== this.url || this.failed) return;
        let valid = false;
        if (this.kind === 'image') valid = element.naturalWidth > 0;
        else {
            try {
                const document = element.contentDocument;
                valid = this.kind === 'document'
                    ? Boolean(document?.querySelector('[data-print-document]'))
                    : !document || document.contentType === 'application/pdf' || Boolean(document.querySelector('embed[type=\'application/pdf\'], object[type=\'application/pdf\']'));
                if (valid && this.kind === 'document') this.title = document.title;
            } catch { valid = this.kind === 'pdf'; }
        }
        if (!valid) { this.failedLoad(source); return; }
        clearTimeout(this.timer);
        this.loading = false;
        this.ready = true;
        this.frame = this.kind === 'document' ? element : null;
    },
    failedLoad(source) {
        if (source.revision !== this.revision) return;
        clearTimeout(this.timer);
        this.controller?.abort();
        this.loading = false;
        this.ready = false;
        this.failed = true;
        this.frame = null;
    },
    print() {
        if (!this.ready || this.kind !== 'document' || !this.frame) return;
        this.frame.contentWindow.focus();
        this.frame.contentWindow.print();
    },
    destroy() { this.reset(); },
    reset() {
        this.revision++;
        clearTimeout(this.timer);
        this.controller?.abort();
        this.controller = null;
        this.timer = null;
        this.url = null;
        this.originalUrl = null;
        this.downloadUrl = null;
        this.loading = false;
        this.ready = false;
        this.failed = false;
        this.kind = 'document';
        this.frame = null;
    },
}" x-on:click.document="open($event)">
    <flux:modal name="document-preview" variant="bare" :closable="false" class="document-preview-modal flex h-[90dvh] w-[calc(100vw-2rem)] min-w-0 max-w-6xl flex-col overflow-hidden rounded-xl bg-white p-0 shadow-lg dark:bg-zinc-900" x-on:close="reset()">
        <header data-document-preview-toolbar class="flex shrink-0 items-center justify-between gap-2 border-b border-zinc-200 bg-white px-3 py-2 text-zinc-900 md:gap-3 md:px-5 md:py-4 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
            <h2 class="min-w-0 flex-1 truncate text-base font-semibold md:text-lg" x-text="title" x-bind:title="title">{{ __('Document preview') }}</h2>
            <div class="flex shrink-0 items-center gap-2">
                <flux:button as="a" x-bind:href="originalUrl || '#'" target="_blank" rel="noopener" class="size-11" icon="arrow-top-right-on-square" :aria-label="__('Open original document')" />
                <flux:button as="a" x-cloak x-show="kind !== 'document'" x-bind:href="downloadUrl || '#'" class="size-11" icon="arrow-down-tray" :aria-label="__('Download attachment')" />
                <flux:button x-show="kind === 'document'" class="size-11" icon="printer" x-on:click="print()" x-bind:disabled="!ready" :aria-label="__('Print document')" />
                <flux:button x-show="kind === 'document'" class="size-11" icon="arrow-down-tray" x-on:click="print()" x-bind:disabled="!ready" :aria-label="__('Save as PDF')" />
                <flux:modal.close><flux:button class="size-11" icon="x-mark" :aria-label="__('Close document preview')" /></flux:modal.close>
            </div>
        </header>
        <p x-cloak x-show="kind === 'pdf'" class="shrink-0 border-b border-zinc-200 bg-white px-4 py-2 text-xs text-zinc-600 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300">{{ __('If the PDF does not display, use Open original or Download above.') }}</p>
        <div class="relative min-h-0 flex-1 overflow-hidden bg-zinc-100" x-bind:aria-busy="loading">
            <div x-show="loading" class="absolute inset-0 overflow-hidden p-4 md:p-6" role="status">
                <span class="sr-only">{{ __('Loading document…') }}</span>
                <x-page-skeleton variant="document" />
            </div>
            <div x-cloak x-show="failed" class="absolute inset-0 flex flex-col items-center justify-center gap-4 overflow-y-auto bg-white p-6 text-center text-zinc-700" role="alert">
                <p>{{ __('This document could not be loaded. Open the original or download the attachment to try again.') }}</p>
                <a x-bind:href="originalUrl" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center rounded-sm font-medium text-zinc-900 underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-4">{{ __('Open original') }}</a>
            </div>
            <template x-for="source in sources" x-bind:key="source.revision">
                <div x-show="!failed" class="h-full min-h-0" x-bind:class="source.kind === 'image' ? 'overflow-y-auto overscroll-contain p-3 md:p-6' : 'overflow-hidden'">
                    <template x-if="source.kind === 'image'">
                        <img x-bind:src="source.url" x-bind:alt="title" x-on:load="loaded($el, source)" x-on:error="failedLoad(source)" x-show="ready" class="mx-auto block h-auto max-w-full" />
                    </template>
                    <template x-if="source.kind !== 'image'">
                        <iframe x-bind:src="source.url" x-bind:title="title" x-on:load="loaded($el, source)" x-on:error="failedLoad(source)" x-show="ready" class="h-full w-full border-0 bg-white" title="{{ __('Document preview') }}"></iframe>
                    </template>
                </div>
            </template>
        </div>
    </flux:modal>
</div>
