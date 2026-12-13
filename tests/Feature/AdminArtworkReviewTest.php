<?php

use App\Enums\SubmissionStatus;
use App\Mail\ArtworkChangesRequested;
use App\Models\Artwork;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake();
    $this->admin = User::factory()->admin()->create();
});

test('only admins can open the artwork review pages and files', function (string $routeName) {
    $artwork = Artwork::factory()->submitted()->create();
    Storage::disk()->put($artwork->file_path, 'png');
    $url = route($routeName, $artwork);

    $this->get($url)->assertRedirect(route('admin.login'));
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    $this->actingAs($this->admin)->get($url)->assertOk();
})->with(['admin.artwork.index', 'admin.artwork.show', 'admin.artwork.file']);

test('the review queue lists submitted artwork and hides drafts', function () {
    Artwork::factory()->submitted()->create(['title' => 'Waiting Watercolor']);
    Artwork::factory()->approved()->create(['title' => 'Approved Ad']);
    $draft = Artwork::factory()->create(['title' => 'Private Sketch']);

    $this->actingAs($this->admin)
        ->get(route('admin.artwork.index'))
        ->assertOk()
        ->assertSee('Waiting Watercolor')
        ->assertDontSee('Approved Ad')
        ->assertDontSee('Private Sketch');

    $this->actingAs($this->admin)->get(route('admin.artwork.show', $draft))->assertNotFound();
});

test('an admin can approve or reject submitted artwork', function (string $decision, SubmissionStatus $expectedStatus) {
    $artwork = Artwork::factory()->submitted()->create();

    $this->actingAs($this->admin)
        ->put(route('admin.artwork.review', $artwork), ['decision' => $decision])
        ->assertRedirect(route('admin.artwork.index'));

    $artwork->refresh();

    expect($artwork->status)->toBe($expectedStatus)
        ->and($artwork->reviewed_by)->toBe($this->admin->id);
})->with([
    'approve' => ['approve', SubmissionStatus::Approved],
    'reject' => ['reject', SubmissionStatus::Rejected],
]);

test('requesting changes emails the artist a link back to their artwork', function () {
    Mail::fake();
    $artwork = Artwork::factory()->submitted()->create(['submitter_email' => 'artist@example.com']);

    $this->actingAs($this->admin)
        ->put(route('admin.artwork.review', $artwork), ['decision' => 'request_changes', 'note' => 'Add bleed please.'])
        ->assertRedirect(route('admin.artwork.index'));

    expect($artwork->refresh()->status)->toBe(SubmissionStatus::ChangesRequested)
        ->and($artwork->review_note)->toBe('Add bleed please.');

    Mail::assertSent(ArtworkChangesRequested::class, function (ArtworkChangesRequested $mail) use ($artwork): bool {
        return $mail->hasTo('artist@example.com')
            && str_contains($mail->render(), route('artwork.edit', $artwork));
    });
});

test('artwork back with the artist cannot be reviewed again until resubmitted', function () {
    $artwork = Artwork::factory()->changesRequested()->create();

    $this->actingAs($this->admin)
        ->put(route('admin.artwork.review', $artwork), ['decision' => 'approve'])
        ->assertStatus(409);
});

test('an admin can download the original file', function () {
    $artwork = Artwork::factory()->submitted()->create(['original_filename' => 'raccoon-final.png']);
    Storage::disk()->put($artwork->file_path, 'print file');

    $this->actingAs($this->admin)
        ->get(route('admin.artwork.file', ['artwork' => $artwork, 'download' => 1]))
        ->assertOk()
        ->assertDownload('raccoon-final.png');
});
