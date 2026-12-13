<x-layouts.app title="Review recipes">
    <div class="mx-auto flex max-w-5xl flex-col gap-6 px-4 py-10 sm:px-6">
        <h1 class="text-4xl font-extrabold">Review recipes</h1>

        <nav aria-label="Recipe status" class="flex flex-wrap gap-2 border-b border-rule">
            @foreach ($statuses as $status)
                <a
                    href="{{ route('admin.recipes.index', ['status' => $status->value]) }}"
                    @class([
                        '-mb-px border-b-[3px] px-3 py-2 font-bold no-underline',
                        'border-brand text-brand-ink' => $status === $currentStatus,
                        'border-transparent text-ink-muted hover:text-ink' => $status !== $currentStatus,
                    ])
                    @if ($status === $currentStatus) aria-current="page" @endif
                >{{ $status->label() }} <span class="font-normal">({{ $counts[$status->value] ?? 0 }})</span></a>
            @endforeach
        </nav>

        @if ($recipes->isEmpty())
            <p class="text-ink-muted">No recipes are {{ strtolower($currentStatus->label()) }} right now.</p>
        @else
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="border-b-2 border-rule text-sm text-ink-muted">
                        <th class="py-2 pr-4 font-bold">Recipe</th>
                        <th class="py-2 pr-4 font-bold">Course</th>
                        <th class="py-2 pr-4 font-bold">Contributor</th>
                        <th class="py-2 pr-4 font-bold">Submitted</th>
                        <th class="py-2 font-bold"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recipes as $recipe)
                        <tr class="border-b border-rule align-top">
                            <td class="py-3 pr-4 font-bold">
                                {{ $recipe->name }}
                                @unless ($recipe->image_path)
                                    <span class="block text-sm font-normal text-ink-muted">No photo</span>
                                @endunless
                            </td>
                            <td class="py-3 pr-4">{{ $recipe->course?->label() ?? '—' }}</td>
                            <td class="py-3 pr-4">{{ $recipe->submitter_name }}</td>
                            <td class="py-3 pr-4 whitespace-nowrap">{{ $recipe->submitted_at?->inDisplayTimezone()->toFormattedDateString() }}</td>
                            <td class="py-3 text-right"><a href="{{ route('admin.recipes.show', $recipe) }}" class="btn-secondary">Review</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{ $recipes->links() }}
        @endif
    </div>
</x-layouts.app>
