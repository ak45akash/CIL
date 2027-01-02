<div class="space-y-3 text-sm">
    @if ($template->subject)
        <p><span class="font-semibold">Subject:</span> {{ $template->subject }}</p>
    @endif
    <div class="whitespace-pre-wrap rounded-xl bg-gray-50 p-4 text-gray-900 ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-white dark:ring-white/10">{{ $template->render() }}</div>
    <p class="text-gray-600 dark:text-gray-400">Preview with sample values. For a real lead, the firm name, sub-firm and city fill in automatically.</p>
</div>
