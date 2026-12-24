<x-layouts.app title="Log in">
    <div class="mx-auto flex max-w-md flex-col gap-6 px-4 py-12 sm:px-6">
        <h1 class="text-3xl font-extrabold">Log in</h1>

        @error('sso') <p role="alert" class="field-error">{{ $message }}</p> @enderror

        @if ($isSsoEnabled)
            <p>Use your mnfurs.org account to submit recipes and artwork, and to see what you've already sent in.</p>
            <a href="{{ route('login.mnfurs') }}" class="btn-primary">Log in with mnfurs.org</a>
        @else
            <p>Log in is not available right now. Please try again later.</p>
        @endif
    </div>
</x-layouts.app>
