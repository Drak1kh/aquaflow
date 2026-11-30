<div x-data="documentPreview(@js(__('Document preview')))" x-on:click.document="open($event)">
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
