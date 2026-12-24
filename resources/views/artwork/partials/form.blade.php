{{-- Shared artwork form for creating and editing drafts. Expects: $artwork (App\Models\Artwork) --}}
@php
    use App\Enums\ArtworkSize;
    use App\Enums\SubmissionStatus;
    $submissionDeadline = app(\App\Cookbook\SubmissionDeadline::class);
    $canSubmit = ! $submissionDeadline->hasPassed() || $artwork->status === SubmissionStatus::ChangesRequested;
    $selectedSize = old('size', $artwork->size?->value);
@endphp

<form
    method="POST"
    action="{{ $artwork->exists ? route('artwork.update', $artwork) : route('artwork.store') }}"
    enctype="multipart/form-data"
    class="flex flex-col gap-8"
    data-artwork-form
>
    @csrf
    @if ($artwork->exists)
        @method('PUT')
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-lg border-2 border-danger bg-surface p-4">
            <p class="font-bold text-danger">Please fix the highlighted fields below.</p>
        </div>
    @endif

    <section class="card flex flex-col gap-6" aria-labelledby="artwork-heading">
        <h2 id="artwork-heading" class="text-2xl">Artwork</h2>

        <div>
            <label for="title" class="field-label">Title</label>
            <input id="title" type="text" name="title" value="{{ old('title', $artwork->title) }}" required maxlength="150" class="field-input" @error('title') aria-invalid="true" @enderror>
            @error('title') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <fieldset>
            <legend class="field-label">Print size</legend>
            <div class="mt-2 grid gap-3 sm:grid-cols-2">
                @foreach (ArtworkSize::cases() as $size)
                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border-2 border-rule p-4 has-checked:border-brand has-checked:bg-tint">
                        <input type="radio" name="size" value="{{ $size->value }}" @checked($selectedSize === $size->value) class="mt-1 size-5 shrink-0 accent-brand">
                        <span class="flex flex-col gap-1">
                            <span class="font-bold">{{ $size->label() }}</span>
                            <span class="text-[15px]">{{ $size->trimDescription() }} + bleed</span>
                            <span class="text-[15px] text-ink-muted">File: {{ $size->canvasDescription() }}, {{ $size->pixelDescription() }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('size') <p class="field-error">{{ $message }}</p> @enderror
        </fieldset>

        <div>
            <label for="notes" class="field-label">Notes for the cookbook team <span class="font-normal text-ink-muted">(optional)</span></label>
            <p id="notes-hint" class="field-hint mb-2">For example, a recipe or chapter you'd like it near. Not printed.</p>
            <textarea id="notes" name="notes" rows="3" maxlength="2000" class="field-input resize-y" aria-describedby="notes-hint">{{ old('notes', $artwork->notes) }}</textarea>
            @error('notes') <p class="field-error">{{ $message }}</p> @enderror
        </div>
    </section>

    <section class="card flex flex-col gap-4" aria-labelledby="file-heading">
        <div>
            <h2 id="file-heading" class="text-2xl">File</h2>
            <p id="file-hint" class="field-hint mt-1">PNG or JPG, up to 30 MB, at the file size listed for your print size.</p>
        </div>

        <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
            <div class="aspect-[4/3] w-full max-w-xs overflow-hidden rounded-lg border-2 border-dashed border-rule bg-soft">
                <img
                    src="{{ $artwork->hasFile() ? route('artwork.file', $artwork) : '' }}"
                    alt="Preview of your artwork"
                    data-image-preview
                    @class(['size-full object-contain', 'hidden' => ! $artwork->hasFile()])
                >
                <div data-image-placeholder @class(['grid size-full place-items-center p-4 text-center text-ink-muted', 'hidden' => $artwork->hasFile()])>
                    No file yet
                </div>
            </div>
            <div class="flex flex-col gap-3">
                <label for="artwork_file" class="field-label">{{ $artwork->hasFile() ? 'Replace file' : 'Choose a file' }}</label>
                <input
                    id="artwork_file"
                    type="file"
                    name="artwork_file"
                    accept="image/png,image/jpeg"
                    aria-describedby="file-hint"
                    data-image-input
                    class="block w-full text-ink file:mr-3 file:cursor-pointer file:rounded-[5px] file:border-2 file:border-brand file:bg-transparent file:px-4 file:py-2 file:font-bold file:text-brand-ink hover:file:bg-tint"
                    @error('artwork_file') aria-invalid="true" @enderror
                >
                <p class="text-[15px] text-ink-muted" data-image-dimensions aria-live="polite">
                    @if ($artwork->hasFile())
                        Current file: {{ $artwork->original_filename }}, {{ $artwork->pixelDescription() }}
                    @endif
                </p>
                @error('artwork_file') <p class="field-error">{{ $message }}</p> @enderror
                @if ($artwork->hasFile() && $artwork->size && ! $artwork->isPrintReady())
                    <p class="rounded-[5px] bg-notice px-3 py-2 text-notice-ink">
                        The current file doesn't match the {{ strtolower($artwork->size->label()) }} size ({{ $artwork->size->pixelDescription() }}). Upload a new file or choose the other size before submitting.
                    </p>
                @endif
            </div>
        </div>
    </section>

    <section class="card flex flex-col gap-6" aria-labelledby="credit-heading">
        <div>
            <h2 id="credit-heading" class="text-2xl">Credit and contact</h2>
            <p class="field-hint mt-1">Required to submit. You can leave these blank while saving a draft.</p>
        </div>
        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <label for="artist_name" class="field-label">Credit name</label>
                <p id="artist-name-hint" class="field-hint mb-2">The name printed with your artwork. Change it if you'd like a different credit.</p>
                <input id="artist_name" type="text" name="artist_name" value="{{ old('artist_name', $artwork->artist_name) }}" maxlength="100" autocomplete="nickname" aria-describedby="artist-name-hint" class="field-input">
                @error('artist_name') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="submitter_email" class="field-label">Email address</label>
                <p id="submitter-email-hint" class="field-hint mb-2">Only used by the cookbook team to contact you. Not printed.</p>
                <input id="submitter_email" type="email" name="submitter_email" value="{{ old('submitter_email', $artwork->submitter_email) }}" maxlength="255" autocomplete="email" aria-describedby="submitter-email-hint" class="field-input">
                @error('submitter_email') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <section class="card flex flex-col gap-6" aria-labelledby="submit-heading">
        <h2 id="submit-heading" class="text-2xl">Permission</h2>

        <div class="flex flex-col gap-4">
            <div>
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="rights_confirmation" value="1" @checked(old('rights_confirmation')) class="mt-1 size-5 shrink-0 accent-brand" @error('rights_confirmation') aria-invalid="true" @enderror>
                    <span>I created this artwork or have permission to submit it, and it follows the content guidelines above.</span>
                </label>
                @error('rights_confirmation') <p class="field-error ml-8">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="publishing_consent" value="1" @checked(old('publishing_consent')) class="mt-1 size-5 shrink-0 accent-brand" @error('publishing_consent') aria-invalid="true" @enderror>
                    <span>I allow Minnesota Furs to use the entirety of this artwork for commercial and print purposes to fundraise a community cookbook.</span>
                </label>
                @error('publishing_consent') <p class="field-error ml-8">{{ $message }}</p> @enderror
            </div>
        </div>

        @error('action') <p class="field-error">{{ $message }}</p> @enderror

        @if (! $canSubmit)
            <p class="rounded-[5px] bg-notice px-3 py-2 text-notice-ink">
                Artwork submissions closed {{ $submissionDeadline->cutoff()->toDisplayString() }}. You can still save changes to this draft, but it can't be submitted.
            </p>
        @elseif ($submissionDeadline->cutoff() && $artwork->status !== SubmissionStatus::ChangesRequested)
            <p class="font-bold">Submissions close {{ $submissionDeadline->cutoff()->toDisplayString() }}.</p>
        @endif

        <div class="flex flex-col gap-3 border-t border-rule pt-6 sm:flex-row sm:items-center sm:justify-between">
            <p class="field-hint max-w-md">
                Saving a draft keeps your work without sending it. Submitting sends it to the cookbook team, and you won't be able to edit it afterwards.
            </p>
            <div class="flex flex-wrap gap-3">
                <button type="submit" name="action" value="draft" class="btn-secondary" formnovalidate>Save draft</button>
                @if ($canSubmit)
                    <button type="submit" name="action" value="submit" class="btn-primary">Submit artwork</button>
                @endif
            </div>
        </div>
    </section>
</form>
