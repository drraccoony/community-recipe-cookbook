<x-layouts.app :title="$recipe->name">
    <div class="mx-auto flex max-w-3xl flex-col gap-8 px-4 py-10 sm:px-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <x-recipe.status-badge :recipe="$recipe" />
                @if ($recipe->submitted_at && ! $recipe->isEditableBySubmitter())
                    <span class="text-sm text-ink-muted">Submitted {{ $recipe->submitted_at->inDisplayTimezone()->toFormattedDateString() }}</span>
                @else
                    <span class="text-sm text-ink-muted">Draft preview</span>
                @endif
            </div>
            @if ($recipe->isEditableBySubmitter())
                <a href="{{ route('recipes.edit', $recipe) }}" class="btn-primary">Keep editing</a>
            @endif
        </div>

        @if ($recipe->status === \App\Enums\SubmissionStatus::Submitted)
            <p class="border-l-4 border-brand pl-4">
                The cookbook team will review your recipe and email you if they have questions.
            </p>
        @endif

        <x-recipe.article :recipe="$recipe" />

        @if ($recipe->isEditableBySubmitter())
            <x-private-link :url="route('recipes.edit', $recipe)" />
        @endif
    </div>
</x-layouts.app>
