<x-layouts.app title="Book preview">
    <div class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-10 sm:px-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="flex flex-col gap-1">
                <h1 class="text-4xl font-extrabold">Book preview</h1>
                <p class="text-ink-muted">
                    {{ $recipeCount }} approved {{ Str::plural('recipe', $recipeCount) }} in {{ $chapters->count() }} {{ Str::plural('chapter', $chapters->count()) }},
                    from {{ $contributorCount }} {{ Str::plural('contributor', $contributorCount) }}. Only approved recipes are included.
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('admin.book.pdf', ['download' => 1]) }}" class="btn-primary">Download print PDF</a>
                <a href="{{ route('admin.book.epub') }}" class="btn-secondary">Download EPUB</a>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-[16rem_1fr]">
            <aside class="flex flex-col gap-6">
                <section aria-labelledby="chapters-heading">
                    <h2 id="chapters-heading" class="mb-2 text-xl">Chapters</h2>
                    @if ($chapters->isEmpty())
                        <p class="text-[15px] text-ink-muted">No approved recipes yet.</p>
                    @else
                        <ul class="flex flex-col gap-1 text-[15px]">
                            @foreach ($chapters as $chapter)
                                <li class="flex justify-between gap-2 border-b border-rule py-1">
                                    <span>{{ $chapter['title'] }}</span>
                                    <span class="text-ink-muted">{{ $chapter['recipes']->count() }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                @if ($missingFrontPages !== [])
                    <section aria-labelledby="front-pages-heading">
                        <h2 id="front-pages-heading" class="mb-2 text-xl">Not written yet</h2>
                        <p class="text-[15px]">
                            {{ implode(' and ', $missingFrontPages) }} {{ count($missingFrontPages) === 1 ? 'is' : 'are' }} left out of the book until written in
                            <a href="{{ route('admin.settings.edit') }}" class="text-link">Settings</a>.
                        </p>
                    </section>
                @endif

                @if ($missingPhotos->isNotEmpty())
                    <section aria-labelledby="missing-heading">
                        <h2 id="missing-heading" class="mb-2 text-xl">Missing photos</h2>
                        <ul class="flex flex-col gap-1 text-[15px]">
                            @foreach ($missingPhotos as $recipe)
                                <li><a href="{{ route('admin.recipes.show', $recipe) }}" class="text-link">{{ $recipe->name }}</a></li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <p class="text-[15px] text-ink-muted">
                    The EPUB works with Kindle (via Send to Kindle), Apple Books, Kobo and Google Play Books.
                </p>
            </aside>

            <iframe
                src="{{ route('admin.book.pdf') }}"
                title="Print PDF preview"
                class="h-[80vh] w-full rounded-lg border border-rule bg-soft"
            ></iframe>
        </div>
    </div>
</x-layouts.app>
