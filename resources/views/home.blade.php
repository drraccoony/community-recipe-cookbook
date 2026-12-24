<x-layouts.app>
    <div class="mx-auto flex max-w-3xl flex-col gap-10 px-4 py-12 sm:px-6">
        <section class="flex flex-col gap-4">
            <h1 class="text-4xl font-extrabold">MNFurs Community Cookbook</h1>
            <p class="text-lg">
                Minnesota Furs is putting together a cookbook of recipes and artwork from our members. It will be printed and sold as a
                digital download, and the proceeds go to Minnesota Furs.
            </p>
            @inject('submissionDeadline', 'App\Cookbook\SubmissionDeadline')
            @if ($submissionDeadline->hasPassed())
                <p class="rounded-[5px] bg-notice px-4 py-3 text-notice-ink">
                    Submissions closed {{ $submissionDeadline->cutoff()->toDisplayString() }}. Thank you to everyone who contributed!
                </p>
            @elseif ($submissionDeadline->cutoff())
                <p class="font-bold">Submissions close {{ $submissionDeadline->cutoff()->toDisplayString() }}.</p>
            @endif
            <div class="flex flex-wrap gap-3">
                @unless ($submissionDeadline->hasPassed())
                    <a href="{{ route('recipes.create') }}" class="btn-primary">Submit a recipe</a>
                    <a href="{{ route('artwork.create') }}" class="btn-secondary">Submit artwork</a>
                @endunless
                <a href="{{ route('submissions.index') }}" class="btn-secondary">My submissions</a>
            </div>
            @guest
                <p class="text-ink-muted">You'll need to log in with your mnfurs.org account to submit.</p>
            @endguest
        </section>

        <section class="flex flex-col gap-3 border-t border-rule pt-8">
            <h2 class="text-2xl">Recipes</h2>
            <p>
                List each ingredient and each step on its own line, and add a photo of the finished dish if you have one.
                You can save a draft and finish it later. Once you submit, the cookbook team reviews it.
            </p>
        </section>

        <section class="flex flex-col gap-3 border-t border-rule pt-8">
            <h2 class="text-2xl">Artwork</h2>
            <p>
                Artwork fills a half page (8.5 × 5.5 in) or a quarter page (4.25 × 5.5 in) of the printed book. Keep it
                PG-rated, and check the print specifications on the submission form before you upload.
            </p>
        </section>
    </div>
</x-layouts.app>
