<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a shared link shows the cookbook preview to a logged out visitor', function (string $path) {
    $response = $this->followingRedirects()->get($path);

    $response->assertOk()
        ->assertSee('<meta property="og:title" content="MNFurs Community Cookbook">', false)
        ->assertSee('<meta property="og:image" content="'.url('/images/social-preview.png').'">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
})->with([
    'home' => '/',
    'a page that redirects to log in' => '/recipes/new',
]);

test('the preview image matches the size given in the tags', function () {
    [$width, $height] = getimagesize(public_path('images/social-preview.png'));

    expect([$width, $height])->toBe([1200, 630]);
});
