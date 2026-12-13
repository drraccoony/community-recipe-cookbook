<x-layouts.app title="Submit a recipe">
    <div class="mx-auto flex max-w-3xl flex-col gap-8 px-4 py-10 sm:px-6">
        <header class="flex flex-col gap-3">
            <h1 class="text-4xl font-extrabold">Submit a recipe</h1>
            <p class="text-lg text-ink-muted">
                Save a draft at any point and come back to it. Submit when it is finished.
            </p>
        </header>

        @include('recipes.partials.form', ['recipe' => $recipe])
    </div>
</x-layouts.app>
