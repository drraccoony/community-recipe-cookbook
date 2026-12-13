<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewSubmissionRequest;
use App\Mail\RecipeChangesRequested;
use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class RecipeReviewController extends Controller
{
    /**
     * Statuses listed in the review queue, in tab order.
     *
     * @var list<SubmissionStatus>
     */
    private const QUEUE_STATUSES = [
        SubmissionStatus::Submitted,
        SubmissionStatus::ChangesRequested,
        SubmissionStatus::Approved,
        SubmissionStatus::Rejected,
    ];

    public function index(Request $request): View
    {
        $status = SubmissionStatus::tryFrom($request->string('status')->toString());
        $status = in_array($status, self::QUEUE_STATUSES, true) ? $status : SubmissionStatus::Submitted;

        $counts = Recipe::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $recipes = Recipe::query()
            ->where('status', $status)
            ->oldest('submitted_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.recipes.index', [
            'statuses' => self::QUEUE_STATUSES,
            'currentStatus' => $status,
            'counts' => $counts,
            'recipes' => $recipes,
        ]);
    }

    public function show(Recipe $recipe): View
    {
        abort_if($recipe->status === SubmissionStatus::Draft, 404);

        $recipe->load('reviewer');

        return view('admin.recipes.show', ['recipe' => $recipe]);
    }

    public function update(ReviewSubmissionRequest $request, Recipe $recipe): RedirectResponse
    {
        abort_unless($recipe->status->isReviewable(), 409, 'This recipe is not waiting for review.');

        $status = $request->resultingStatus();

        $recipe->recordReview($status, $request->user(), $request->validated('note'));

        if ($status === SubmissionStatus::ChangesRequested) {
            Mail::to($recipe->submitter_email)->send(new RecipeChangesRequested($recipe));
        }

        return redirect()->route('admin.recipes.index')
            ->with('status', '"'.$recipe->name.'" marked as '.strtolower($status->label()).'.');
    }
}
