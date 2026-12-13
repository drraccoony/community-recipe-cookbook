<x-layouts.app title="Submit artwork">
    <div class="mx-auto flex max-w-3xl flex-col gap-8 px-4 py-10 sm:px-6">
        <header class="flex flex-col gap-3">
            <h1 class="text-4xl font-extrabold">Submit artwork</h1>
            <p class="text-lg text-ink-muted">
                Artwork fills a half or quarter page of the printed book. Check the specifications below before you upload.
            </p>
        </header>

        @include('artwork.partials.guidelines')
        @include('artwork.partials.form', ['artwork' => $artwork])
    </div>
</x-layouts.app>
