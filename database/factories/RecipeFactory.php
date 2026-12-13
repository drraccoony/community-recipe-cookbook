<?php

namespace Database\Factories;

use App\Enums\Course;
use App\Enums\SubmissionStatus;
use App\Models\Recipe;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Recipe>
 */
class RecipeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'status' => SubmissionStatus::Draft,
            'name' => fake()->words(3, true),
            'course' => fake()->randomElement(Course::cases()),
            'description' => fake()->sentence(),
            'servings' => (string) fake()->numberBetween(2, 8),
            'ingredients' => fake()->sentences(4),
            'steps' => fake()->paragraphs(3),
            'submitter_name' => fake()->firstName(),
            'submitter_email' => fake()->safeEmail(),
        ];
    }

    /**
     * Indicate that the recipe was approved for the cookbook.
     */
    public function approved(): static
    {
        return $this->submitted()->state(fn (array $attributes) => [
            'status' => SubmissionStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }

    /**
     * Indicate that the recipe has been submitted for review.
     */
    public function submitted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SubmissionStatus::Submitted,
            'submitted_at' => now(),
            'publishing_consent_at' => now(),
        ]);
    }
}
