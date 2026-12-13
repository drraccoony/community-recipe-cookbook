@props(['artwork', 'src'])

{{-- The artwork with its trim line and safe area drawn over it, as it will be cut. --}}
@php
    use App\Enums\ArtworkSize;
    $size = $artwork->size;
    $bleedX = ArtworkSize::BLEED_INCHES / $size->canvasWidthInches() * 100;
    $bleedY = ArtworkSize::BLEED_INCHES / $size->canvasHeightInches() * 100;
    $safeX = (ArtworkSize::BLEED_INCHES + ArtworkSize::SAFE_MARGIN_INCHES) / $size->canvasWidthInches() * 100;
    $safeY = (ArtworkSize::BLEED_INCHES + ArtworkSize::SAFE_MARGIN_INCHES) / $size->canvasHeightInches() * 100;
@endphp

<figure {{ $attributes->class(['flex flex-col gap-2', 'max-w-sm' => $size === ArtworkSize::QuarterPage]) }}>
    <div class="relative overflow-hidden rounded-md bg-soft" style="aspect-ratio: {{ $size->canvasWidthInches() }} / {{ $size->canvasHeightInches() }}">
        <img src="{{ $src }}" alt="{{ $artwork->title }}" class="absolute inset-0 size-full object-fill">
        <div class="pointer-events-none absolute border-2 border-dashed border-danger shadow-[0_0_0_100vmax_rgb(255_255_255/0.5)]" style="inset: {{ $bleedY }}% {{ $bleedX }}%" aria-hidden="true"></div>
        <div class="pointer-events-none absolute border-2 border-dotted border-white mix-blend-difference" style="inset: {{ $safeY }}% {{ $safeX }}%" aria-hidden="true"></div>
    </div>
    <figcaption class="text-[15px] text-ink-muted">
        The faded edge is bleed, trimmed off when the book is cut. Keep text and important details inside the dotted line.
    </figcaption>
</figure>
