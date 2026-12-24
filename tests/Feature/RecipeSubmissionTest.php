<?php

use App\Cookbook\SubmissionDeadline;
use App\Enums\Course;
use App\Enums\DietaryLabel;
use App\Enums\SubmissionStatus;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    $this->member = User::factory()->create();
    $this->actingAs($this->member);
});

/**
 * A payload that satisfies every rule required to submit a recipe.
 *
 * @return array<string, mixed>
 */
function completeRecipePayload(array $overrides = []): array
{
    return array_merge([
        'action' => 'submit',
        'name' => 'Hotdish Supreme',
        'description' => 'A Minnesota classic.',
        'course' => 'main',
        'servings' => '6',
        'ingredients' => ['1 lb ground beef', '1 bag tater tots'],
        'steps' => ['Brown the beef.', 'Layer and bake at 375°F for 45 minutes.'],
        'submitter_name' => 'Sam',
        'submitter_email' => 'sam@example.com',
        'publishing_consent' => '1',
    ], $overrides);
}

test('the home page links to the recipe form', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee(route('recipes.create'));
});

test('the recipe form shows the publishing consent statement', function () {
    $this->get(route('recipes.create'))
        ->assertOk()
        ->assertSee('I allow Minnesota Furs to use the entirety of the content of this recipe for commercial and print purposes to fundraise a community cookbook.');
});

test('a draft can be saved with only a name and blank rows are discarded', function () {
    $response = $this->post(route('recipes.store'), [
        'action' => 'draft',
        'name' => 'Work in progress',
        'ingredients' => ['', '  2 eggs  ', ''],
        'steps' => [''],
    ]);

    $recipe = Recipe::sole();

    $response->assertRedirect(route('recipes.edit', $recipe));

    expect($recipe->status)->toBe(SubmissionStatus::Draft)
        ->and($recipe->ingredients)->toBe(['2 eggs'])
        ->and($recipe->steps)->toBe([])
        ->and($recipe->submitted_at)->toBeNull()
        ->and($recipe->publishing_consent_at)->toBeNull();
});

test('a draft still requires a recipe name', function () {
    $this->post(route('recipes.store'), ['action' => 'draft', 'name' => ''])
        ->assertSessionHasErrors(['name' => 'The recipe name field is required.']);

    expect(Recipe::count())->toBe(0);
});

test('submitting requires the full recipe, credit details and consent', function (string $field, mixed $value, string $message) {
    $this->post(route('recipes.store'), completeRecipePayload([$field => $value]))
        ->assertSessionHasErrors([$field => $message]);

    expect(Recipe::count())->toBe(0);
})->with([
    'no course' => ['course', '', 'Choose a course before submitting.'],
    'no ingredients' => ['ingredients', ['', ' '], 'Add at least one ingredient before submitting.'],
    'no steps' => ['steps', [''], 'Add at least one direction step before submitting.'],
    'no credit name' => ['submitter_name', '', 'The credit name field is required.'],
    'no email' => ['submitter_email', '', 'The email address field is required.'],
    'invalid email' => ['submitter_email', 'not-an-email', 'The email address field must be a valid email address.'],
    'no consent' => ['publishing_consent', null, 'Please grant permission to use this recipe in the cookbook before submitting.'],
]);

test('a complete recipe with a photo can be submitted', function () {
    $this->freezeTime();

    $response = $this->post(route('recipes.store'), completeRecipePayload([
        'image' => UploadedFile::fake()->image('hotdish.jpg', 1600, 1200),
    ]));

    $recipe = Recipe::sole();

    $response->assertRedirect(route('recipes.show', $recipe));

    expect($recipe->status)->toBe(SubmissionStatus::Submitted)
        ->and($recipe->name)->toBe('Hotdish Supreme')
        ->and($recipe->course)->toBe(Course::Main)
        ->and($recipe->servings)->toBe('6')
        ->and($recipe->ingredients)->toBe(['1 lb ground beef', '1 bag tater tots'])
        ->and($recipe->steps)->toBe(['Brown the beef.', 'Layer and bake at 375°F for 45 minutes.'])
        ->and($recipe->submitted_at->toDateTimeString())->toBe(now()->toDateTimeString())
        ->and($recipe->publishing_consent_at->toDateTimeString())->toBe(now()->toDateTimeString());

    Storage::disk('public')->assertExists($recipe->image_path);
});

test('the photo must be an image', function () {
    $this->post(route('recipes.store'), completeRecipePayload([
        'image' => UploadedFile::fake()->create('recipe.pdf', 100, 'application/pdf'),
    ]))->assertSessionHasErrors(['image' => 'The image field must be an image.']);
});

test('a recipe can be saved with diet labels', function () {
    $this->post(route('recipes.store'), completeRecipePayload([
        'dietary_labels' => ['vegetarian', 'gluten_free'],
    ]));

    $recipe = Recipe::sole();

    expect($recipe->dietary_labels->all())->toBe([DietaryLabel::Vegetarian, DietaryLabel::GlutenFree]);

    $this->get(route('recipes.show', $recipe))
        ->assertSeeInOrder(['Vegetarian', 'Gluten-free'])
        ->assertSee('Course');
});

test('unchecking every diet label clears them from a draft', function () {
    $recipe = Recipe::factory()->for($this->member, 'submitter')->create(['dietary_labels' => [DietaryLabel::Vegan]]);

    $this->put(route('recipes.update', $recipe), ['action' => 'draft', 'name' => $recipe->name]);

    expect($recipe->refresh()->dietary_labels)->toBeEmpty();
});

