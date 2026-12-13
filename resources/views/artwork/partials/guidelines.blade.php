{{-- Print specifications and content rules shown above the artwork form. --}}
@php
    use App\Enums\ArtworkSize;
    $safeMarginPixels = (int) round(ArtworkSize::SAFE_MARGIN_INCHES * ArtworkSize::PRINT_DPI);
@endphp

<section class="card flex flex-col gap-5" aria-labelledby="specs-heading">
    <h2 id="specs-heading" class="text-2xl">Print specifications</h2>

    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-left">
            <thead>
                <tr class="border-b-2 border-rule text-sm text-ink-muted">
                    <th class="py-2 pr-4 font-bold">Size</th>
                    <th class="py-2 pr-4 font-bold">Finished size</th>
                    <th class="py-2 pr-4 font-bold">With bleed</th>
                    <th class="py-2 font-bold">Minimum file size</th>
                </tr>
            </thead>
            <tbody>
                @foreach (ArtworkSize::cases() as $size)
                    <tr class="border-b border-rule">
                        <td class="py-2 pr-4 font-bold">{{ $size->label() }}</td>
                        <td class="py-2 pr-4 whitespace-nowrap">{{ $size->trimDescription() }}</td>
                        <td class="py-2 pr-4 whitespace-nowrap">{{ $size->canvasDescription() }}</td>
                        <td class="py-2 whitespace-nowrap">{{ $size->pixelDescription() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <ul class="flex list-disc flex-col gap-2 pl-5">
        <li><strong>Bleed:</strong> extend your background {{ ArtworkSize::BLEED_INCHES }} in past the finished size on every side. That extra edge is trimmed off when the book is cut, so nothing important should be in it.</li>
        <li><strong>Safe area:</strong> keep text, faces and signatures at least {{ ArtworkSize::SAFE_MARGIN_INCHES }} in ({{ $safeMarginPixels }} px) inside the finished size.</li>
        <li><strong>Resolution:</strong> {{ ArtworkSize::PRINT_DPI }} dpi at full size. Larger files are fine if they keep the same proportions.</li>
        <li><strong>File type:</strong> PNG or JPG, up to 30 MB.</li>
    </ul>
</section>

<section class="card flex flex-col gap-3" aria-labelledby="guidelines-heading">
    <h2 id="guidelines-heading" class="text-2xl">Content guidelines</h2>
    <ul class="flex list-disc flex-col gap-2 pl-5">
        <li><strong>Keep it PG-rated.</strong> No nudity or sexual content, gore or graphic violence, drug use, or hateful imagery. This book is for all ages.</li>
        <li>Submit only work you created, or have permission to submit, including any characters, logos or photos in it.</li>
        <li>Artwork doesn't have to be about food, but food and cooking themes fit the book well.</li>
    </ul>
    <p class="rounded-[5px] bg-soft px-4 py-3 font-bold">
        Minnesota Furs reserves the right to refuse any artwork or ad from going into print.
    </p>
</section>
