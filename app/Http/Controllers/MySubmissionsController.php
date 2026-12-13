<?php

namespace App\Http\Controllers;

use App\Cookbook\SubmissionBookmarks;
use App\Models\Artwork;
use App\Models\Recipe;
use Illuminate\View\View;

class MySubmissionsController extends Controller
{
    /**
     * List the recipes and artwork this browser has started or submitted.
     */
    public function __invoke(SubmissionBookmarks $bookmarks): View
    {
        $recipeTokens = $bookmarks->tokens(SubmissionBookmarks::RECIPES_COOKIE);
        $artworkTokens = $bookmarks->tokens(SubmissionBookmarks::ARTWORK_COOKIE);

        return view('submissions.index', [
            'recipes' => $recipeTokens === [] ? collect() : Recipe::whereIn('edit_token', $recipeTokens)->latest('updated_at')->get(),
            'artworks' => $artworkTokens === [] ? collect() : Artwork::whereIn('edit_token', $artworkTokens)->latest('updated_at')->get(),
        ]);
    }
}
