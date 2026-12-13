<?php

namespace Database\Factories;

use App\Enums\ArtworkSize;
use App\Enums\SubmissionStatus;
use App\Models\Artwork;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Artwork>
 */
class ArtworkFactory extends Factory
{
    /**
     * Define the model's default state: a draft with a print-ready half-page file.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $size = ArtworkSize::HalfPage;

        return [
            'title' => fake()->words(3, true),
            'size' => $size,
            'notes' => null,
            'file_path' => 'artwork/'.fake()->uuid().'.png',
            'original_filename' => 'my-art.png',
            'width_pixels' => $size->requiredWidthPixels(),
            'height_pixels' => $size->requiredHeightPixels(),
            'artist_name' => fake()->firstName(),
            'submitter_email' => fake()->safeEmail(),
        ];
    }

    public function submitted(): static
    {
        return $this->state(fn (): array => [
            'status' => SubmissionStatus::Submitted,
            'submitted_at' => now(),
            'publishing_consent_at' => now(),
        ]);
    }

    public function changesRequested(string $note = 'Please move the text away from the edge.'): static
    {
        return $this->submitted()->state(fn (): array => [
            'status' => SubmissionStatus::ChangesRequested,
            'review_note' => $note,
            'reviewed_at' => now(),
        ]);
    }

    public function approved(): static
    {
        return $this->submitted()->state(fn (): array => [
            'status' => SubmissionStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }
}
