@props(['url'])

<aside class="rounded-lg border border-rule p-4" aria-labelledby="private-link-heading">
    <h2 id="private-link-heading" class="font-display text-lg">Private link</h2>
    <p class="field-hint mt-1 mb-3">
        Save this link to edit the draft from another device. Anyone who has it can edit the draft, so don't share it.
    </p>
    <div class="flex flex-col gap-2 sm:flex-row">
        <input type="text" readonly value="{{ $url }}" class="field-input font-mono text-sm" aria-label="Private edit link" data-copy-source>
        <button type="button" class="btn-secondary shrink-0" data-copy-button>Copy link</button>
    </div>
</aside>
