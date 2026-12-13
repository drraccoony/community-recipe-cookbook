<x-layouts.app title="Submissions closed">
    <div class="mx-auto flex max-w-3xl flex-col gap-4 px-4 py-12 sm:px-6">
        <h1 class="text-4xl font-extrabold">Submissions are closed</h1>
        <p class="text-lg">
            {{ $noun }} submissions for the cookbook closed {{ $cutoff->toDisplayString() }}. Thank you to everyone who contributed!
        </p>
        <p>
            If the cookbook team asked you to make changes, you can still open your submission from
            <a href="{{ route('submissions.index') }}" class="text-link">My submissions</a> or your private link and resubmit it.
        </p>
    </div>
</x-layouts.app>
