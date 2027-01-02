<x-filament-panels::page>
    <style>[x-cloak] { display: none !important; }</style>
    <div
        x-data="{
            items: [],
            files: [],
            running: false,
            finished: false,
            notice: '',
            maxFiles: {{ $this->maxFiles() }},
            uploadUrl: @js($this->uploadUrl()),
            csrf: @js(csrf_token()),

            get total() { return this.items.length; },
            get doneCount() { return this.items.filter(i => i.status === 'done').length; },
            get failedCount() { return this.items.filter(i => i.status === 'failed').length; },
            get waitingCount() { return this.items.filter(i => i.status === 'waiting').length; },
            get processedCount() { return this.doneCount + this.failedCount; },
            get percent() { return this.total ? Math.round(this.processedCount / this.total * 100) : 0; },

            sizeText(bytes) {
                if (bytes < 1024) return bytes + ' B';
                if (bytes < 1024 * 1024) return Math.round(bytes / 1024) + ' KB';
                return (bytes / 1024 / 1024).toFixed(1) + ' MB';
            },

            addFiles(event) {
                const chosen = Array.from(event.target.files || []);
                this.notice = '';
                const room = this.maxFiles - this.items.length;
                if (room <= 0) {
                    this.notice = 'One batch can hold ' + this.maxFiles + ' files. Upload these first, then choose the next batch.';
                    event.target.value = '';
                    return;
                }
                if (chosen.length > room) {
                    this.notice = 'Only the first ' + room + ' file(s) were added — one batch can hold ' + this.maxFiles + ' files. Upload these, then choose the rest.';
                }
                chosen.slice(0, room).forEach(file => {
                    this.files.push(file);
                    this.items.push({
                        name: file.name,
                        code: file.name.replace(/\.[^.]*$/, ''),
                        size: file.size,
                        status: 'waiting',
                        percent: 0,
                        message: '',
                        url: null,
                    });
                });
                this.finished = false;
                event.target.value = '';
            },

            removeItem(index) {
                if (this.running || this.items[index].status !== 'waiting') return;
                this.items.splice(index, 1);
                this.files.splice(index, 1);
            },

            clearFinished() {
                if (this.running) return;
                const keep = this.items.map((item, index) => ({ item, file: this.files[index] }))
                    .filter(entry => entry.item.status === 'waiting');
                this.items = keep.map(entry => entry.item);
                this.files = keep.map(entry => entry.file);
                this.finished = false;
                this.notice = '';
            },

            retryFailed() {
                this.items.forEach(item => {
                    if (item.status === 'failed') { item.status = 'waiting'; item.percent = 0; item.message = ''; }
                });
                this.finished = false;
                this.start();
            },

            async start() {
                if (this.running || this.waitingCount === 0) return;
                this.running = true;
                this.finished = false;
                for (let index = 0; index < this.items.length; index++) {
                    if (this.items[index].status !== 'waiting') continue;
                    await this.uploadOne(index);
                }
                this.running = false;
                this.finished = true;
            },

            uploadOne(index) {
                return new Promise(resolve => {
                    const item = this.items[index];
                    item.status = 'uploading';
                    item.percent = 0;
                    item.message = '';

                    const form = new FormData();
                    form.append('file', this.files[index]);

                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', this.uploadUrl);
                    xhr.setRequestHeader('X-CSRF-TOKEN', this.csrf);
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.upload.addEventListener('progress', event => {
                        if (event.lengthComputable) {
                            item.percent = Math.round(event.loaded / event.total * 100);
                        }
                    });
                    xhr.addEventListener('load', () => {
                        let data = {};
                        try { data = JSON.parse(xhr.responseText || '{}'); } catch (e) {}
                        if (xhr.status >= 200 && xhr.status < 300 && data.status === 'created') {
                            item.status = 'done';
                            item.percent = 100;
                            item.code = data.code || item.code;
                            item.url = data.url || null;
                        } else {
                            item.status = 'failed';
                            item.message = data.message
                                || (data.errors && data.errors.file ? data.errors.file[0] : null)
                                || 'Upload failed. Please try this file again.';
                        }
                        resolve();
                    });
                    xhr.addEventListener('error', () => {
                        item.status = 'failed';
                        item.message = 'Network error while uploading. Please try this file again.';
                        resolve();
                    });
                    xhr.send(form);
                });
            },
        }"
        class="space-y-6"
    >
        <x-filament::section
            heading="Choose certificate files"
            description="Upload up to {{ $this->maxFiles() }} certificate JPEG or PDF files at once. Each file name is the certificate ID, exactly as given — files are never renamed and no code is generated. Successful files publish straight away. A duplicate ID or wrong file type fails on its own; the other files still upload."
        >
            <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">{{ $this->limitsText() }}</p>

            <div class="flex flex-wrap items-center gap-3">
                <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-primary-500">
                    <x-filament::icon icon="heroicon-o-arrow-up-tray" class="h-5 w-5" />
                    <span>Choose files</span>
                    <input type="file" multiple accept="image/*,.pdf,application/pdf" class="hidden" x-on:change="addFiles($event)" x-bind:disabled="running">
                </label>

                <button
                    type="button"
                    x-on:click="start()"
                    x-bind:disabled="running || waitingCount === 0"
                    class="inline-flex items-center gap-2 rounded-lg bg-gray-950 px-4 py-2 text-sm font-medium text-white shadow-sm transition enabled:hover:bg-gray-800 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-white dark:text-gray-950 dark:enabled:hover:bg-gray-200"
                >
                    <span x-show="!running">Upload certificates</span>
                    <span x-show="running" x-cloak>Uploading…</span>
                </button>

                <button
                    type="button"
                    x-show="failedCount > 0 && !running"
                    x-cloak
                    x-on:click="retryFailed()"
                    class="inline-flex items-center rounded-lg px-3 py-2 text-sm font-medium text-primary-600 ring-1 ring-primary-600/30 transition hover:bg-primary-50 dark:text-primary-400 dark:hover:bg-primary-400/10"
                >
                    Retry failed (<span x-text="failedCount"></span>)
                </button>

                <button
                    type="button"
                    x-show="processedCount > 0 && !running"
                    x-cloak
                    x-on:click="clearFinished()"
                    class="inline-flex items-center rounded-lg px-3 py-2 text-sm font-medium text-gray-600 ring-1 ring-gray-300 transition hover:bg-gray-50 dark:text-gray-300 dark:ring-white/20 dark:hover:bg-white/5"
                >
                    Clear finished
                </button>

                <a href="{{ $this->listUrl() }}" class="text-sm font-medium text-primary-600 underline dark:text-primary-400">Back to certificates</a>
            </div>

            <p x-show="notice" x-cloak x-text="notice" class="mt-3 text-sm text-amber-600 dark:text-amber-400"></p>
        </x-filament::section>

        <x-filament::section heading="Upload progress" x-show="total > 0" x-cloak>
            <div class="mb-4">
                <div class="flex flex-wrap items-baseline justify-between gap-2 text-sm">
                    <p class="font-medium text-gray-950 dark:text-white">
                        <span x-text="doneCount"></span> of <span x-text="total"></span> uploaded
                        <span x-show="failedCount > 0" x-cloak class="text-red-600 dark:text-red-400">· <span x-text="failedCount"></span> failed</span>
                        <span x-show="waitingCount > 0" x-cloak class="text-gray-500 dark:text-gray-400">· <span x-text="waitingCount"></span> remaining</span>
                    </p>
                    <p class="text-gray-500 dark:text-gray-400"><span x-text="percent"></span>%</p>
                </div>
                <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-gray-200 dark:bg-white/10" role="progressbar" x-bind:aria-valuenow="percent" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full rounded-full bg-primary-600 transition-all duration-300" x-bind:style="'width: ' + percent + '%'"></div>
                </div>
                <p x-show="finished" x-cloak class="mt-3 text-sm font-medium text-gray-950 dark:text-white">
                    Finished: <span x-text="doneCount"></span> uploaded and published<span x-show="failedCount > 0" x-cloak>, <span x-text="failedCount"></span> failed — the reason is shown against each failed file below</span>.
                </p>
            </div>

            <ul class="divide-y divide-gray-100 dark:divide-white/10">
                <template x-for="(item, index) in items" x-bind:key="index + '-' + item.name">
                    <li class="flex items-start gap-3 py-3 text-sm">
                        <span class="mt-0.5 shrink-0">
                            <template x-if="item.status === 'done'">
                                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-green-100 text-green-700 dark:bg-green-400/15 dark:text-green-400" title="Uploaded">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                </span>
                            </template>
                            <template x-if="item.status === 'failed'">
                                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-red-100 text-red-700 dark:bg-red-400/15 dark:text-red-400" title="Failed">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                                </span>
                            </template>
                            <template x-if="item.status === 'uploading'">
                                <span class="flex h-6 w-6 items-center justify-center" title="Uploading">
                                    <svg class="h-5 w-5 animate-spin text-primary-600 dark:text-primary-400" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z"></path></svg>
                                </span>
                            </template>
                            <template x-if="item.status === 'waiting'">
                                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-gray-100 text-gray-500 dark:bg-white/10 dark:text-gray-400" title="Waiting">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                </span>
                            </template>
                        </span>

                        <span class="min-w-0 flex-1">
                            <span class="block break-all font-medium text-gray-950 dark:text-white" x-text="item.name"></span>
                            <span class="block text-xs text-gray-500 dark:text-gray-400">
                                ID: <span class="break-all" x-text="item.code"></span> · <span x-text="sizeText(item.size)"></span>
                            </span>
                            <span x-show="item.status === 'uploading'" x-cloak class="mt-1.5 block">
                                <span class="block h-1.5 overflow-hidden rounded-full bg-gray-200 dark:bg-white/10">
                                    <span class="block h-full rounded-full bg-primary-500 transition-all duration-200" x-bind:style="'width: ' + item.percent + '%'"></span>
                                </span>
                                <span class="mt-1 block text-xs text-gray-500 dark:text-gray-400">Uploading… <span x-text="item.percent"></span>%</span>
                            </span>
                            <span x-show="item.status === 'done'" x-cloak class="mt-0.5 block text-xs text-green-700 dark:text-green-400">
                                Uploaded and published.
                                <a x-show="item.url" x-bind:href="item.url" target="_blank" rel="noopener" class="font-medium underline">View certificate</a>
                            </span>
                            <span x-show="item.status === 'failed'" x-cloak class="mt-0.5 block break-words text-xs text-red-600 dark:text-red-400" x-text="item.message"></span>
                            <span x-show="item.status === 'waiting'" x-cloak class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">Waiting</span>
                        </span>

                        <button
                            type="button"
                            x-show="item.status === 'waiting' && !running"
                            x-cloak
                            x-on:click="removeItem(index)"
                            class="shrink-0 rounded-md px-2 py-1 text-xs font-medium text-gray-500 ring-1 ring-gray-300 transition hover:bg-gray-50 hover:text-gray-700 dark:text-gray-400 dark:ring-white/20 dark:hover:bg-white/5"
                        >
                            Remove
                        </button>
                    </li>
                </template>
            </ul>
        </x-filament::section>
    </div>
</x-filament-panels::page>
