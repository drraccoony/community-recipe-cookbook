<?php

namespace App\Http\Requests;

use App\Cookbook\SubmissionDeadline;
use App\Enums\ArtworkSize;
use App\Enums\SubmissionStatus;
use App\Models\Artwork;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validates an artwork save. A draft only needs a title; submitting needs a print-ready
 * file for the chosen size, credit and contact details, and both confirmations.
 */
class SaveArtworkRequest extends FormRequest
{
    public const ACTION_DRAFT = 'draft';

    public const ACTION_SUBMIT = 'submit';

    public const MAX_FILE_KILOBYTES = 30720;

    /**
     * Artwork is locked once submitted, unless the cookbook team asks for changes.
     */
    public function authorize(): bool
    {
        $artwork = $this->artwork();

        return ! ($artwork && ! $artwork->isEditableBySubmitter());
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
            'title' => ['required', 'string', 'max:150'],
            'size' => [$isSubmitting ? 'required' : 'nullable', Rule::enum(ArtworkSize::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'artwork_file' => [
                Rule::requiredIf($isSubmitting && ! $this->artwork()?->hasFile()),
                'nullable',
                'file',
                'mimes:jpg,jpeg,png',
                'max:'.self::MAX_FILE_KILOBYTES,
            ],
            'artist_name' => [$isSubmitting ? 'required' : 'nullable', 'string', 'max:100'],
            'submitter_email' => [$isSubmitting ? 'required' : 'nullable', 'string', 'email', 'max:255'],
            'publishing_consent' => $isSubmitting ? ['accepted'] : ['nullable'],
            'rights_confirmation' => $isSubmitting ? ['accepted'] : ['nullable'],
        ];
    }

    /**
     * Check the file against the chosen print size, and enforce the submission cutoff.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['artwork_file', 'size'])) {
                    return;
                }

                $size = ArtworkSize::tryFrom((string) $this->input('size'));
                $dimensions = $this->uploadedDimensions();

                if ($this->hasFile('artwork_file') && $dimensions === null) {
                    $validator->errors()->add('artwork_file', "We couldn't read this image. Export it again as a PNG or JPG.");

                    return;
                }

                if ($dimensions === null && $this->isSubmitting() && $this->artwork()?->hasFile()) {
                    $dimensions = [(int) $this->artwork()->width_pixels, (int) $this->artwork()->height_pixels];
                }

                if ($size === null || $dimensions === null) {
                    return;
                }

                [$width, $height] = $dimensions;

                if (! $size->fits($width, $height)) {
                    $validator->errors()->add('artwork_file', sprintf(
                        'This file is %d × %d px. A %s needs %s (%s with bleed at %d dpi). Upload a file at that size or larger in the same proportions, or choose the other size.',
                        $width,
                        $height,
                        strtolower($size->label()),
                        $size->pixelDescription(),
                        $size->canvasDescription(),
                        ArtworkSize::PRINT_DPI,
                    ));
                }
            },
            function (Validator $validator): void {
                $deadline = app(SubmissionDeadline::class);

                if (! $deadline->hasPassed()) {
                    return;
                }

                $artwork = $this->artwork();
                $isResubmittingRequestedChanges = $artwork?->status === SubmissionStatus::ChangesRequested;

                if ($artwork === null || ($this->isSubmitting() && ! $isResubmittingRequestedChanges)) {
                    $validator->errors()->add(
                        'action',
                        'Artwork submissions closed '.$deadline->cutoff()->toDisplayString().'.',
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
            'size.required' => 'Choose a print size before submitting.',
            'artwork_file.required' => 'Upload your artwork file before submitting.',
            'artwork_file.mimes' => 'Upload the artwork as a PNG or JPG file.',
            'artwork_file.max' => 'The artwork file must be 30 MB or smaller.',
            'publishing_consent.accepted' => 'Please grant permission to use this artwork in the cookbook before submitting.',
            'rights_confirmation.accepted' => 'Please confirm the artwork is yours to submit and follows the guidelines.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'size' => 'print size',
            'artwork_file' => 'artwork file',
            'artist_name' => 'credit name',
            'submitter_email' => 'email address',
        ];
    }

    public function isSubmitting(): bool
    {
        return $this->input('action') === self::ACTION_SUBMIT;
    }

    /**
     * Pixel dimensions of the uploaded file, if one was uploaded and is a readable image.
     *
     * @return array{0: int, 1: int}|null
     */
    public function uploadedDimensions(): ?array
    {
        $file = $this->file('artwork_file');

        if (! $file instanceof UploadedFile || ! $file->isValid()) {
            return null;
        }

        $info = @getimagesize($file->getRealPath());

        return $info === false ? null : [$info[0], $info[1]];
    }

    private function artwork(): ?Artwork
    {
        $artwork = $this->route('artwork');

        return $artwork instanceof Artwork ? $artwork : null;
    }
}
