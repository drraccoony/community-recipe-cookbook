<?php

namespace App\Http\Controllers;

use App\Cookbook\SubmissionDeadline;
use App\Http\Requests\SaveArtworkRequest;
use App\Models\Artwork;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArtworkController extends Controller
{
    public function create(Request $request, SubmissionDeadline $deadline): View
    {
        if ($deadline->hasPassed()) {
            return view('submissions.closed', ['cutoff' => $deadline->cutoff(), 'noun' => 'Artwork']);
        }

        return view('artwork.create', ['artwork' => new Artwork([
            'artist_name' => $request->user()->suggestedCreditName(),
            'submitter_email' => $request->user()->email,
        ])]);
    }

    public function store(SaveArtworkRequest $request): RedirectResponse
    {
        $artwork = new Artwork;
        $artwork->submitter()->associate($request->user());
        $this->persist($artwork, $request);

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

    public function update(SaveArtworkRequest $request, Artwork $artwork): RedirectResponse
    {
        $this->persist($artwork, $request);

        return $this->redirectAfterSave($artwork);
    }

    /**
     * Delete a draft and its file. Submitted artwork is kept for review.
     */
    public function destroy(Artwork $artwork): RedirectResponse
    {
        abort_unless($artwork->isEditableBySubmitter(), 403);

        if ($artwork->file_path) {
            Storage::disk()->delete($artwork->file_path);
        }

        $artwork->delete();

        return redirect()->route('submissions.index')->with('status', 'Draft deleted.');
    }

    /**
     * Stream the uploaded file to the member who submitted it.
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
