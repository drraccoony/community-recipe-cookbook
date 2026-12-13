@if ($startsNewPage)
    <pagebreak />
@endif
<tocentry content="About Minnesota Furs" level="0" />
<bookmark content="About Minnesota Furs" level="0" />
<h1 class="front-title">About Minnesota Furs</h1>
<div class="letter">
    @foreach ($frontMatter->paragraphs('about') as $paragraph)
        <p>{!! nl2br(e($paragraph)) !!}</p>
    @endforeach
</div>
