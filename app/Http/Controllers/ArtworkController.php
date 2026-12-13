<?php

namespace App\Http\Controllers;

use App\Cookbook\SubmissionBookmarks;
use App\Cookbook\SubmissionDeadline;
use App\Http\Requests\SaveArtworkRequest;
use App\Models\Artwork;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArtworkController extends Controller
{
    public function create(SubmissionDeadline $deadline): View
    {
        if ($deadline->hasPassed()) {
            return view('submissions.closed', ['cutoff' => $deadline->cutoff(), 'noun' => 'Artwork']);
        }

        return view('artwork.create', ['artwork' => new Artwork]);
    }

    public function store(SaveArtworkRequest $request, SubmissionBookmarks $bookmarks): RedirectResponse
    {
        $artwork = $this->persist(new Artwork, $request);

        $bookmarks->add(SubmissionBookmarks::ARTWORK_COOKIE, $artwork->edit_token);

        return $this->redirectAfterSave($artwork);
    }

    public function show(Artwork $artwork): View
    {
        return view('artwork.show', ['artwork' => $artwork]);
    }

    public function edit(Artwork $artwork): View|RedirectResponse
    {
        if (! $artwork->isEditableBySubmitter()) {
            return redirect()->route('artwork.show', $artwork)
                ->with('status', 'This artwork has been submitted and can no longer be edited.');
        }

        return view('artwork.edit', ['artwork' => $artwork]);
    }

    public function update(SaveArtworkRequest $request, Artwork $artwork, SubmissionBookmarks $bookmarks): RedirectResponse
    {
        $this->persist($artwork, $request);

        $bookmarks->add(SubmissionBookmarks::ARTWORK_COOKIE, $artwork->edit_token);

        return $this->redirectAfterSave($artwork);
    }

    /**
     * Delete a draft and its file. Submitted artwork is kept for review.
     */
    public function destroy(Artwork $artwork, SubmissionBookmarks $bookmarks): RedirectResponse
    {
        abort_unless($artwork->isEditableBySubmitter(), 403);

        if ($artwork->file_path) {
            Storage::disk()->delete($artwork->file_path);
        }

        $artwork->delete();

        $bookmarks->remove(SubmissionBookmarks::ARTWORK_COOKIE, $artwork->edit_token);

        return redirect()->route('submissions.index')->with('status', 'Draft deleted.');
    }

    /**
     * Stream the uploaded file to whoever holds the private link.
     */
    public function file(Artwork $artwork): StreamedResponse
    {
        abort_unless($artwork->hasFile() && Storage::disk()->exists($artwork->file_path), 404);

        return Storage::disk()->response($artwork->file_path, $artwork->original_filename, [
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    private function persist(Artwork $artwork, SaveArtworkRequest $request): Artwork
    {
        $artwork->fill($request->safe()->only(['title', 'size', 'notes', 'artist_name', 'submitter_email']));

        $replacedFilePath = null;

        if ($request->hasFile('artwork_file')) {
            $file = $request->file('artwork_file');
            [$width, $height] = $request->uploadedDimensions();

            $replacedFilePath = $artwork->file_path;
            $artwork->file_path = Storage::disk()->putFile('artwork', $file);
            $artwork->original_filename = mb_substr($file->getClientOriginalName(), 0, 255);
            $artwork->width_pixels = $width;
            $artwork->height_pixels = $height;
        }

        if ($request->isSubmitting()) {
            $artwork->markAsSubmitted();
        }

        $artwork->save();

        if ($replacedFilePath) {
            Storage::disk()->delete($replacedFilePath);
        }

        return $artwork;
    }

    private function redirectAfterSave(Artwork $artwork): RedirectResponse
    {
        if (! $artwork->isEditableBySubmitter()) {
            return redirect()->route('artwork.show', $artwork)
                ->with('status', 'Artwork submitted.');
        }

        return redirect()->route('artwork.edit', $artwork)
            ->with('status', 'Draft saved.');
    }
}
