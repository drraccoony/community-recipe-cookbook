<?php

use App\Cookbook\SubmissionBookmarks;
use App\Models\Artwork;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

dataset('submission pages', [
    'view recipe' => [Recipe::class, 'get', 'recipes.show'],
    'edit recipe' => [Recipe::class, 'get', 'recipes.edit'],
    'update recipe' => [Recipe::class, 'put', 'recipes.update'],
    'delete recipe' => [Recipe::class, 'delete', 'recipes.destroy'],
    'view artwork' => [Artwork::class, 'get', 'artwork.show'],
    'edit artwork' => [Artwork::class, 'get', 'artwork.edit'],
    'artwork file' => [Artwork::class, 'get', 'artwork.file'],
    'update artwork' => [Artwork::class, 'put', 'artwork.update'],
    'delete artwork' => [Artwork::class, 'delete', 'artwork.destroy'],
]);

test('guests must log in before submitting', function (string $method, string $routeName) {
    $this->{$method}(route($routeName))->assertRedirect(route('login'));

    $this->assertDatabaseEmpty('recipes');
    $this->assertDatabaseEmpty('artworks');
})->with([
    ['get', 'submissions.index'],
    ['get', 'recipes.create'],
    ['post', 'recipes.store'],
    ['get', 'artwork.create'],
    ['post', 'artwork.store'],
]);

test('only the owner can reach a submission', function (string $model, string $method, string $routeName) {
    $submission = $model::factory()->for(User::factory(), 'submitter')->create();
    $url = route($routeName, $submission);

    $this->{$method}($url)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->{$method}($url)->assertForbidden();

    $this->assertModelExists($submission);
})->with('submission pages');

test('new submissions belong to the member who made them', function () {
    $member = User::factory()->create();

    $this->actingAs($member)->post(route('recipes.store'), ['action' => 'draft', 'name' => 'Bars']);
    $this->actingAs($member)->post(route('artwork.store'), ['action' => 'draft', 'title' => 'Sketch']);

    expect(Recipe::sole()->user_id)->toBe($member->id)
        ->and(Artwork::sole()->user_id)->toBe($member->id);
});

test('the first member to open an old private link becomes the owner', function () {
    $recipe = Recipe::factory()->create();
    [$member, $other] = User::factory()->count(2)->create();

    $this->actingAs($member)->get(route('recipes.edit', $recipe))->assertOk();
    $this->actingAs($other)->get(route('recipes.edit', $recipe))->assertForbidden();

    expect($recipe->fresh()->user_id)->toBe($member->id);
});

test('my submissions claims what this browser started before log in was required', function () {
    Storage::fake();
    $member = User::factory()->create();
    $recipe = Recipe::factory()->create(['name' => 'Old Bars']);
    $artwork = Artwork::factory()->create(['title' => 'Old Sketch']);
    $owned = Recipe::factory()->for(User::factory(), 'submitter')->create(['name' => 'Owned Soup']);
    $unrelated = Recipe::factory()->create(['name' => 'Unrelated Stew']);

    $this->actingAs($member)
        ->withCookie(SubmissionBookmarks::RECIPES_COOKIE, json_encode([$recipe->edit_token, $owned->edit_token]))
        ->withCookie(SubmissionBookmarks::ARTWORK_COOKIE, json_encode([$artwork->edit_token]))
        ->get(route('submissions.index'))
        ->assertOk()
        ->assertSee(['Old Bars', 'Old Sketch'])
        ->assertDontSee('Owned Soup')
        ->assertDontSee('Unrelated Stew');

    expect($owned->fresh()->user_id)->not->toBe($member->id)
        ->and($unrelated->fresh()->user_id)->toBeNull();
});

test('new submission forms suggest the credit name and email from the account', function (string $routeName, string $creditField) {
    $member = User::factory()->create(['name' => 'Foxy Baker', 'email' => 'fox@example.com']);

    $this->actingAs($member)->get(route($routeName))
        ->assertOk()
        ->assertSeeInOrder(['name="'.$creditField.'" value="Foxy Baker"', 'name="submitter_email" value="fox@example.com"'], false);
})->with([
    'recipe' => ['recipes.create', 'submitter_name'],
    'artwork' => ['artwork.create', 'artist_name'],
]);

test('names that should not be printed are not suggested as a credit', function (string $name) {
    $this->actingAs(User::factory()->create(['name' => $name]))
        ->get(route('recipes.create'))
        ->assertSee('name="submitter_name" value=""', false);
})->with(['placeholder' => User::PLACEHOLDER_NAME, 'email address' => 'admin@example.com']);
