<package xmlns="http://www.idpf.org/2007/opf" version="3.0" unique-identifier="book-id" xml:lang="en">
    <metadata xmlns:dc="http://purl.org/dc/elements/1.1/">
        <dc:identifier id="book-id">{{ config('cookbook.epub_identifier') }}</dc:identifier>
        <dc:title>{{ config('cookbook.title') }}</dc:title>
        <dc:creator>{{ config('cookbook.publisher') }}</dc:creator>
        <dc:publisher>{{ config('cookbook.publisher') }}</dc:publisher>
        <dc:language>en</dc:language>
        <meta property="dcterms:modified">{{ $modified }}</meta>
    </metadata>
    <manifest>
        <item id="nav" href="nav.xhtml" media-type="application/xhtml+xml" properties="nav"/>
        <item id="css" href="css/book.css" media-type="text/css"/>
        <item id="logo" href="images/mnfurs-logo.svg" media-type="image/svg+xml"/>
        <item id="title" href="title.xhtml" media-type="application/xhtml+xml"/>
        <item id="copyright" href="copyright.xhtml" media-type="application/xhtml+xml"/>
        @foreach ($frontPages as $page)
            <item id="{{ $page['id'] }}" href="{{ $page['file'] }}" media-type="application/xhtml+xml"/>
        @endforeach
        @foreach ($chapters as $chapter)
            <item id="chapter-{{ $loop->iteration }}" href="{{ $chapter['file'] }}" media-type="application/xhtml+xml"/>
        @endforeach
        <item id="contributors" href="contributors.xhtml" media-type="application/xhtml+xml"/>
        @foreach ($images as $recipeId => $image)
            <item id="image-{{ $recipeId }}" href="{{ $image['href'] }}" media-type="{{ $image['media_type'] }}"/>
        @endforeach
    </manifest>
    <spine>
        <itemref idref="title"/>
        <itemref idref="copyright"/>
        <itemref idref="nav"/>
        @foreach ($frontPages as $page)
            <itemref idref="{{ $page['id'] }}"/>
        @endforeach
        @foreach ($chapters as $chapter)
            <itemref idref="chapter-{{ $loop->iteration }}"/>
        @endforeach
        <itemref idref="contributors"/>
    </spine>
</package>
