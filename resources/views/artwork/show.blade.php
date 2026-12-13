<x-layouts.app :title="$artwork->title">
    <div class="mx-auto flex max-w-3xl flex-col gap-8 px-4 py-10 sm:px-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <x-status-badge :status="$artwork->status" />
                @if ($artwork->submitted_at && ! $artwork->isEditableBySubmitter())
                    <span class="text-sm text-ink-muted">Submitted {{ $artwork->submitted_at->inDisplayTimezone()->toFormattedDateString() }}</span>
                @else
                    <span class="text-sm text-ink-muted">Draft preview</span>
                @endif
            </div>
            @if ($artwork->isEditableBySubmitter())
                <a href="{{ route('artwork.edit', $artwork) }}" class="btn-primary">Keep editing</a>
            @endif
        </div>

        @if ($artwork->status === \App\Enums\SubmissionStatus::Submitted)
            <p class="border-l-4 border-brand pl-4">
                The cookbook team will review your artwork and email you if they have questions.
            </p>
        @endif

        <article class="flex flex-col gap-4">
            <h1 class="text-4xl font-extrabold">{{ $artwork->title }}</h1>
            @if ($artwork->artist_name)
                <p class="text-ink-muted">By <span class="font-bold text-ink">{{ $artwork->artist_name }}</span></p>
            @endif

            @if ($artwork->hasFile() && $artwork->size)
                <x-artwork.print-preview :artwork="$artwork" :src="route('artwork.file', $artwork)" />
            @elseif ($artwork->hasFile())
                <img src="{{ route('artwork.file', $artwork) }}" alt="{{ $artwork->title }}" class="rounded-md">
            @else
                <p class="text-ink-muted">No file uploaded yet.</p>
            @endif

            <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5">
                <dt class="text-ink-muted">Print size</dt>
                <dd>{{ $artwork->size ? $artwork->size->label().', '.$artwork->size->trimDescription() : 'Not chosen' }}</dd>
                @if ($artwork->hasFile())
                    <dt class="text-ink-muted">File</dt>
                    <dd>{{ $artwork->original_filename }}, {{ $artwork->pixelDescription() }}</dd>
                @endif
            </dl>
        </article>

        @if ($artwork->isEditableBySubmitter())
            <x-private-link :url="route('artwork.edit', $artwork)" />
        @endif
    </div>
</x-layouts.app>
