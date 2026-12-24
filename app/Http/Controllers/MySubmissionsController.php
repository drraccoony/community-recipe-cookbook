<?php

namespace App\Http\Controllers;

use App\Cookbook\SubmissionBookmarks;
use App\Models\Artwork;
use App\Models\Recipe;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MySubmissionsController extends Controller
{
    /**
     * List the member's recipes and artwork, first claiming any that this
     * browser started before log in was required.
     */
    public function __invoke(Request $request, SubmissionBookmarks $bookmarks): View
    {
        $user = $request->user();

        $bookmarks->claimFor($user);

        return view('submissions.index', [
            'recipes' => Recipe::whereBelongsTo($user, 'submitter')->latest('updated_at')->get(),
            'artworks' => Artwork::whereBelongsTo($user, 'submitter')->latest('updated_at')->get(),
        ]);
    }
}
