<?php

use App\Cookbook\FrontMatter;
use App\Cookbook\SubmissionDeadline;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('a cutoff entered in Central Time is stored in UTC', function (string $enteredCentral, string $expectedUtc) {
    $this->actingAs($this->admin)
        ->put(route('admin.settings.update'), ['submissions_cutoff_at' => $enteredCentral])
        ->assertRedirect(route('admin.settings.edit'));

    expect(Setting::valueOf(SubmissionDeadline::SETTING_KEY))->toBe($expectedUtc);
})->with([
    'winter (CST, UTC-6)' => ['2027-01-15T17:00', '2027-01-15T23:00:00Z'],
    'summer (CDT, UTC-5)' => ['2027-07-15T17:00', '2027-07-15T22:00:00Z'],
]);

test('the settings screen shows the stored cutoff in Central Time', function () {
    app(SubmissionDeadline::class)->set(Date::parse('2027-07-15T22:00:00Z'));

    $this->actingAs($this->admin)
        ->get(route('admin.settings.edit'))
        ->assertOk()
        ->assertSee('value="2027-07-15T17:00"', false)
        ->assertSee('Jul 15, 2027 5:00 PM CDT');
});

test('clearing the cutoff removes it', function () {
    app(SubmissionDeadline::class)->set(Date::parse('2027-07-15T22:00:00Z'));

    $this->actingAs($this->admin)->put(route('admin.settings.update'), ['submissions_cutoff_at' => '']);

    expect(app(SubmissionDeadline::class)->cutoff())->toBeNull();
});

test('the cutoff must be a valid date and time', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.settings.update'), ['submissions_cutoff_at' => 'next friday'])
        ->assertSessionHasErrors('submissions_cutoff_at');
});

test('non-admins cannot change settings', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('admin.settings.update'), ['submissions_cutoff_at' => '2027-01-15T17:00'])
        ->assertForbidden();

    expect(app(SubmissionDeadline::class)->cutoff())->toBeNull();
});

test('settings can be read back from a cache store that serializes values', function () {
    config(['cache.default' => 'database']);
    app(SubmissionDeadline::class)->set(Date::parse('2027-07-15T22:00:00Z'));

    Setting::valueOf(SubmissionDeadline::SETTING_KEY);

    expect(Setting::valueOf(SubmissionDeadline::SETTING_KEY))->toBe('2027-07-15T22:00:00Z');
});

test('the opening pages of the book can be edited', function () {
    $this->actingAs($this->admin)->put(route('admin.settings.update'), [
        'edition' => 'First edition, 2027',
        'isbn' => '978-1-23456-789-7',
        'disclaimer' => '',
        'welcome_letter' => "Welcome to the cookbook!\n\nEnjoy.",
        'welcome_signature' => 'The Board',
        'about' => 'Proceeds fund our events.',
    ])->assertSessionHasNoErrors();

    $frontMatter = app(FrontMatter::class);

    expect($frontMatter->get('edition'))->toBe('First edition, 2027')
        ->and($frontMatter->get('isbn'))->toBe('978-1-23456-789-7')
        ->and($frontMatter->get('disclaimer'))->toBeNull()
        ->and($frontMatter->paragraphs('welcome_letter'))->toBe(['Welcome to the cookbook!', 'Enjoy.'])
        ->and($frontMatter->get('about'))->toBe('Proceeds fund our events.');
});

test('the settings screen starts with the default copyright page text', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.settings.edit'))
        ->assertSee('First edition')
        ->assertSee('Diet labels in this book were provided by each recipe');
});

test('an ISBN may only contain digits, X and dashes', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.settings.update'), ['isbn' => 'not an isbn'])
        ->assertSessionHasErrors('isbn');
});
