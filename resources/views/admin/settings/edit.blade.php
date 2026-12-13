<x-layouts.app title="Settings">
    <div class="mx-auto flex max-w-3xl flex-col gap-8 px-4 py-10 sm:px-6">
        <h1 class="text-4xl font-extrabold">Settings</h1>

        <form method="POST" action="{{ route('admin.settings.update') }}" class="card flex flex-col gap-6">
            @csrf
            @method('PUT')

            <section class="flex flex-col gap-3" aria-labelledby="submissions-heading">
                <h2 id="submissions-heading" class="text-2xl">Submissions</h2>

                <div>
                    <label for="submissions_cutoff_at" class="field-label">Submission cutoff</label>
                    <p id="cutoff-hint" class="field-hint mb-2">
                        Enter Central Time (Minnesota time). After this moment, nobody can start or submit a recipe.
                        Contributors you've asked for changes can still resubmit. Leave blank for no cutoff.
                    </p>
                    <input
                        id="submissions_cutoff_at"
                        type="datetime-local"
                        name="submissions_cutoff_at"
                        value="{{ old('submissions_cutoff_at', $cutoff?->inDisplayTimezone()->format('Y-m-d\TH:i')) }}"
                        aria-describedby="cutoff-hint cutoff-status"
                        class="field-input max-w-xs"
                        @error('submissions_cutoff_at') aria-invalid="true" @enderror
                    >
                    @error('submissions_cutoff_at') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <p id="cutoff-status" class="text-[15px]">
                    @if ($cutoff)
                        @if ($hasPassed)
                            <strong class="text-danger">Submissions are closed.</strong> They closed {{ $cutoff->toDisplayString() }}.
                        @else
                            <strong class="text-brand-ink">Submissions are open</strong> until {{ $cutoff->toDisplayString() }}.
                        @endif
                        <span class="block text-ink-muted">Stored as {{ $cutoff->format('Y-m-d H:i') }} UTC.</span>
                    @else
                        <strong class="text-brand-ink">Submissions are open</strong> with no cutoff.
                    @endif
                    <span class="block text-ink-muted">It is now {{ now()->toDisplayString() }}.</span>
                </p>
            </section>

            <section class="flex flex-col gap-5 border-t border-rule pt-6" aria-labelledby="front-matter-heading">
                <div>
                    <h2 id="front-matter-heading" class="text-2xl">Opening pages of the book</h2>
                    <p class="field-hint mt-1">Plain text. Leave a blank line between paragraphs. A page left blank is left out of the book.</p>
                </div>

                <fieldset class="flex flex-col gap-4">
                    <legend class="mb-2 font-display text-xl font-bold">Copyright page</legend>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="edition" class="field-label">Edition</label>
                            <input id="edition" type="text" name="edition" value="{{ old('edition', $frontMatter['edition']) }}" maxlength="100" placeholder="First edition" class="field-input">
                            @error('edition') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="isbn" class="field-label">ISBN <span class="font-normal text-ink-muted">(optional)</span></label>
                            <input id="isbn" type="text" name="isbn" value="{{ old('isbn', $frontMatter['isbn']) }}" maxlength="20" placeholder="978-…" class="field-input">
                            @error('isbn') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label for="copyright_notes" class="field-label">Additional notes <span class="font-normal text-ink-muted">(optional)</span></label>
                        <p id="copyright-notes-hint" class="field-hint mb-2">For example cover art credits or "Printed in the United States of America".</p>
                        <textarea id="copyright_notes" name="copyright_notes" rows="3" maxlength="2000" aria-describedby="copyright-notes-hint" class="field-input resize-y">{{ old('copyright_notes', $frontMatter['copyright_notes']) }}</textarea>
                        @error('copyright_notes') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="disclaimer" class="field-label">Disclaimer</label>
                        <textarea id="disclaimer" name="disclaimer" rows="6" maxlength="3000" class="field-input resize-y">{{ old('disclaimer', $frontMatter['disclaimer']) }}</textarea>
                        @error('disclaimer') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <p class="field-hint">
                        The page also prints the copyright line, "Published by {{ config('cookbook.publisher') }}", and a note that recipes and photos belong to their contributors and are used with permission.
                    </p>
                </fieldset>

                <fieldset class="flex flex-col gap-4 border-t border-rule pt-5">
                    <legend class="mb-2 font-display text-xl font-bold">Welcome letter</legend>
                    <div>
                        <label for="welcome_letter" class="field-label">Letter</label>
                        <textarea id="welcome_letter" name="welcome_letter" rows="10" maxlength="10000" class="field-input resize-y">{{ old('welcome_letter', $frontMatter['welcome_letter']) }}</textarea>
                        @error('welcome_letter') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="max-w-md">
                        <label for="welcome_signature" class="field-label">Signed by</label>
                        <input id="welcome_signature" type="text" name="welcome_signature" value="{{ old('welcome_signature', $frontMatter['welcome_signature']) }}" maxlength="150" class="field-input">
                        @error('welcome_signature') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </fieldset>

                <fieldset class="flex flex-col gap-4 border-t border-rule pt-5">
                    <legend class="mb-2 font-display text-xl font-bold">About Minnesota Furs</legend>
                    <div>
                        <label for="about" class="field-label">Page text</label>
                        <p id="about-hint" class="field-hint mb-2">Who Minnesota Furs is, and what the money raised by this book will pay for.</p>
                        <textarea id="about" name="about" rows="10" maxlength="10000" aria-describedby="about-hint" class="field-input resize-y">{{ old('about', $frontMatter['about']) }}</textarea>
                        @error('about') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </fieldset>
            </section>

            <div class="border-t border-rule pt-6">
                <button type="submit" class="btn-primary">Save settings</button>
            </div>
        </form>
    </div>
</x-layouts.app>
