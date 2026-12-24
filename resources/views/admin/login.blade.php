<x-layouts.app title="Admin log in">
    <div class="mx-auto flex max-w-md flex-col gap-6 px-4 py-12 sm:px-6">
        <h1 class="text-3xl font-extrabold">Cookbook admin</h1>

        @error('sso') <p role="alert" class="field-error">{{ $message }}</p> @enderror

        @if ($isSsoEnabled)
            <a href="{{ route('admin.sso.redirect') }}" class="btn-primary">Log in with mnfurs.org</a>
            <p class="text-center text-ink-muted">or use a cookbook password</p>
        @endif

        <form method="POST" action="{{ route('admin.login.store') }}" class="card flex flex-col gap-5">
            @csrf
            <div>
                <label for="email" class="field-label">Email address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="field-input" @error('email') aria-invalid="true" @enderror>
                @error('email') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="field-label">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password" class="field-input">
                @error('password') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2">
                <input type="checkbox" name="remember" value="1" class="size-5 accent-brand">
                <span>Keep me logged in</span>
            </label>
            <button type="submit" class="btn-primary">Log in</button>
        </form>
    </div>
</x-layouts.app>
