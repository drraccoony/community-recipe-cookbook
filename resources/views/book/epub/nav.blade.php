<x-book.epub-layout title="Contents">
    <nav epub:type="toc" id="toc">
        <h1>Contents</h1>
        <ol>
            @foreach ($frontPages as $page)
                <li><a href="{{ $page['file'] }}">{{ $page['title'] }}</a></li>
            @endforeach
            @foreach ($chapters as $chapter)
                <li>
                    <a href="{{ $chapter['file'] }}">{{ $chapter['title'] }}</a>
                    <ol>
                        @foreach ($chapter['recipes'] as $recipe)
                            <li><a href="{{ $chapter['file'] }}#recipe-{{ $recipe->id }}">{{ $recipe->name }}</a></li>
                        @endforeach
                    </ol>
                </li>
            @endforeach
            <li><a href="contributors.xhtml">Contributors</a></li>
        </ol>
    </nav>
</x-book.epub-layout>
