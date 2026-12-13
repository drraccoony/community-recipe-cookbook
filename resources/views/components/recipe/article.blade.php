@props(['recipe'])

<article class="card flex flex-col gap-8">
    <header class="flex flex-col gap-3 border-b border-rule pb-6">
        <h1 class="text-4xl font-extrabold">{{ $recipe->name }}</h1>
        <div class="flex flex-wrap gap-x-6 gap-y-1 text-ink-muted">
            @if ($recipe->submitter_name)
                <span>By <strong class="text-ink">{{ $recipe->submitter_name }}</strong></span>
            @endif
            @if ($recipe->course)
                <span>Course <strong class="text-ink">{{ $recipe->course->label() }}</strong></span>
            @endif
            @if ($recipe->servings)
                <span>Serves <strong class="text-ink">{{ $recipe->servings }}</strong></span>
            @endif
        </div>
        @if ($recipe->dietary_labels->isNotEmpty())
            <ul class="flex flex-wrap gap-2" aria-label="Diet labels">
                @foreach ($recipe->dietary_labels as $dietaryLabel)
                    <li class="rounded-[4px] border border-brand px-2 py-0.5 text-sm font-bold text-brand-ink">{{ $dietaryLabel->label() }}</li>
                @endforeach
            </ul>
        @endif
        @if ($recipe->description)
            <p class="text-lg whitespace-pre-line">{{ $recipe->description }}</p>
        @endif
    </header>

    @if ($recipe->imageUrl())
        <img src="{{ $recipe->imageUrl() }}" alt="Photo of {{ $recipe->name }}" class="max-h-[28rem] w-full rounded-lg object-cover">
    @endif

    <div class="grid gap-8 md:grid-cols-[2fr_3fr]">
        <section aria-labelledby="ingredients-heading">
            <h2 id="ingredients-heading" class="mb-3 text-2xl">Ingredients</h2>
            @if ($recipe->ingredients === [])
                <p class="text-ink-muted italic">No ingredients yet.</p>
            @else
                <ul class="flex list-disc flex-col gap-1.5 pl-5 marker:text-ink-muted">
                    @foreach ($recipe->ingredients as $ingredient)
                        <li>{{ $ingredient }}</li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section aria-labelledby="directions-heading">
            <h2 id="directions-heading" class="mb-3 text-2xl">Directions</h2>
            @if ($recipe->steps === [])
                <p class="text-ink-muted italic">No steps yet.</p>
            @else
                <ol class="flex flex-col gap-4">
                    @foreach ($recipe->steps as $step)
                        <li class="flex gap-3">
                            <span class="w-6 shrink-0 text-right font-display font-bold text-brand-ink">{{ $loop->iteration }}.</span>
                            <p class="whitespace-pre-line">{{ $step }}</p>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>
</article>
