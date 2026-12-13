<?php

namespace App\Http\Requests\Admin;

use App\Cookbook\FrontMatter;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Date;

class UpdateSettingsRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'submissions_cutoff_at' => ['nullable', 'date_format:Y-m-d\TH:i,Y-m-d\TH:i:s'],
            'edition' => ['nullable', 'string', 'max:100'],
            'isbn' => ['nullable', 'string', 'max:20', 'regex:/^[0-9Xx\- ]+$/'],
            'copyright_notes' => ['nullable', 'string', 'max:2000'],
            'disclaimer' => ['nullable', 'string', 'max:3000'],
            'welcome_letter' => ['nullable', 'string', 'max:10000'],
            'welcome_signature' => ['nullable', 'string', 'max:150'],
            'about' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'submissions_cutoff_at' => 'submission cutoff',
            'isbn' => 'ISBN',
            'copyright_notes' => 'additional copyright notes',
            'welcome_signature' => 'signature',
            'about' => 'About Minnesota Furs',
        ];
    }

    /**
     * The front matter fields, ready to save.
     *
     * @return array<string, string|null>
     */
    public function frontMatter(): array
    {
        return $this->safe()->only(array_keys(FrontMatter::DEFAULTS));
    }

    /**
     * The cutoff as entered, interpreted in the display timezone and converted to UTC.
     */
    public function submissionsCutoff(): ?CarbonInterface
    {
        $value = $this->validated('submissions_cutoff_at');

        return $value ? Date::parse($value, config('cookbook.display_timezone'))->utc() : null;
    }
}
