<x-book.epub-layout title="Contributors">
    <section epub:type="backmatter" id="contributors">
        <h1>Contributors</h1>
        @if ($contributors->isEmpty())
            <p>No recipes have been approved yet.</p>
        @else
            <p>Thank you to everyone who shared a recipe: {{ $contributors->join(', ', ' and ') }}.</p>
        @endif
    </section>
</x-book.epub-layout>
