<?php

namespace App\Http\Controllers;

use App\Cookbook\SubmissionBookmarks;
use App\Cookbook\SubmissionDeadline;
use App\Http\Requests\SaveRecipeRequest;
use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class RecipeController extends Controller
{
    public function create(SubmissionDeadline $deadline): View
    {
        if ($deadline->hasPassed()) {
            return view('submissions.closed', ['cutoff' => $deadline->cutoff(), 'noun' => 'Recipe']);
        }

        return view('recipes.create', ['recipe' => new Recipe]);
    }

    public function store(SaveRecipeRequest $request, SubmissionBookmarks $bookmarks): RedirectResponse
    {
        $recipe = $this->persist(new Recipe, $request);

        $bookmarks->add(SubmissionBookmarks::RECIPES_COOKIE, $recipe->edit_token);

        return $this->redirectAfterSave($recipe);
    }

    public function show(Recipe $recipe): View
    {
        return view('recipes.show', ['recipe' => $recipe]);
    }

    public function edit(Recipe $recipe): View|RedirectResponse
    {
        if (! $recipe->isEditableBySubmitter()) {
            return redirect()->route('recipes.show', $recipe)
                ->with('status', 'This recipe has been submitted and can no longer be edited.');
        }

        return view('recipes.edit', ['recipe' => $recipe]);
    }

    public function update(SaveRecipeRequest $request, Recipe $recipe, SubmissionBookmarks $bookmarks): RedirectResponse
    {
        $this->persist($recipe, $request);

        $bookmarks->add(SubmissionBookmarks::RECIPES_COOKIE, $recipe->edit_token);

        return $this->redirectAfterSave($recipe);
    }

    /**
     * Delete a draft. Submitted recipes are kept for review.
     */
    public function destroy(Recipe $recipe, SubmissionBookmarks $bookmarks): RedirectResponse
    {
        abort_unless($recipe->isEditableBySubmitter(), 403);

        if ($recipe->image_path) {
            Storage::disk('public')->delete($recipe->image_path);
        }

        $recipe->delete();

        $bookmarks->remove(SubmissionBookmarks::RECIPES_COOKIE, $recipe->edit_token);

        return redirect()->route('submissions.index')->with('status', 'Draft deleted.');
    }

    private function persist(Recipe $recipe, SaveRecipeRequest $request): Recipe
    {
        $recipe->fill($request->safe()->only([
            'name', 'course', 'description', 'servings', 'ingredients', 'steps', 'dietary_labels', 'submitter_name', 'submitter_email',
        ]));

        $replacedImagePath = null;

        if ($request->hasFile('image')) {
            $replacedImagePath = $recipe->image_path;
            $recipe->image_path = $request->file('image')->store('recipes', 'public');
        } elseif ($request->boolean('remove_image')) {
            $replacedImagePath = $recipe->image_path;
            $recipe->image_path = null;
        }

        if ($request->isSubmitting()) {
            $recipe->markAsSubmitted();
        }

        $recipe->save();

        if ($replacedImagePath) {
            Storage::disk('public')->delete($replacedImagePath);
        }

        return $recipe;
    }

    private function redirectAfterSave(Recipe $recipe): RedirectResponse
    {
        if (! $recipe->isEditableBySubmitter()) {
            return redirect()->route('recipes.show', $recipe)
                ->with('status', 'Recipe submitted.');
        }

        return redirect()->route('recipes.edit', $recipe)
            ->with('status', 'Draft saved.');
    }
}
