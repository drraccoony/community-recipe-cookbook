<x-layouts.app :title="'Review '.$artwork->title">
    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-[1fr_20rem]">
        <div class="flex min-w-0 flex-col gap-6">
            <a href="{{ route('admin.artwork.index', ['status' => $artwork->status->value]) }}" class="text-link self-start">Back to {{ strtolower($artwork->status->label()) }} artwork</a>
            <h1 class="text-4xl font-extrabold">{{ $artwork->title }}</h1>

            @if ($artwork->hasFile() && $artwork->size)
                <x-artwork.print-preview :artwork="$artwork" :src="route('admin.artwork.file', $artwork)" />
            @elseif ($artwork->hasFile())
                <img src="{{ route('admin.artwork.file', $artwork) }}" alt="{{ $artwork->title }}" class="rounded-md">
            @endif

            @if ($artwork->notes)
                <section aria-labelledby="notes-heading">
                    <h2 id="notes-heading" class="text-xl">Notes from the artist</h2>
                    <p class="mt-1 whitespace-pre-line">{{ $artwork->notes }}</p>
                </section>
            @endif
        </div>

        <aside class="flex flex-col gap-6">
            <section class="card flex flex-col gap-3 p-5 sm:p-5" aria-labelledby="details-heading">
                <h2 id="details-heading" class="text-xl">Details</h2>
                <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1.5 text-[15px]">
                    <dt class="text-ink-muted">Status</dt>
                    <dd><x-status-badge :status="$artwork->status" /></dd>
                    <dt class="text-ink-muted">Size</dt>
                    <dd>{{ $artwork->size ? $artwork->size->label().', '.$artwork->size->trimDescription() : '—' }}</dd>
                    <dt class="text-ink-muted">File</dt>
                    <dd class="break-all">
                        {{ $artwork->pixelDescription() ?? 'None' }}
                        @if ($artwork->hasFile() && ! $artwork->isPrintReady())
                            <span class="block font-bold text-danger">Needs {{ $artwork->size?->pixelDescription() }} for this size</span>
                        @endif
                    </dd>
                    <dt class="text-ink-muted">Artist</dt>
                    <dd>{{ $artwork->artist_name }}</dd>
                    <dt class="text-ink-muted">Email</dt>
                    <dd class="break-all"><a href="mailto:{{ $artwork->submitter_email }}" class="text-link">{{ $artwork->submitter_email }}</a></dd>
                    <dt class="text-ink-muted">Submitted</dt>
                    <dd>{{ $artwork->submitted_at?->toDisplayString() }}</dd>
                    <dt class="text-ink-muted">Consent</dt>
                    <dd>{{ $artwork->publishing_consent_at ? 'Given '.$artwork->publishing_consent_at->toDisplayString() : 'Not given' }}</dd>
                    @if ($artwork->reviewed_at)
                        <dt class="text-ink-muted">Reviewed</dt>
                        <dd>{{ $artwork->reviewed_at->toDisplayString() }}@if ($artwork->reviewer) by {{ $artwork->reviewer->name }}@endif</dd>
                    @endif
                </dl>
                @if ($artwork->hasFile())
                    <a href="{{ route('admin.artwork.file', ['artwork' => $artwork, 'download' => 1]) }}" class="btn-secondary">Download original</a>
                @endif
                @if ($artwork->review_note)
                    <div class="border-t border-rule pt-3">
                        <h3 class="text-base">Last review note</h3>
                        <p class="mt-1 text-[15px] whitespace-pre-line">{{ $artwork->review_note }}</p>
                    </div>
                @endif
            </section>

            @if ($artwork->status->isReviewable())
                <form method="POST" action="{{ route('admin.artwork.review', $artwork) }}" class="card flex flex-col gap-4 p-5 sm:p-5" aria-labelledby="decision-heading">
                    @csrf
                    @method('PUT')
                    <h2 id="decision-heading" class="text-xl">Decision</h2>
                    <div>
                        <label for="note" class="field-label">Note</label>
                        <p id="note-hint" class="field-hint mb-2">Required when requesting changes. It's emailed to the artist and shown on their submission.</p>
                        <textarea id="note" name="note" rows="5" maxlength="2000" aria-describedby="note-hint" class="field-input resize-y" @error('note') aria-invalid="true" @enderror>{{ old('note') }}</textarea>
                        @error('note') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex flex-col gap-2">
                        @if ($artwork->status !== \App\Enums\SubmissionStatus::Approved)
                            <button type="submit" name="decision" value="approve" class="btn-primary">Approve for the book</button>
                        @endif
                        <button type="submit" name="decision" value="request_changes" class="btn-secondary">Request changes</button>
                        @if ($artwork->status !== \App\Enums\SubmissionStatus::Rejected)
                            <button type="submit" name="decision" value="reject" class="btn-danger">Reject</button>
                        @endif
                    </div>
                </form>
            @else
                <p class="text-[15px] text-ink-muted">This artwork is with the artist. You can review it again after they resubmit.</p>
            @endif
        </aside>
    </div>
</x-layouts.app>
