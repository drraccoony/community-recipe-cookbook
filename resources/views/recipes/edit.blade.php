<x-layouts.app :title="'Edit '.$recipe->name">
    <div class="mx-auto flex max-w-3xl flex-col gap-8 px-4 py-10 sm:px-6">
        <header class="flex flex-col gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <x-recipe.status-badge :recipe="$recipe" />
                <span class="text-sm text-ink-muted">Last saved {{ $recipe->updated_at->diffForHumans() }}</span>
            </div>
            <h1 class="text-4xl font-extrabold">{{ $recipe->name }}</h1>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('recipes.show', $recipe) }}" class="text-link">Preview</a>
            </div>
        </header>

        @if ($recipe->status === \App\Enums\SubmissionStatus::ChangesRequested && $recipe->review_note)
            <section class="rounded-lg border-2 border-notice-ink/30 bg-notice p-4 text-notice-ink" aria-labelledby="review-note-heading">
                <h2 id="review-note-heading" class="font-display text-lg text-notice-ink">Changes requested by the cookbook team</h2>
                <p class="mt-1 whitespace-pre-line">{{ $recipe->review_note }}</p>
                <p class="mt-2 text-[15px]">Make the changes below, then submit the recipe again.</p>
            </section>
        @endif

        <x-private-link :url="route('recipes.edit', $recipe)" />

        @include('recipes.partials.form', ['recipe' => $recipe])

        <form method="POST" action="{{ route('recipes.destroy', $recipe) }}" class="flex justify-end" data-confirm="Delete this draft? This can't be undone.">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn-danger">Delete draft</button>
        </form>
    </div>
</x-layouts.app>
