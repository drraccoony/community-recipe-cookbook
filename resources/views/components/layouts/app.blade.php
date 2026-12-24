@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>{{ $title ? $title.' · ' : '' }}MNFurs Community Cookbook</title>
        <link rel="icon" href="{{ asset('images/mnfurs-logo.svg') }}" type="image/svg+xml">
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col">
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded-[5px] focus:bg-surface focus:px-4 focus:py-2 focus:font-bold">
            Skip to content
        </a>

        <header class="sticky top-0 z-20 bg-hdr text-hdr-ink">
            <div class="mx-auto flex min-h-16 max-w-6xl flex-wrap items-center gap-x-[18px] gap-y-1 px-4 sm:px-6">
                <a href="{{ route('home') }}" class="group relative flex min-h-16 shrink-0 items-center pl-[66px] font-display text-xl font-extrabold text-hdr-ink no-underline sm:pl-[104px]">
                    <img
                        src="{{ asset('images/mnfurs-logo.svg') }}"
                        width="92"
                        height="92"
                        alt=""
                        class="absolute top-1.5 left-0 z-10 size-[66px] -rotate-8 transition-transform duration-200 [filter:drop-shadow(0_0_1.5px_#fff)_drop-shadow(0_0_1.5px_#fff)_drop-shadow(0_5px_8px_rgba(0,0,0,.35))] group-hover:-rotate-2 motion-reduce:transition-none sm:top-2 sm:size-[92px]"
                    >
                    <span class="max-sm:sr-only">Minnesota Furs <span class="font-bold text-hdr-ink/85">Cookbook</span></span>
                </a>

                <nav class="flex flex-1 flex-wrap gap-1" aria-label="Cookbook">
                    @php
                        $navItems = [
                            ['label' => 'Home', 'route' => 'home', 'active' => request()->routeIs('home')],
                            ['label' => 'Submit a recipe', 'route' => 'recipes.create', 'active' => request()->routeIs('recipes.create')],
                            ['label' => 'Submit artwork', 'route' => 'artwork.create', 'active' => request()->routeIs('artwork.create')],
                            ['label' => 'My submissions', 'route' => 'submissions.index', 'active' => request()->routeIs('submissions.index', 'recipes.edit', 'recipes.show', 'artwork.edit', 'artwork.show')],
                        ];
                    @endphp
                    @foreach ($navItems as $item)
                        <a
                            href="{{ route($item['route']) }}"
                            @class([
                                'rounded-[4px] px-2.5 py-2 text-base font-bold text-hdr-ink no-underline hover:bg-white/15 focus-visible:bg-white/15',
                                'bg-white/15' => $item['active'],
                            ])
                            @if ($item['active']) aria-current="page" @endif
                        >{{ $item['label'] }}</a>
                    @endforeach
                    @can('access-admin')
                        <details class="group relative" data-dropdown>
                            <summary
                                @class([
                                    'flex cursor-pointer list-none items-center gap-1 rounded-[4px] px-2.5 py-2 text-base font-bold text-hdr-ink select-none hover:bg-white/15 group-open:bg-white/15 [&::-webkit-details-marker]:hidden',
                                    'bg-white/15' => request()->routeIs('admin.*'),
                                ])
                            >
                                Admin
                                <svg viewBox="0 0 20 20" fill="currentColor" class="size-4 transition-transform group-open:rotate-180" aria-hidden="true"><path fill-rule="evenodd" d="M10 14a1 1 0 0 1-.7-.3l-4-4a1 1 0 1 1 1.4-1.4l3.3 3.3 3.3-3.3a1 1 0 1 1 1.4 1.4l-4 4a1 1 0 0 1-.7.3Z" clip-rule="evenodd"/></svg>
                            </summary>
                            <div class="absolute left-0 z-30 mt-1 flex w-56 flex-col rounded-[6px] border border-rule bg-surface py-1 text-ink shadow-lg">
                                @foreach ([['label' => 'Review recipes', 'route' => 'admin.recipes.index', 'active' => request()->routeIs('admin.recipes.*')], ['label' => 'Review artwork', 'route' => 'admin.artwork.index', 'active' => request()->routeIs('admin.artwork.*')], ['label' => 'Book preview', 'route' => 'admin.book.show', 'active' => request()->routeIs('admin.book.*')], ['label' => 'Settings', 'route' => 'admin.settings.edit', 'active' => request()->routeIs('admin.settings.*')]] as $item)
                                    <a
                                        href="{{ route($item['route']) }}"
                                        @class([
                                            'px-3 py-2 text-ink no-underline hover:bg-soft focus-visible:bg-soft',
                                            'font-bold' => $item['active'],
                                        ])
                                        @if ($item['active']) aria-current="page" @endif
                                    >{{ $item['label'] }}</a>
                                @endforeach
                            </div>
                        </details>
                    @endcan
                </nav>

                @auth
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="cursor-pointer rounded-[4px] px-2.5 py-2 text-base font-bold text-hdr-ink hover:bg-white/15 focus-visible:bg-white/15">Log out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="rounded-[4px] px-2.5 py-2 text-base font-bold text-hdr-ink no-underline hover:bg-white/15 focus-visible:bg-white/15">Log in</a>
                @endauth

                <a href="https://www.mnfurs.org" class="ml-auto rounded-[5px] border-2 border-white bg-white px-3 py-1.5 text-[15px] font-bold text-[#005c37] no-underline hover:bg-white/90">
                    mnfurs.org
                </a>
            </div>
        </header>

        <main id="main" class="flex-1">
            @if (session('status'))
                <div class="border-b border-rule bg-tint">
                    <p role="status" class="mx-auto max-w-6xl px-4 py-3 pl-[86px] font-bold text-brand-ink sm:pr-6 sm:pl-[128px]">
                        {{ session('status') }}
                    </p>
                </div>
            @endif

            {{ $slot }}
        </main>

        <footer class="mt-16 border-t border-rule bg-soft">
            <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-8 text-[15px] text-ink-muted sm:px-6">
                <p>&copy; 2001&ndash;{{ now()->year }} Minnesota Furs, a 501(c)(3) Minnesota nonprofit.</p>
            </div>
        </footer>
    </body>
</html>
