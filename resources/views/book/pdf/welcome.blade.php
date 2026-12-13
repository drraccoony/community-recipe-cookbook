@if ($startsNewPage)
    <pagebreak />
@endif
<tocentry content="Welcome" level="0" />
<bookmark content="Welcome" level="0" />
<h1 class="front-title">Welcome</h1>
<div class="letter">
    @foreach ($frontMatter->paragraphs('welcome_letter') as $paragraph)
        <p>{!! nl2br(e($paragraph)) !!}</p>
    @endforeach
    @if ($frontMatter->get('welcome_signature'))
        <p class="signature">{{ $frontMatter->get('welcome_signature') }}</p>
    @endif
</div>
