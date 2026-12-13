@if ($startsNewPage)
    <pagebreak />
@endif
<tocentry content="{{ $chapter['title'] }}" level="0" />
<bookmark content="{{ $chapter['title'] }}" level="0" />
<div class="chapter-opener">
    <div class="chapter-rule"></div>
    <h1 class="chapter-title">{{ $chapter['title'] }}</h1>
    <div class="chapter-count">{{ $chapter['recipes']->count() }} {{ Str::plural('recipe', $chapter['recipes']->count()) }}</div>
</div>
