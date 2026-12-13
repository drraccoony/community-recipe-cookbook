<x-layouts.app title="Review artwork">
    <div class="mx-auto flex max-w-5xl flex-col gap-6 px-4 py-10 sm:px-6">
        <h1 class="text-4xl font-extrabold">Review artwork</h1>

        <nav aria-label="Artwork status" class="flex flex-wrap gap-2 border-b border-rule">
            @foreach ($statuses as $status)
                <a
                    href="{{ route('admin.artwork.index', ['status' => $status->value]) }}"
                    @class([
                        '-mb-px border-b-[3px] px-3 py-2 font-bold no-underline',
                        'border-brand text-brand-ink' => $status === $currentStatus,
                        'border-transparent text-ink-muted hover:text-ink' => $status !== $currentStatus,
                    ])
                    @if ($status === $currentStatus) aria-current="page" @endif
                >{{ $status->label() }} <span class="font-normal">({{ $counts[$status->value] ?? 0 }})</span></a>
            @endforeach
        </nav>

        @if ($artworks->isEmpty())
            <p class="text-ink-muted">No artwork is {{ strtolower($currentStatus->label()) }} right now.</p>
        @else
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="border-b-2 border-rule text-sm text-ink-muted">
                        <th class="py-2 pr-4 font-bold"><span class="sr-only">Thumbnail</span></th>
                        <th class="py-2 pr-4 font-bold">Title</th>
                        <th class="py-2 pr-4 font-bold">Size</th>
                        <th class="py-2 pr-4 font-bold">Artist</th>
                        <th class="py-2 pr-4 font-bold">Submitted</th>
                        <th class="py-2 font-bold"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($artworks as $artwork)
                        <tr class="border-b border-rule align-top">
                            <td class="py-3 pr-4">
                                @if ($artwork->hasFile())
                                    <img src="{{ route('admin.artwork.file', $artwork) }}" alt="" loading="lazy" class="h-14 w-20 rounded-[4px] bg-soft object-contain">
                                @endif
                            </td>
                            <td class="py-3 pr-4 font-bold">
                                {{ $artwork->title }}
                                @unless ($artwork->isPrintReady())
                                    <span class="block text-sm font-normal text-danger">File doesn't match size</span>
                                @endunless
                            </td>
                            <td class="py-3 pr-4">{{ $artwork->size?->label() ?? '—' }}</td>
                            <td class="py-3 pr-4">{{ $artwork->artist_name }}</td>
                            <td class="py-3 pr-4 whitespace-nowrap">{{ $artwork->submitted_at?->inDisplayTimezone()->toFormattedDateString() }}</td>
                            <td class="py-3 text-right"><a href="{{ route('admin.artwork.show', $artwork) }}" class="btn-secondary">Review</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{ $artworks->links() }}
        @endif
    </div>
</x-layouts.app>