test('unknown diet labels and courses are rejected', function () {
    $this->post(route('recipes.store'), completeRecipePayload([
        'course' => 'brunch',
        'dietary_labels' => ['carnivore'],
    ]))->assertSessionHasErrors([
        'course' => 'The selected course is invalid.',
        'dietary_labels.0' => 'The selected diet label is invalid.',
    ]);

    expect(Recipe::count())->toBe(0);
});

test('a draft can be saved without a course', function () {
    $this->post(route('recipes.store'), ['action' => 'draft', 'name' => 'Undecided'])
        ->assertSessionHasNoErrors();

    expect(Recipe::sole()->course)->toBeNull();
});

test('a draft can be edited and then submitted', function () {
    $recipe = Recipe::factory()->for($this->member, 'submitter')->create();

    $this->get(route('recipes.edit', $recipe))->assertOk()->assertSee($recipe->name);

    $this->put(route('recipes.update', $recipe), completeRecipePayload())
        ->assertRedirect(route('recipes.show', $recipe));

    expect($recipe->refresh()->status)->toBe(SubmissionStatus::Submitted)
        ->and($recipe->name)->toBe('Hotdish Supreme');
});

test('replacing or removing a draft photo deletes the old file', function () {
    $oldPath = UploadedFile::fake()->image('old.jpg')->store('recipes', 'public');
    $recipe = Recipe::factory()->for($this->member, 'submitter')->create(['image_path' => $oldPath]);

    $this->put(route('recipes.update', $recipe), [
        'action' => 'draft',
        'name' => $recipe->name,
        'image' => UploadedFile::fake()->image('new.jpg'),
    ])->assertRedirect(route('recipes.edit', $recipe));

    $newPath = $recipe->refresh()->image_path;
    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($newPath);

    $this->put(route('recipes.update', $recipe), [
        'action' => 'draft',
        'name' => $recipe->name,
        'remove_image' => '1',
    ]);

    expect($recipe->refresh()->image_path)->toBeNull();
    Storage::disk('public')->assertMissing($newPath);
});

test('a submitted recipe is locked from editing', function () {
    $recipe = Recipe::factory()->for($this->member, 'submitter')->submitted()->create(['name' => 'Locked']);

    $this->get(route('recipes.edit', $recipe))->assertRedirect(route('recipes.show', $recipe));

    $this->put(route('recipes.update', $recipe), completeRecipePayload(['name' => 'Changed']))
        ->assertForbidden();

    $this->delete(route('recipes.destroy', $recipe))->assertForbidden();

    expect($recipe->refresh()->name)->toBe('Locked');
});

test('a draft can be deleted', function () {
    $path = UploadedFile::fake()->image('dish.jpg')->store('recipes', 'public');
    $recipe = Recipe::factory()->for($this->member, 'submitter')->create(['image_path' => $path]);

    $this->delete(route('recipes.destroy', $recipe))->assertRedirect(route('submissions.index'));

    $this->assertModelMissing($recipe);
    Storage::disk('public')->assertMissing($path);
});

test('my submissions lists only recipes created by the member', function () {
    $mine = Recipe::factory()->for($this->member, 'submitter')->create(['name' => 'My Bars']);
    Recipe::factory()->for(User::factory(), 'submitter')->create(['name' => 'Someone Elses Soup']);

    $this->get(route('submissions.index'))
        ->assertOk()
        ->assertSee('My Bars')
        ->assertDontSee('Someone Elses Soup');
});

test('an unknown address returns not found', function () {
    Recipe::factory()->for($this->member, 'submitter')->create();

    $this->get('/recipes/not-a-real-token/edit')->assertNotFound();
    $this->get('/recipes/1')->assertNotFound();
});

test('recipes can be submitted before the cutoff', function () {
    app(SubmissionDeadline::class)->set(now()->addDay());

    $this->get(route('recipes.create'))->assertOk()->assertSee('Submissions close');

    $this->post(route('recipes.store'), completeRecipePayload())->assertSessionHasNoErrors();

    expect(Recipe::sole()->status)->toBe(SubmissionStatus::Submitted);
});

test('after the cutoff no new recipes can be started', function () {
    app(SubmissionDeadline::class)->set(now()->subMinute());

    $this->get(route('recipes.create'))->assertOk()->assertSee('Submissions are closed');

    $this->post(route('recipes.store'), ['action' => 'draft', 'name' => 'Too Late'])
        ->assertSessionHasErrors('action');

    expect(Recipe::count())->toBe(0);
});

test('after the cutoff drafts can be saved but not submitted', function () {
    $draft = Recipe::factory()->for($this->member, 'submitter')->create();
    app(SubmissionDeadline::class)->set(now()->subMinute());

    $this->put(route('recipes.update', $draft), completeRecipePayload())
        ->assertSessionHasErrors('action');
    expect($draft->refresh()->status)->toBe(SubmissionStatus::Draft);

    $this->put(route('recipes.update', $draft), ['action' => 'draft', 'name' => 'Renamed Draft'])
        ->assertSessionHasNoErrors();
    expect($draft->refresh()->name)->toBe('Renamed Draft');
});

test('after the cutoff recipes sent back for changes can still be resubmitted', function () {
    $recipe = Recipe::factory()->for($this->member, 'submitter')->create(['status' => SubmissionStatus::ChangesRequested]);
    app(SubmissionDeadline::class)->set(now()->subMinute());

    $this->put(route('recipes.update', $recipe), completeRecipePayload())
        ->assertSessionHasNoErrors();

    expect($recipe->refresh()->status)->toBe(SubmissionStatus::Submitted);
});

test('the old my recipes address redirects to my submissions', function () {
    $this->get('/recipes')->assertRedirect(route('submissions.index'))->assertStatus(301);
});
