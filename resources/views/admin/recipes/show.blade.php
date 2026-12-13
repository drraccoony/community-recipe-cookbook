<x-layouts.app :title="'Review '.$recipe->name">
    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-[1fr_20rem]">
        <div class="flex min-w-0 flex-col gap-6">
            <a href="{{ route('admin.recipes.index', ['status' => $recipe->status->value]) }}" class="text-link self-start">Back to {{ strtolower($recipe->status->label()) }} recipes</a>
            <x-recipe.article :recipe="$recipe" />
        </div>

        <aside class="flex flex-col gap-6">
            <section class="card flex flex-col gap-3 p-5 sm:p-5" aria-labelledby="details-heading">
                <h2 id="details-heading" class="text-xl">Details</h2>
                <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1.5 text-[15px]">
                    <dt class="text-ink-muted">Status</dt>
                    <dd><x-recipe.status-badge :recipe="$recipe" /></dd>
                    <dt class="text-ink-muted">Contributor</dt>
                    <dd>{{ $recipe->submitter_name }}</dd>
                    <dt class="text-ink-muted">Email</dt>
                    <dd class="break-all"><a href="mailto:{{ $recipe->submitter_email }}" class="text-link">{{ $recipe->submitter_email }}</a></dd>
                    <dt class="text-ink-muted">Submitted</dt>
                    <dd>{{ $recipe->submitted_at?->toDisplayString() }}</dd>
                    <dt class="text-ink-muted">Consent</dt>
                    <dd>{{ $recipe->publishing_consent_at ? 'Given '.$recipe->publishing_consent_at->toDisplayString() : 'Not given' }}</dd>
                    @if ($recipe->reviewed_at)
                        <dt class="text-ink-muted">Reviewed</dt>
                        <dd>{{ $recipe->reviewed_at->toDisplayString() }}@if ($recipe->reviewer) by {{ $recipe->reviewer->name }}@endif</dd>
                    @endif
                </dl>
                @if ($recipe->review_note)
                    <div class="border-t border-rule pt-3">
                        <h3 class="text-base">Last review note</h3>
                        <p class="mt-1 text-[15px] whitespace-pre-line">{{ $recipe->review_note }}</p>
                    </div>
                @endif
            </section>

            @if ($recipe->status->isReviewable())
                <form method="POST" action="{{ route('admin.recipes.review', $recipe) }}" class="card flex flex-col gap-4 p-5 sm:p-5" aria-labelledby="decision-heading">
                    @csrf
                    @method('PUT')
                    <h2 id="decision-heading" class="text-xl">Decision</h2>
                    <div>
                        <label for="note" class="field-label">Note</label>
                        <p id="note-hint" class="field-hint mb-2">Required when requesting changes. It's emailed to the contributor and shown on their recipe.</p>
                        <textarea id="note" name="note" rows="5" maxlength="2000" aria-describedby="note-hint" class="field-input resize-y" @error('note') aria-invalid="true" @enderror>{{ old('note') }}</textarea>
                        @error('note') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex flex-col gap-2">
                        @if ($recipe->status !== \App\Enums\SubmissionStatus::Approved)
                            <button type="submit" name="decision" value="approve" class="btn-primary">Approve for the book</button>
                        @endif
                        <button type="submit" name="decision" value="request_changes" class="btn-secondary">Request changes</button>
                        @if ($recipe->status !== \App\Enums\SubmissionStatus::Rejected)
                            <button type="submit" name="decision" value="reject" class="btn-danger">Reject</button>
                        @endif
                    </div>
                </form>
            @else
                <p class="text-[15px] text-ink-muted">This recipe is with the contributor. You can review it again after they resubmit.</p>
            @endif
        </aside>
    </div>
</x-layouts.app>
