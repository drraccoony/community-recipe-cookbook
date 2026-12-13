<x-layouts.app title="My submissions">
    <div class="mx-auto flex max-w-3xl flex-col gap-10 px-4 py-10 sm:px-6">
        <header class="flex flex-col gap-2">
            <h1 class="text-4xl font-extrabold">My submissions</h1>
            <p class="text-ink-muted">Recipes and artwork you've started or submitted from this browser. If you started one somewhere else, open the private link you saved.</p>
        </header>

        <section class="flex flex-col gap-4" aria-labelledby="my-recipes-heading">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="my-recipes-heading" class="text-2xl">Recipes</h2>
                <a href="{{ route('recipes.create') }}" class="btn-secondary">New recipe</a>
            </div>

            @if ($recipes->isEmpty())
                <p class="text-ink-muted">No recipes from this browser yet.</p>
            @else
                <ul class="flex flex-col gap-4">
                    @foreach ($recipes as $recipe)
                        <li class="card flex flex-col gap-4 sm:flex-row sm:items-center">
                            @if ($recipe->imageUrl())
                                <img src="{{ $recipe->imageUrl() }}" alt="" class="aspect-[4/3] w-full rounded-md object-cover sm:w-32">
                            @endif
                            <div class="flex min-w-0 flex-1 flex-col gap-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="truncate text-xl">{{ $recipe->name }}</h3>
                                    <x-status-badge :status="$recipe->status" />
                                </div>
                                <p class="text-sm text-ink-muted">
                                    {{ count($recipe->ingredients) }} {{ Str::plural('ingredient', count($recipe->ingredients)) }}
                                    · {{ count($recipe->steps) }} {{ Str::plural('step', count($recipe->steps)) }}
                                    · updated {{ $recipe->updated_at->diffForHumans() }}
                                </p>
                            </div>
                            <div class="flex gap-2">
                                @if ($recipe->isEditableBySubmitter())
                                    <a href="{{ route('recipes.edit', $recipe) }}" class="btn-primary">Continue</a>
                                @endif
                                <a href="{{ route('recipes.show', $recipe) }}" class="btn-secondary">View</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="flex flex-col gap-4 border-t border-rule pt-8" aria-labelledby="my-artwork-heading">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="my-artwork-heading" class="text-2xl">Artwork</h2>
                <a href="{{ route('artwork.create') }}" class="btn-secondary">New artwork</a>
            </div>

            @if ($artworks->isEmpty())
                <p class="text-ink-muted">No artwork from this browser yet.</p>
            @else
                <ul class="flex flex-col gap-4">
                    @foreach ($artworks as $artwork)
                        <li class="card flex flex-col gap-4 sm:flex-row sm:items-center">
                            @if ($artwork->hasFile())
                                <img src="{{ route('artwork.file', $artwork) }}" alt="" class="aspect-[4/3] w-full rounded-md bg-soft object-contain sm:w-32">
                            @endif
                            <div class="flex min-w-0 flex-1 flex-col gap-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="truncate text-xl">{{ $artwork->title }}</h3>
                                    <x-status-badge :status="$artwork->status" />
                                </div>
                                <p class="text-sm text-ink-muted">
                                    {{ $artwork->size?->label() ?? 'No size chosen' }}
                                    · updated {{ $artwork->updated_at->diffForHumans() }}
                                </p>
                            </div>
                            <div class="flex gap-2">
                                @if ($artwork->isEditableBySubmitter())
                                    <a href="{{ route('artwork.edit', $artwork) }}" class="btn-primary">Continue</a>
                                @endif
                                <a href="{{ route('artwork.show', $artwork) }}" class="btn-secondary">View</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.app>
