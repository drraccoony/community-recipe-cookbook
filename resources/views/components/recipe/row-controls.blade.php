@props(['noun'])

<div class="flex shrink-0 gap-1">
    <button type="button" data-repeater-move="up" class="grid size-11 cursor-pointer place-items-center rounded-[5px] border-2 border-rule text-ink-muted hover:border-brand hover:text-brand-ink" aria-label="Move {{ $noun }} up" title="Move up">
        <svg viewBox="0 0 20 20" fill="currentColor" class="size-5" aria-hidden="true"><path fill-rule="evenodd" d="M10 5a1 1 0 0 1 .7.3l5 5a1 1 0 0 1-1.4 1.4L10 7.4l-4.3 4.3a1 1 0 0 1-1.4-1.4l5-5A1 1 0 0 1 10 5Z" clip-rule="evenodd"/></svg>
    </button>
    <button type="button" data-repeater-move="down" class="grid size-11 cursor-pointer place-items-center rounded-[5px] border-2 border-rule text-ink-muted hover:border-brand hover:text-brand-ink" aria-label="Move {{ $noun }} down" title="Move down">
        <svg viewBox="0 0 20 20" fill="currentColor" class="size-5" aria-hidden="true"><path fill-rule="evenodd" d="M10 15a1 1 0 0 1-.7-.3l-5-5a1 1 0 0 1 1.4-1.4l4.3 4.3 4.3-4.3a1 1 0 1 1 1.4 1.4l-5 5a1 1 0 0 1-.7.3Z" clip-rule="evenodd"/></svg>
    </button>
    <button type="button" data-repeater-remove class="grid size-11 cursor-pointer place-items-center rounded-[5px] border-2 border-rule text-ink-muted hover:border-danger hover:text-danger" aria-label="Remove {{ $noun }}" title="Remove">
        <svg viewBox="0 0 20 20" fill="currentColor" class="size-5" aria-hidden="true"><path d="M6.3 5.3a1 1 0 0 1 1.4 0L10 7.6l2.3-2.3a1 1 0 1 1 1.4 1.4L11.4 9l2.3 2.3a1 1 0 0 1-1.4 1.4L10 10.4l-2.3 2.3a1 1 0 0 1-1.4-1.4L8.6 9 6.3 6.7a1 1 0 0 1 0-1.4Z"/></svg>
    </button>
</div>
