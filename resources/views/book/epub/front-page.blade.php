<x-book.epub-layout :title="$page['title']">
    <section epub:type="frontmatter" id="{{ $page['id'] }}">
        <h1>{{ $page['title'] }}</h1>
        @foreach ($frontMatter->paragraphs($page['field']) as $paragraph)
            <p>{!! nl2br(e($paragraph), true) !!}</p>
        @endforeach
        @if ($page['signature'] && $frontMatter->get('welcome_signature'))
            <p class="signature">{{ $frontMatter->get('welcome_signature') }}</p>
        @endif
    </section>
</x-book.epub-layout>
