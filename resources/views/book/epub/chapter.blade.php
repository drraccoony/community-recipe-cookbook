<x-book.epub-layout :title="$chapter['title']">
    <section epub:type="chapter" id="{{ $chapter['slug'] }}">
        <h1 class="chapter-title">{{ $chapter['title'] }}</h1>

        @foreach ($chapter['recipes'] as $recipe)
            <article class="recipe" id="recipe-{{ $recipe->id }}">
                <h2>{{ $recipe->name }}</h2>
                <p class="meta">
                    @if ($recipe->submitter_name)By <strong>{{ $recipe->submitter_name }}</strong>@endif
                    @if ($recipe->submitter_name && $recipe->servings) · @endif
                    @if ($recipe->servings)Serves <strong>{{ $recipe->servings }}</strong>@endif
                </p>
                @if ($recipe->dietary_labels->isNotEmpty())
                    <p class="labels">{{ $recipe->dietary_labels->map->label()->join(' · ') }}</p>
                @endif
                @if ($recipe->description)
                    <p class="description">{!! nl2br(e($recipe->description), true) !!}</p>
                @endif
                @isset($images[$recipe->id])
                    <figure class="photo"><img src="{{ $images[$recipe->id]['href'] }}" alt="Photo of {{ $recipe->name }}"/></figure>
                @endisset

                <h3>Ingredients</h3>
                <ul class="ingredients">
                    @foreach ($recipe->ingredients as $ingredient)
                        <li>{{ $ingredient }}</li>
                    @endforeach
                </ul>

                <h3>Directions</h3>
                <ol class="steps">
                    @foreach ($recipe->steps as $step)
                        <li>{!! nl2br(e($step), true) !!}</li>
                    @endforeach
                </ol>
            </article>
        @endforeach
    </section>
</x-book.epub-layout>
