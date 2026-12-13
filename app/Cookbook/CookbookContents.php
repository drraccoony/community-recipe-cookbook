<?php

namespace App\Cookbook;

use App\Enums\Course;
use App\Enums\SubmissionStatus;
use App\Models\Recipe;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Gathers approved recipes into the chapters of the cookbook.
 */
class CookbookContents
{
    /** @var Collection<int, Recipe>|null */
    private ?Collection $approvedRecipes = null;

    /**
     * Chapters in course order, alphabetical within each. Recipes with no course
     * (only possible for older submissions) go in a final "More recipes" chapter.
     *
     * @return Collection<int, array{slug: string, title: string, recipes: Collection<int, Recipe>}>
     */
    public function chapters(): Collection
    {
        $byCourse = $this->approvedRecipes()->groupBy(fn (Recipe $recipe): string => $recipe->course->value ?? 'other');

        $chapters = collect(Course::cases())->map(fn (Course $course): array => [
            'slug' => $course->value,
            'title' => $course->chapterTitle(),
            'recipes' => $byCourse->get($course->value, collect())->values(),
        ]);

        $chapters->push([
            'slug' => 'other',
            'title' => 'More recipes',
            'recipes' => $byCourse->get('other', collect())->values(),
        ]);

        return $chapters->filter(fn (array $chapter): bool => $chapter['recipes']->isNotEmpty())->values();
    }

    /**
     * Unique contributor credit names, alphabetical.
     *
     * @return Collection<int, string>
     */
    public function contributors(): Collection
    {
        return $this->approvedRecipes()
            ->pluck('submitter_name')
            ->filter()
            ->unique(fn (string $name): string => mb_strtolower($name))
            ->sortBy(fn (string $name): string => mb_strtolower($name))
            ->values();
    }

    public function recipeCount(): int
    {
        return $this->approvedRecipes()->count();
    }

    /**
     * @return Collection<int, Recipe>
     */
    public function approvedRecipes(): Collection
    {
        return $this->approvedRecipes ??= Recipe::query()
            ->where('status', SubmissionStatus::Approved)
            ->orderByRaw('lower(name)')
            ->get();
    }

    /**
     * Absolute local path to a recipe's photo, if it has one that still exists. mPDF and
     * the EPUB writer need real files, so photos kept in object storage (as on Laravel
     * Cloud) are copied to a local cache first; their stored names are unique, so a
     * cached copy never goes stale.
     */
    public function imagePath(Recipe $recipe): ?string
    {
        if (! $recipe->image_path) {
            return null;
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($recipe->image_path)) {
            return null;
        }

        if (config('filesystems.disks.public.driver') === 'local') {
            return $disk->path($recipe->image_path);
        }

        $localPath = storage_path('framework/cache/book-images/'.sha1($recipe->image_path).'.'.pathinfo($recipe->image_path, PATHINFO_EXTENSION));

        if (! is_file($localPath)) {
            File::ensureDirectoryExists(dirname($localPath));
            File::put($localPath, $disk->get($recipe->image_path));
        }

        return $localPath;
    }
}
