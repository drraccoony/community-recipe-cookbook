<?php

use App\Cookbook\SubmissionDeadline;
use App\Enums\ArtworkSize;
use App\Enums\SubmissionStatus;
use App\Models\Artwork;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake();
    $this->member = User::factory()->create();
    $this->actingAs($this->member);
});

/**
 * A payload that satisfies every rule required to submit half-page artwork.
 *
 * @return array<string, mixed>
 */
function completeArtworkPayload(array $overrides = []): array
{
    return array_merge([
        'action' => 'submit',
        'title' => 'Raccoon Bakes Bread',
        'size' => 'half_page',
        'notes' => 'Would look great near the bread recipes.',
        'artwork_file' => UploadedFile::fake()->image('raccoon.png', 2625, 1725),
        'artist_name' => 'Sam',
        'submitter_email' => 'sam@example.com',
        'rights_confirmation' => '1',
        'publishing_consent' => '1',
    ], $overrides);
}

test('the artwork form shows the print sizes and content guidelines', function () {
    $this->get(route('artwork.create'))
        ->assertOk()
        ->assertSee('8.5 × 5.5 in + bleed')
        ->assertSee('4.25 × 5.5 in + bleed')
        ->assertSee('2625 × 1725 px')
        ->assertSee('1350 × 1725 px')
        ->assertSee('Keep it PG-rated.')
        ->assertSee('Minnesota Furs reserves the right to refuse any artwork or ad from going into print.');
});

