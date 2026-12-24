<?php

use App\Enums\SubmissionStatus;
use App\Mail\RecipeChangesRequested;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('the review queue lists submitted recipes by default', function () {
    Recipe::factory()->submitted()->create(['name' => 'Waiting Wild Rice Soup']);
    Recipe::factory()->approved()->create(['name' => 'Approved Bars']);
    Recipe::factory()->create(['name' => 'Private Draft']);

    $this->actingAs($this->admin)
        ->get(route('admin.recipes.index'))
        ->assertOk()
        ->assertSee('Waiting Wild Rice Soup')
        ->assertDontSee('Approved Bars')
        ->assertDontSee('Private Draft');
});

test('an admin can approve or reject a submitted recipe', function (string $decision, SubmissionStatus $expectedStatus) {
    $recipe = Recipe::factory()->submitted()->create();

    $this->actingAs($this->admin)
        ->put(route('admin.recipes.review', $recipe), ['decision' => $decision])
        ->assertRedirect(route('admin.recipes.index'));

    $recipe->refresh();

    expect($recipe->status)->toBe($expectedStatus)
        ->and($recipe->reviewed_by)->toBe($this->admin->id)
        ->and($recipe->reviewed_at)->not->toBeNull();
})->with([
    'approve' => ['approve', SubmissionStatus::Approved],
    'reject' => ['reject', SubmissionStatus::Rejected],
]);

test('requesting changes needs a note', function () {
    $recipe = Recipe::factory()->submitted()->create();

    $this->actingAs($this->admin)
        ->put(route('admin.recipes.review', $recipe), ['decision' => 'request_changes', 'note' => ''])
        ->assertSessionHasErrors(['note' => 'Explain what needs to change so the submitter knows what to fix.']);

    expect($recipe->refresh()->status)->toBe(SubmissionStatus::Submitted);
});

test('requesting changes emails the contributor and reopens the recipe for editing', function () {
    Mail::fake();
    $recipe = Recipe::factory()->for(User::factory(), 'submitter')->submitted()->create(['submitter_email' => 'cook@example.com']);

    $this->actingAs($this->admin)
        ->put(route('admin.recipes.review', $recipe), ['decision' => 'request_changes', 'note' => 'Please add the oven temperature.']);

    expect($recipe->refresh()->status)->toBe(SubmissionStatus::ChangesRequested);
    Mail::assertSent(RecipeChangesRequested::class, fn (RecipeChangesRequested $mail) => $mail->hasTo('cook@example.com'));

    $this->actingAs($recipe->submitter)->get(route('recipes.edit', $recipe))
        ->assertOk()
        ->assertSee('Please add the oven temperature.');

    $this->put(route('recipes.update', $recipe), [
        'action' => 'submit',
        'name' => $recipe->name,
        'course' => 'main',
        'ingredients' => ['1 cup rice'],
        'steps' => ['Bake at 350°F.'],
        'submitter_name' => 'Cook',
        'submitter_email' => 'cook@example.com',
        'publishing_consent' => '1',
    ])->assertRedirect(route('recipes.show', $recipe));

    expect($recipe->refresh()->status)->toBe(SubmissionStatus::Submitted);
});

test('the changes requested email includes the note and the edit link', function () {
    $recipe = Recipe::factory()->create([
        'status' => SubmissionStatus::ChangesRequested,
        'review_note' => 'Please add the oven temperature.',
    ]);

    (new RecipeChangesRequested($recipe))
        ->assertSeeInText('Please add the oven temperature.')
        ->assertSeeInHtml(route('recipes.edit', $recipe));
});

test('drafts cannot be opened or reviewed by admins', function () {
    $draft = Recipe::factory()->create();

    $this->actingAs($this->admin)->get(route('admin.recipes.show', $draft))->assertNotFound();
    $this->actingAs($this->admin)->put(route('admin.recipes.review', $draft), ['decision' => 'approve'])->assertStatus(409);

    expect($draft->refresh()->status)->toBe(SubmissionStatus::Draft);
});

test('non-admins cannot review recipes', function () {
    $recipe = Recipe::factory()->submitted()->create();

    $this->actingAs(User::factory()->create())
        ->put(route('admin.recipes.review', $recipe), ['decision' => 'approve'])
        ->assertForbidden();

    expect($recipe->refresh()->status)->toBe(SubmissionStatus::Submitted);
});
