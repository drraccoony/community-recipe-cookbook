<?php

namespace App\Http\Requests;

use App\Cookbook\SubmissionDeadline;
use App\Enums\Course;
use App\Enums\DietaryLabel;
use App\Enums\SubmissionStatus;
use App\Models\Recipe;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validates a recipe save. Saving a draft only needs a name; submitting
 * for the cookbook requires the full recipe plus publishing consent.
 */
class SaveRecipeRequest extends FormRequest
{
    public const ACTION_DRAFT = 'draft';

    public const ACTION_SUBMIT = 'submit';

    /**
     * Recipes are locked once submitted, unless the cookbook team asks for changes.
     */
    public function authorize(): bool
    {
        $recipe = $this->route('recipe');

        return ! ($recipe instanceof Recipe && ! $recipe->isEditableBySubmitter());
    }

    /**
     * Drop blank ingredient and step rows so empty boxes are not saved.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'ingredients' => $this->withoutBlankEntries($this->input('ingredients')),
            'steps' => $this->withoutBlankEntries($this->input('steps')),
            'dietary_labels' => $this->input('dietary_labels', []),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isSubmitting = $this->isSubmitting();

        return [
            'action' => ['required', Rule::in([self::ACTION_DRAFT, self::ACTION_SUBMIT])],
            'name' => ['required', 'string', 'max:150'],
            'course' => [$isSubmitting ? 'required' : 'nullable', Rule::enum(Course::class)],
            'description' => ['nullable', 'string', 'max:2000'],
            'servings' => ['nullable', 'string', 'max:50'],
            'ingredients' => [$isSubmitting ? 'required' : 'present', 'array', 'max:100'],
            'ingredients.*' => ['string', 'max:255'],
            'steps' => [$isSubmitting ? 'required' : 'present', 'array', 'max:100'],
            'steps.*' => ['string', 'max:5000'],
            'dietary_labels' => ['present', 'array'],
            'dietary_labels.*' => ['distinct', Rule::enum(DietaryLabel::class)],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
            'remove_image' => ['nullable', 'boolean'],
            'submitter_name' => [$isSubmitting ? 'required' : 'nullable', 'string', 'max:100'],
            'submitter_email' => [$isSubmitting ? 'required' : 'nullable', 'string', 'email', 'max:255'],
            'publishing_consent' => $isSubmitting ? ['accepted'] : ['nullable'],
        ];
    }

    /**
     * Enforce the submission cutoff. After it passes, new recipes can't be started and
     * drafts can't be submitted, but recipes sent back for changes can be resubmitted.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $deadline = app(SubmissionDeadline::class);

                if (! $deadline->hasPassed()) {
                    return;
                }

                $recipe = $this->route('recipe');
                $isNewRecipe = ! $recipe instanceof Recipe;
                $isResubmittingRequestedChanges = ! $isNewRecipe && $recipe->status === SubmissionStatus::ChangesRequested;

                if ($isNewRecipe || ($this->isSubmitting() && ! $isResubmittingRequestedChanges)) {
                    $validator->errors()->add(
                        'action',
                        'Recipe submissions closed '.$deadline->cutoff()->toDisplayString().'.',
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'course.required' => 'Choose a course before submitting.',
            'ingredients.required' => 'Add at least one ingredient before submitting.',
            'steps.required' => 'Add at least one direction step before submitting.',
            'image.max' => 'The photo must be 15 MB or smaller.',
            'publishing_consent.accepted' => 'Please grant permission to use this recipe in the cookbook before submitting.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'recipe name',
            'ingredients.*' => 'ingredient',
            'steps.*' => 'step',
            'dietary_labels.*' => 'diet label',
            'submitter_name' => 'credit name',
            'submitter_email' => 'email address',
        ];
    }

    public function isSubmitting(): bool
    {
        return $this->input('action') === self::ACTION_SUBMIT;
    }

    /**
     * @return list<mixed>
     */
    private function withoutBlankEntries(mixed $entries): array
    {
        if (! is_array($entries)) {
            return [];
        }

        $entries = array_map(fn (mixed $entry): mixed => is_string($entry) ? trim($entry) : $entry, $entries);

        return array_values(array_filter($entries, fn (mixed $entry): bool => $entry !== '' && $entry !== null));
    }
}
