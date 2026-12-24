{{-- Shared recipe form for creating and editing drafts. Expects: $recipe (App\Models\Recipe) --}}
@php
    $ingredients = old('ingredients', $recipe->ingredients ?? []);
    $steps = old('steps', $recipe->steps ?? []);
    $ingredients = $ingredients === [] ? ['', '', ''] : $ingredients;
    $steps = $steps === [] ? [''] : $steps;
    $submissionDeadline = app(\App\Cookbook\SubmissionDeadline::class);
    $canSubmit = ! $submissionDeadline->hasPassed() || $recipe->status === \App\Enums\SubmissionStatus::ChangesRequested;
    $selectedDietaryLabels = old('dietary_labels', $recipe->dietary_labels->map->value->all());
@endphp

<form
    method="POST"
    action="{{ $recipe->exists ? route('recipes.update', $recipe) : route('recipes.store') }}"
    enctype="multipart/form-data"
    class="flex flex-col gap-8"
    data-recipe-form
>
    @csrf
    @if ($recipe->exists)
        @method('PUT')
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-lg border-2 border-danger bg-surface p-4">
            <p class="font-bold text-danger">Please fix the highlighted fields below.</p>
        </div>
    @endif

    {{-- The basics --}}
    <section class="card flex flex-col gap-6" aria-labelledby="basics-heading">
        <h2 id="basics-heading" class="text-2xl">Recipe</h2>

        <div>
            <label for="name" class="field-label">Recipe name</label>
            <input id="name" type="text" name="name" value="{{ old('name', $recipe->name) }}" required maxlength="150" class="field-input" @error('name') aria-invalid="true" @enderror>
            @error('name') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="description" class="field-label">Description <span class="font-normal text-ink-muted">(optional)</span></label>
            <p id="description-hint" class="field-hint mb-2">Appears under the title in the cookbook.</p>
            <textarea id="description" name="description" rows="4" maxlength="2000" class="field-input resize-y" aria-describedby="description-hint">{{ old('description', $recipe->description) }}</textarea>
            @error('description') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <label for="course" class="field-label">Course</label>
            <select id="course" name="course" class="field-input" @error('course') aria-invalid="true" @enderror>
                <option value="">Choose a course</option>
                @foreach (\App\Enums\Course::cases() as $course)
                    <option value="{{ $course->value }}" @selected(old('course', $recipe->course?->value) === $course->value)>{{ $course->label() }}</option>
                @endforeach
            </select>
            @error('course') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="servings" class="field-label">Serves <span class="font-normal text-ink-muted">(optional)</span></label>
            <div class="flex items-center gap-2">
                <span class="font-bold text-ink-muted" aria-hidden="true">Serves</span>
                <input id="servings" type="text" name="servings" value="{{ old('servings', $recipe->servings) }}" maxlength="50" placeholder="4–6" class="field-input">
            </div>
            @error('servings') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        </div>
    </section>

    {{-- Ingredients --}}
    <section class="card flex flex-col gap-4" aria-labelledby="ingredients-heading" data-repeater data-repeater-noun="Ingredient">
        <div>
            <h2 id="ingredients-heading" class="text-2xl">Ingredients</h2>
            <p class="field-hint mt-1">One ingredient per line, including the amount. Press Enter to add another line.</p>
        </div>
        @error('ingredients') <p class="field-error">{{ $message }}</p> @enderror

        <ol class="flex flex-col gap-2" data-repeater-list>
            @foreach ($ingredients as $index => $ingredient)
                <x-recipe.ingredient-row :value="$ingredient" :error="$errors->first('ingredients.'.$index)" />
            @endforeach
        </ol>
        <template data-repeater-template>
            <x-recipe.ingredient-row />
        </template>

        <div>
            <button type="button" class="btn-secondary" data-repeater-add>
                Add ingredient
            </button>
        </div>
    </section>

    {{-- Directions --}}
    <section class="card flex flex-col gap-4" aria-labelledby="steps-heading" data-repeater data-repeater-noun="Step">
        <div>
            <h2 id="steps-heading" class="text-2xl">Directions</h2>
            <p class="field-hint mt-1">One step per box. Use the arrows to change the order.</p>
        </div>
        @error('steps') <p class="field-error">{{ $message }}</p> @enderror

        <ol class="flex flex-col gap-3" data-repeater-list>
            @foreach ($steps as $index => $step)
                <x-recipe.step-row :value="$step" :error="$errors->first('steps.'.$index)" />
            @endforeach
        </ol>
        <template data-repeater-template>
            <x-recipe.step-row />
        </template>

        <div>
            <button type="button" class="btn-secondary" data-repeater-add>
                Add step
            </button>
        </div>
    </section>

    {{-- Diet labels --}}
    <fieldset class="card flex flex-col gap-4" aria-describedby="diet-hint">
        <legend class="sr-only">Diet labels</legend>
        <div>
            <h2 class="text-2xl" aria-hidden="true">Diet labels</h2>
            <p id="diet-hint" class="field-hint mt-1">Optional. Check every label that applies to the recipe as written.</p>
        </div>
        @error('dietary_labels') <p class="field-error">{{ $message }}</p> @enderror
        @error('dietary_labels.*') <p class="field-error">{{ $message }}</p> @enderror

        <div class="grid gap-x-6 gap-y-3 sm:grid-cols-2">
            @foreach (\App\Enums\DietaryLabel::cases() as $dietaryLabel)
                <label class="flex items-start gap-3">
                    <input
                        type="checkbox"
                        name="dietary_labels[]"
                        value="{{ $dietaryLabel->value }}"
                        @checked(in_array($dietaryLabel->value, $selectedDietaryLabels, true))
                        class="mt-1 size-5 shrink-0 accent-brand"
                    >
                    <span>
                        <span class="font-bold">{{ $dietaryLabel->label() }}</span>
                        <span class="block text-[15px] text-ink-muted">{{ $dietaryLabel->description() }}</span>
                    </span>
                </label>
            @endforeach
        </div>

        <p class="field-hint border-t border-rule pt-3">
            Labels are provided by the person submitting the recipe. Anyone with an allergy should still check ingredient packaging.
        </p>
    </fieldset>

    {{-- Photo --}}
    <section class="card flex flex-col gap-4" aria-labelledby="photo-heading">
        <div>
            <h2 id="photo-heading" class="text-2xl">Photo</h2>
            <p id="photo-hint" class="field-hint mt-1">Optional. A photo of the finished dish as JPG, PNG or WebP, up to 15 MB. Higher resolution prints better.</p>
        </div>

        <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
            <div class="aspect-[4/3] w-full max-w-xs overflow-hidden rounded-lg border-2 border-dashed border-rule bg-soft">
                <img
                    src="{{ $recipe->imageUrl() ?? '' }}"
                    alt="Preview of your dish"
                    data-image-preview
                    @class(['size-full object-cover', 'hidden' => ! $recipe->imageUrl()])
                >
                <div data-image-placeholder @class(['grid size-full place-items-center p-4 text-center text-ink-muted', 'hidden' => $recipe->imageUrl()])>
                    No photo yet
                </div>
            </div>
            <div class="flex flex-col gap-3">
                <label for="image" class="field-label">{{ $recipe->image_path ? 'Replace photo' : 'Choose a photo' }}</label>
                <input
                    id="image"
                    type="file"
                    name="image"
                    accept="image/jpeg,image/png,image/webp"
                    aria-describedby="photo-hint"
                    data-image-input
                    class="block w-full text-ink file:mr-3 file:cursor-pointer file:rounded-[5px] file:border-2 file:border-brand file:bg-transparent file:px-4 file:py-2 file:font-bold file:text-brand-ink hover:file:bg-tint"
                >
                @error('image') <p class="field-error">{{ $message }}</p> @enderror
                @if ($recipe->image_path)
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="remove_image" value="1" class="size-5 accent-danger">
                        <span>Remove the current photo</span>
                    </label>
                @endif
            </div>
        </div>
    </section>

    {{-- Credit --}}
    <section class="card flex flex-col gap-6" aria-labelledby="credit-heading">
        <div>
            <h2 id="credit-heading" class="text-2xl">Credit and contact</h2>
            <p class="field-hint mt-1">Required to submit. You can leave these blank while saving a draft.</p>
        </div>
        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <label for="submitter_name" class="field-label">Credit name</label>
                <p id="submitter-name-hint" class="field-hint mb-2">The name printed with your recipe. Change it if you'd like a different credit.</p>
                <input id="submitter_name" type="text" name="submitter_name" value="{{ old('submitter_name', $recipe->submitter_name) }}" maxlength="100" autocomplete="nickname" aria-describedby="submitter-name-hint" class="field-input">
                @error('submitter_name') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="submitter_email" class="field-label">Email address</label>
                <p id="submitter-email-hint" class="field-hint mb-2">Only used by the cookbook team to contact you. Not printed.</p>
                <input id="submitter_email" type="email" name="submitter_email" value="{{ old('submitter_email', $recipe->submitter_email) }}" maxlength="255" autocomplete="email" aria-describedby="submitter-email-hint" class="field-input">
                @error('submitter_email') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    {{-- Consent + actions --}}
    <section class="card flex flex-col gap-6" aria-labelledby="submit-heading">
        <h2 id="submit-heading" class="text-2xl">Permission</h2>

        <div>
            <label class="flex items-start gap-3">
                <input
                    type="checkbox"
                    name="publishing_consent"
                    value="1"
                    @checked(old('publishing_consent'))
                    class="mt-1 size-5 shrink-0 accent-brand"
                    @error('publishing_consent') aria-invalid="true" @enderror
                >
                <span>I allow Minnesota Furs to use the entirety of the content of this recipe for commercial and print purposes to fundraise a community cookbook.</span>
            </label>
            @error('publishing_consent') <p class="field-error ml-8">{{ $message }}</p> @enderror
        </div>

        @error('action') <p class="field-error">{{ $message }}</p> @enderror

        @if (! $canSubmit)
            <p class="rounded-[5px] bg-notice px-3 py-2 text-notice-ink">
                Recipe submissions closed {{ $submissionDeadline->cutoff()->toDisplayString() }}. You can still save changes to this draft, but it can't be submitted.
            </p>
        @elseif ($submissionDeadline->cutoff() && $recipe->status !== \App\Enums\SubmissionStatus::ChangesRequested)
            <p class="font-bold">Submissions close {{ $submissionDeadline->cutoff()->toDisplayString() }}.</p>
        @endif

        <div class="flex flex-col gap-3 border-t border-rule pt-6 sm:flex-row sm:items-center sm:justify-between">
            <p class="field-hint max-w-md">
                Saving a draft keeps your work without sending it. Submitting sends it to the cookbook team, and you won't be able to edit it afterwards.
            </p>
            <div class="flex flex-wrap gap-3">
                <button type="submit" name="action" value="draft" class="btn-secondary" formnovalidate>Save draft</button>
                @if ($canSubmit)
                    <button type="submit" name="action" value="submit" class="btn-primary">Submit recipe</button>
                @endif
            </div>
        </div>
    </section>
</form>
