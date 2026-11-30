export default function documentPreview(defaultTitle) {
    return {
        url: null,
        originalUrl: null,
        downloadUrl: null,
        title: defaultTitle,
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
            this.title = link.dataset.documentTitle || defaultTitle;
            this.kind = attachment ? link.dataset.documentType : 'document';
            this.loading = true;
            const preview = new URL(original);
            preview.searchParams.set('preview', '1');
            this.timer = setTimeout(() => this.failedLoad({ revision }), 20000);
            this.$flux.modal('document-preview').show();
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
    };
}
