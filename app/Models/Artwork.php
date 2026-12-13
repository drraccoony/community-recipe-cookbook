<?php

namespace App\Models;

use App\Enums\ArtworkSize;
use App\Enums\SubmissionStatus;
use App\Models\Concerns\HasSubmissionReview;
use Database\Factories\ArtworkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A piece of artwork (or an ad) submitted for a half or quarter page of the cookbook.
 * The print file is kept on the private default disk and served through the app.
 */
#[Fillable(['title', 'size', 'notes', 'artist_name', 'submitter_email'])]
#[Hidden(['edit_token', 'submitter_email', 'file_path'])]
class Artwork extends Model
{
    /** @use HasFactory<ArtworkFactory> */
    use HasFactory, HasSubmissionReview;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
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
            'size' => ArtworkSize::class,
            'width_pixels' => 'integer',
            'height_pixels' => 'integer',
            'publishing_consent_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function hasFile(): bool
    {
        return $this->file_path !== null;
    }

    /**
     * Whether the uploaded file meets the print requirements of the chosen size.
     */
    public function isPrintReady(): bool
    {
        return $this->hasFile()
            && $this->size !== null
            && $this->size->fits((int) $this->width_pixels, (int) $this->height_pixels);
    }

    /**
     * For example "2625 × 1725 px".
     */
    public function pixelDescription(): ?string
    {
        return $this->hasFile() ? $this->width_pixels.' × '.$this->height_pixels.' px' : null;
    }
}
