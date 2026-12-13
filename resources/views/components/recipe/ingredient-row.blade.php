@props(['value' => '', 'error' => null])

<li data-repeater-item class="flex flex-col gap-1">
    <div class="flex items-center gap-2">
        <span data-repeater-number class="w-6 shrink-0 text-right font-bold text-ink-muted" aria-hidden="true"></span>
        <input
            type="text"
            name="ingredients[]"
            value="{{ $value }}"
            maxlength="255"
            placeholder="e.g. 2 cups all-purpose flour"
            class="field-input"
            data-repeater-input
            @if ($error) aria-invalid="true" @endif
        >
        <x-recipe.row-controls noun="ingredient" />
    </div>
    @if ($error)
        <p class="field-error ml-8">{{ $error }}</p>
    @endif
</li>
