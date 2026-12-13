<?php

namespace App\Models;

use App\Enums\Course;
use App\Enums\DietaryLabel;
use App\Enums\SubmissionStatus;
use App\Models\Concerns\HasSubmissionReview;
use Database\Factories\RecipeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * A community cookbook recipe. Anyone holding the secret edit token may
 * keep editing it while it is a draft; submitting it locks it for review.
 */
#[Fillable(['name', 'course', 'description', 'servings', 'ingredients', 'steps', 'dietary_labels', 'submitter_name', 'submitter_email'])]
#[Hidden(['edit_token', 'submitter_email'])]
class Recipe extends Model
{
    /** @use HasFactory<RecipeFactory> */
    use HasFactory, HasSubmissionReview;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'ingredients' => '[]',
        'steps' => '[]',
        'dietary_labels' => '[]',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'status' => SubmissionStatus::class,
            'course' => Course::class,
            'ingredients' => 'array',
            'steps' => 'array',
            'dietary_labels' => AsEnumCollection::of(DietaryLabel::class),
            'publishing_consent_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }
}
