<pagebreak />
<tocentry content="{{ $recipe->name }}" level="1" />
<bookmark content="{{ $recipe->name }}" level="1" />

<h2 class="recipe-title">{{ $recipe->name }}</h2>
<div class="recipe-meta">
    @if ($recipe->submitter_name)By <strong>{{ $recipe->submitter_name }}</strong>@endif
    @if ($recipe->submitter_name && $recipe->servings) &nbsp;&middot;&nbsp; @endif
    @if ($recipe->servings)Serves <strong>{{ $recipe->servings }}</strong>@endif
</div>
@if ($recipe->dietary_labels->isNotEmpty())
    <div class="recipe-labels">{{ $recipe->dietary_labels->map->label()->join(' · ') }}</div>
@endif
@if ($recipe->description)
    <div class="recipe-description">{!! nl2br(e($recipe->description)) !!}</div>
@endif

@if ($imagePath)
    {{-- Photo beside the ingredients, alternating sides from one recipe to the next. --}}
    <table class="recipe-top" width="100%" cellpadding="0" cellspacing="0"><tr>
        @if ($photoOnLeft)
            <td class="photo-cell" style="width: {{ $photoWidthMm }}mm"><img src="{{ $imagePath }}" style="width: {{ $photoWidthMm }}mm" alt="Photo of {{ $recipe->name }}"></td>
            <td>&nbsp;</td>
        @endif
        <td class="ingredients-cell" style="width: {{ $ingredientsWidthMm }}mm">
            {{-- mPDF ignores list spacing and heading borders inside table cells, so use plain blocks. --}}
            <div class="cell-heading">Ingredients</div>
            @foreach ($recipe->ingredients as $ingredient)
                <div class="cell-ingredient">&bull;&nbsp; {{ $ingredient }}</div>
            @endforeach
        </td>
        @unless ($photoOnLeft)
            <td>&nbsp;</td>
            <td class="photo-cell" style="width: {{ $photoWidthMm }}mm"><img src="{{ $imagePath }}" style="width: {{ $photoWidthMm }}mm" alt="Photo of {{ $recipe->name }}"></td>
        @endunless
    </tr></table>
@else
    <h3 class="section-heading">Ingredients</h3>
    @if (count($recipe->ingredients) > 8)
        <columns column-count="2" column-gap="8" />
    @endif
    <ul class="ingredients">
        @foreach ($recipe->ingredients as $ingredient)
            <li>{{ $ingredient }}</li>
        @endforeach
    </ul>
    @if (count($recipe->ingredients) > 8)
        <columns column-count="1" />
    @endif
@endif

<h3 class="section-heading">Directions</h3>
<ol class="steps">
    @foreach ($recipe->steps as $step)
        <li>{!! nl2br(e($step)) !!}</li>
    @endforeach
</ol>
