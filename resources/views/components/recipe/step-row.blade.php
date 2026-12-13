@props(['value' => '', 'error' => null])

<li data-repeater-item class="flex flex-col gap-2 rounded-lg border border-rule bg-soft p-4">
    <div class="flex items-center justify-between gap-2">
        <span class="font-display text-lg font-bold text-brand-ink">Step <span data-repeater-number></span></span>
        <x-recipe.row-controls noun="step" />
    </div>
    <textarea
        name="steps[]"
        rows="3"
        maxlength="5000"
        placeholder="Describe this step…"
        class="field-input min-h-24 resize-y"
        data-repeater-input
        @if ($error) aria-invalid="true" @endif
    >{{ $value }}</textarea>
    @if ($error)
        <p class="field-error">{{ $error }}</p>
    @endif
</li>
