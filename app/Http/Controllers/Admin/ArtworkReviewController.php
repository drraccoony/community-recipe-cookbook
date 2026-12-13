<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewSubmissionRequest;
use App\Mail\ArtworkChangesRequested;
use App\Models\Artwork;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArtworkReviewController extends Controller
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

        $counts = Artwork::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $artworks = Artwork::query()
            ->where('status', $status)
            ->oldest('submitted_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.artwork.index', [
            'statuses' => self::QUEUE_STATUSES,
            'currentStatus' => $status,
            'counts' => $counts,
            'artworks' => $artworks,
        ]);
    }

    public function show(Artwork $artwork): View
    {
        abort_if($artwork->status === SubmissionStatus::Draft, 404);

        $artwork->load('reviewer');

        return view('admin.artwork.show', ['artwork' => $artwork]);
    }

    /**
     * Show the original print file, or download it with ?download=1.
     */
    public function file(Request $request, Artwork $artwork): StreamedResponse
    {
        abort_unless($artwork->hasFile() && Storage::disk()->exists($artwork->file_path), 404);

        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return Storage::disk()->response($artwork->file_path, $artwork->original_filename, [], $disposition);
    }

    public function update(ReviewSubmissionRequest $request, Artwork $artwork): RedirectResponse
    {
        abort_unless($artwork->status->isReviewable(), 409, 'This artwork is not waiting for review.');

        $status = $request->resultingStatus();

        $artwork->recordReview($status, $request->user(), $request->validated('note'));

        if ($status === SubmissionStatus::ChangesRequested) {
            Mail::to($artwork->submitter_email)->send(new ArtworkChangesRequested($artwork));
        }

        return redirect()->route('admin.artwork.index')
            ->with('status', '"'.$artwork->title.'" marked as '.strtolower($status->label()).'.');
    }
}