test('a draft can be saved with only a title', function () {
    $this->post(route('artwork.store'), ['action' => 'draft', 'title' => 'Work In Progress'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('artwork.edit', $artwork = Artwork::sole()));

    expect($artwork->status)->toBe(SubmissionStatus::Draft)
        ->and($artwork->file_path)->toBeNull();
});

test('submitting stores the file privately and records consent', function () {
    $this->post(route('artwork.store'), completeArtworkPayload())->assertSessionHasNoErrors();

    $artwork = Artwork::sole();

    expect($artwork->status)->toBe(SubmissionStatus::Submitted)
        ->and($artwork->size)->toBe(ArtworkSize::HalfPage)
        ->and($artwork->original_filename)->toBe('raccoon.png')
        ->and($artwork->width_pixels)->toBe(2625)
        ->and($artwork->height_pixels)->toBe(1725)
        ->and($artwork->publishing_consent_at)->not->toBeNull()
        ->and($artwork->submitted_at)->not->toBeNull();

    Storage::disk()->assertExists($artwork->file_path);
});

test('submitting requires every field and both confirmations', function () {
    $this->post(route('artwork.store'), ['action' => 'submit', 'title' => 'Incomplete'])
        ->assertSessionHasErrors(['size', 'artwork_file', 'artist_name', 'submitter_email', 'rights_confirmation', 'publishing_consent']);

    expect(Artwork::count())->toBe(0);
});

test('files are checked against the chosen print size', function (string $size, int $width, int $height, bool $accepted) {
    $response = $this->post(route('artwork.store'), completeArtworkPayload([
        'size' => $size,
        'artwork_file' => UploadedFile::fake()->image('art.png', $width, $height),
    ]));

    if ($accepted) {
        $response->assertSessionHasNoErrors();
    } else {
        $response->assertSessionHasErrors('artwork_file');
        expect(Artwork::count())->toBe(0);
    }
})->with([
    'half page at 300 dpi' => ['half_page', 2625, 1725, true],
    'half page at double resolution' => ['half_page', 5250, 3450, true],
    'half page too small' => ['half_page', 1313, 863, false],
    'half page without bleed' => ['half_page', 2550, 1650, false],
    'square file for a half page' => ['half_page', 2625, 2625, false],
    'quarter page at 300 dpi' => ['quarter_page', 1350, 1725, true],
    'half page file for a quarter page' => ['quarter_page', 2625, 1725, false],
]);

test('the size error tells the artist the pixel size they need', function () {
    $this->post(route('artwork.store'), completeArtworkPayload([
        'size' => 'quarter_page',
        'artwork_file' => UploadedFile::fake()->image('art.png', 600, 800),
    ]))->assertSessionHasErrors(['artwork_file' => 'This file is 600 × 800 px. A quarter page needs 1350 × 1725 px (4.5 × 5.75 in with bleed at 300 dpi). Upload a file at that size or larger in the same proportions, or choose the other size.']);
});

test('a draft whose saved file does not fit the newly chosen size cannot be submitted', function () {
    $artwork = Artwork::factory()->for($this->member, 'submitter')->create(['size' => ArtworkSize::HalfPage]);

    $this->put(route('artwork.update', $artwork), completeArtworkPayload([
        'size' => 'quarter_page',
        'artwork_file' => null,
    ]))->assertSessionHasErrors('artwork_file');

    expect($artwork->refresh()->status)->toBe(SubmissionStatus::Draft);
});

test('a draft with a print-ready file can be submitted without uploading it again', function () {
    $artwork = Artwork::factory()->for($this->member, 'submitter')->create();

    $this->put(route('artwork.update', $artwork), completeArtworkPayload(['artwork_file' => null]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('artwork.show', $artwork));

    expect($artwork->refresh()->status)->toBe(SubmissionStatus::Submitted);
});

test('uploading a new file replaces and deletes the old one', function () {
    Storage::disk()->put('artwork/old.png', 'old');
    $artwork = Artwork::factory()->for($this->member, 'submitter')->create(['file_path' => 'artwork/old.png']);

    $this->put(route('artwork.update', $artwork), [
        'action' => 'draft',
        'title' => $artwork->title,
        'size' => 'quarter_page',
        'artwork_file' => UploadedFile::fake()->image('new.png', 1350, 1725),
    ])->assertSessionHasNoErrors();

    $artwork->refresh();

    expect($artwork->original_filename)->toBe('new.png')
        ->and($artwork->width_pixels)->toBe(1350);
    Storage::disk()->assertMissing('artwork/old.png');
    Storage::disk()->assertExists($artwork->file_path);
});

test('submitted artwork is locked until changes are requested', function () {
    $submitted = Artwork::factory()->for($this->member, 'submitter')->submitted()->create();
    $sentBack = Artwork::factory()->for($this->member, 'submitter')->changesRequested()->create();

    $this->get(route('artwork.edit', $submitted))->assertRedirect(route('artwork.show', $submitted));
    $this->put(route('artwork.update', $submitted), completeArtworkPayload())->assertForbidden();
    $this->delete(route('artwork.destroy', $submitted))->assertForbidden();

    $this->get(route('artwork.edit', $sentBack))->assertOk()->assertSee('Please move the text away from the edge.');
    $this->put(route('artwork.update', $sentBack), completeArtworkPayload())->assertSessionHasNoErrors();
    expect($sentBack->refresh()->status)->toBe(SubmissionStatus::Submitted);
});

test('deleting a draft deletes its file', function () {
    Storage::disk()->put('artwork/draft.png', 'png');
    $artwork = Artwork::factory()->for($this->member, 'submitter')->create(['file_path' => 'artwork/draft.png']);

    $this->delete(route('artwork.destroy', $artwork))->assertRedirect(route('submissions.index'));

    $this->assertModelMissing($artwork);
    Storage::disk()->assertMissing('artwork/draft.png');
});

test('the artist can open the uploaded file', function () {
    Storage::disk()->put('artwork/mine.png', 'png bytes');
    $artwork = Artwork::factory()->for($this->member, 'submitter')->create(['file_path' => 'artwork/mine.png']);

    $this->get(route('artwork.file', $artwork))->assertOk()->assertStreamedContent('png bytes');
    $this->get('/artwork/not-a-real-token/file')->assertNotFound();
    $this->get(route('artwork.file', Artwork::factory()->for($this->member, 'submitter')->create(['file_path' => null])))->assertNotFound();
});

test('my submissions lists only artwork created by the member', function () {
    $mine = Artwork::factory()->for($this->member, 'submitter')->create(['title' => 'My Painting']);
    Artwork::factory()->for(User::factory(), 'submitter')->create(['title' => 'Someone Elses Sketch']);

    $this->get(route('submissions.index'))
        ->assertOk()
        ->assertSee('My Painting')
        ->assertDontSee('Someone Elses Sketch');
});

test('after the cutoff no new artwork can be started or submitted', function () {
    $draft = Artwork::factory()->for($this->member, 'submitter')->create();
    app(SubmissionDeadline::class)->set(now()->subMinute());

    $this->get(route('artwork.create'))->assertOk()->assertSee('Artwork submissions for the cookbook closed');
    $this->post(route('artwork.store'), ['action' => 'draft', 'title' => 'Too Late'])->assertSessionHasErrors('action');
    $this->put(route('artwork.update', $draft), completeArtworkPayload(['artwork_file' => null]))->assertSessionHasErrors('action');

    expect(Artwork::count())->toBe(1)
        ->and($draft->refresh()->status)->toBe(SubmissionStatus::Draft);
});

test('after the cutoff artwork sent back for changes can still be resubmitted', function () {
    $sentBack = Artwork::factory()->for($this->member, 'submitter')->changesRequested()->create();
    app(SubmissionDeadline::class)->set(now()->subMinute());

    $this->put(route('artwork.update', $sentBack), completeArtworkPayload(['artwork_file' => null]))
        ->assertSessionHasNoErrors();

    expect($sentBack->refresh()->status)->toBe(SubmissionStatus::Submitted);
});
