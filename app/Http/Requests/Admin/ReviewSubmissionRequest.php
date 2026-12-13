<?php

namespace App\Http\Requests\Admin;

use App\Enums\SubmissionStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewSubmissionRequest extends FormRequest
{
    /**
     * Review decisions an admin can make, mapped to the resulting submission status.
     *
     * @var array<string, SubmissionStatus>
     */
    public const DECISIONS = [
        'approve' => SubmissionStatus::Approved,
        'reject' => SubmissionStatus::Rejected,
        'request_changes' => SubmissionStatus::ChangesRequested,
    ];

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(array_keys(self::DECISIONS))],
            'note' => ['nullable', 'required_if:decision,request_changes', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.required_if' => 'Explain what needs to change so the submitter knows what to fix.',
        ];
    }

    public function resultingStatus(): SubmissionStatus
    {
        return self::DECISIONS[$this->validated('decision')];
    }
}
