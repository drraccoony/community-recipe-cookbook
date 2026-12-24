<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'app.url' => 'https://cookbook.test',
        'services.mnfurs.issuer' => 'https://sso.test',
        'services.mnfurs.client_id' => 'cookbook',
        'services.mnfurs.client_secret' => 'top-secret',
        'services.mnfurs.scopes' => 'openid profile email roles',
        'services.mnfurs.admin_roles' => ['administrator', 'editor'],
    ]);
});

/**
 * Start a log in, then return from a faked provider with the given claims.
 *
 * @param  array<string, mixed>  $userInfo
 * @param  array<string, mixed>  $idToken
 */
function logInThroughMnfurs(array $userInfo = [], array $idToken = [], ?string $state = null): TestResponse
{
    $nonce = null;
    $challenge = null;

    Http::preventStrayRequests();
    Http::fake([
        'sso.test/.well-known/openid-configuration' => Http::response([
            'issuer' => 'https://sso.test',
            'authorization_endpoint' => 'https://sso.test/authorize',
            'token_endpoint' => 'https://sso.test/token',
            'userinfo_endpoint' => 'https://sso.test/userinfo',
        ]),
        'sso.test/token' => function (Request $request) use (&$nonce, &$challenge, $idToken) {
            $expected = rtrim(strtr(base64_encode(hash('sha256', $request['code_verifier'], true)), '+/', '-_'), '=');

            if ($expected !== $challenge || ! $request->hasHeader('Authorization', 'Basic '.base64_encode('cookbook:top-secret'))) {
                return Http::response(['error' => 'invalid_grant'], 400);
            }

            $claims = [
                'iss' => 'https://sso.test',
                'aud' => 'cookbook',
                'sub' => '42',
                'exp' => now()->addMinutes(5)->getTimestamp(),
                'nonce' => $nonce,
                ...$idToken,
            ];

            return Http::response([
                'access_token' => 'access',
                'id_token' => 'e30.'.rtrim(strtr(base64_encode(json_encode($claims)), '+/', '-_'), '=').'.signature',
            ]);
        },
        'sso.test/userinfo' => Http::response([
            'sub' => '42',
            'name' => 'Foxy Baker',
            'email' => 'fox@example.com',
            'roles' => ['editor'],
            ...$userInfo,
        ]),
    ]);

    $location = test()->get(route('login.mnfurs'))->assertRedirect()->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
    $nonce = $query['nonce'];
    $challenge = $query['code_challenge'];

    expect($query)->toMatchArray([
        'redirect_uri' => 'https://cookbook.test/admin/login/mnfurs/callback',
        'scope' => config('services.mnfurs.scopes'),
        'code_challenge_method' => 'S256',
    ]);

    return test()->get(route('login.mnfurs.callback', ['code' => 'abc', 'state' => $state ?? $query['state']]));
}

test('a member with an admin role gets an admin account', function () {
    logInThroughMnfurs()->assertRedirect(route('admin.recipes.index'));

    $user = User::sole();
    $this->assertAuthenticatedAs($user);
    expect($user->only('name', 'email', 'oidc_subject', 'is_admin'))->toBe([
        'name' => 'Foxy Baker', 'email' => 'fox@example.com', 'oidc_subject' => '42', 'is_admin' => true,
    ]);
});

test('an existing account is linked by email', function () {
    $user = User::factory()->create(['email' => 'Fox@example.com']);

    logInThroughMnfurs()->assertRedirect(route('admin.recipes.index'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->oidc_subject)->toBe('42');
});

test('an account is not linked when its email is unverified or belongs to another member', function (?string $subject, bool $isVerified) {
    $user = User::factory()->create(['email' => 'fox@example.com']);
    $user->forceFill(['oidc_subject' => $subject])->save();

    logInThroughMnfurs(['email_verified' => $isVerified])->assertSessionHasErrors('sso');

    $this->assertGuest();
    expect($user->fresh()->oidc_subject)->toBe($subject);
})->with([
    'unverified email' => [null, false],
    'linked to another member' => ['7', true],
]);

test('a member without an admin role gets an ordinary account', function () {
    logInThroughMnfurs(['roles' => ['subscriber']])->assertRedirect(route('submissions.index'));

    $user = User::sole();
    $this->assertAuthenticatedAs($user);
    expect($user->is_admin)->toBeFalse();
});

test('a member without an admin role cannot take over a password admin by email', function () {
    $admin = User::factory()->admin()->create(['email' => 'fox@example.com']);

    logInThroughMnfurs(['roles' => ['subscriber']])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('sso');

    $this->assertGuest();
    expect($admin->fresh())->oidc_subject->toBeNull()->is_admin->toBeTrue();
});

test('a linked admin who lost the role loses admin access but can still log in', function () {
    $admin = User::factory()->admin()->create();
    $admin->forceFill(['oidc_subject' => '42'])->save();

    logInThroughMnfurs(['roles' => ['subscriber']])->assertRedirect(route('submissions.index'));

    $this->assertAuthenticatedAs($admin);
    expect($admin->fresh()->is_admin)->toBeFalse();
});

test('a visitor returns to the form they were trying to open', function () {
    $this->get(route('recipes.create'))->assertRedirect(route('login'));

    logInThroughMnfurs(['roles' => ['subscriber']])->assertRedirect(route('recipes.create'));
});

test('a member can log in with only the openid scope', function () {
    config(['services.mnfurs.scopes' => 'openid']);
    User::factory()->create()->forceFill(['email' => null])->save();

    logInThroughMnfurs(['name' => null, 'email' => null, 'roles' => null])
        ->assertRedirect(route('submissions.index'));

    $user = User::where('oidc_subject', '42')->sole();
    $this->assertAuthenticatedAs($user);
    expect($user)->email->toBeNull()->is_admin->toBeFalse()->name->toBe('MNFurs member');

    $this->withoutVite()->get(route('recipes.create'))->assertOk();
});

test('without the roles scope admin access is neither granted nor removed', function (bool $isAdmin) {
    config(['services.mnfurs.scopes' => 'openid']);
    $user = User::factory()->create(['is_admin' => $isAdmin]);
    $user->forceFill(['oidc_subject' => '42', 'is_admin' => $isAdmin])->save();

    logInThroughMnfurs(['roles' => ['administrator']]);

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->is_admin)->toBe($isAdmin);
})->with(['admin' => true, 'member' => false]);

test('an account without an email gets one once the email scope is enabled', function () {
    $user = User::factory()->create(['email' => null]);
    $user->forceFill(['oidc_subject' => '42'])->save();

    logInThroughMnfurs();

    expect($user->fresh()->email)->toBe('fox@example.com');
});

test('untrustworthy provider responses are rejected', function (array $userInfo, array $idToken) {
    logInThroughMnfurs($userInfo, $idToken)->assertSessionHasErrors('sso');

    $this->assertGuest();
    $this->assertDatabaseEmpty('users');
})->with([
    'wrong issuer' => [[], ['iss' => 'https://evil.test']],
    'wrong audience' => [[], ['aud' => 'another-app']],
    'expired token' => [[], ['exp' => 1]],
    'wrong nonce' => [[], ['nonce' => 'replayed']],
    'userinfo for someone else' => [['sub' => '99'], []],
]);

test('a mismatched state is rejected before contacting the token endpoint', function () {
    logInThroughMnfurs(state: 'forged')->assertSessionHasErrors('sso');

    $this->assertGuest();
    Http::assertNotSent(fn (Request $request): bool => $request->url() === 'https://sso.test/token');
});

test('the reason mnfurs.org declined a log in is shown', function (array $response, string $reason) {
    $this->withSession(['mnfurs_oidc' => ['state' => 'expected', 'nonce' => 'nonce', 'code_verifier' => 'verifier']])
        ->get(route('login.mnfurs.callback', ['state' => 'expected', ...$response]))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['sso' => 'The mnfurs.org log in was cancelled or declined. Reason given: '.$reason]);

    $this->assertGuest();
})->with([
    'description' => [['error' => 'access_denied', 'error_description' => 'Your account is not approved yet.'], 'Your account is not approved yet.'],
    'code only' => [['error' => 'access_denied'], 'access_denied'],
    'nothing' => [[], 'no code returned'],
]);

test('an unreachable provider sends the visitor back to the login page', function () {
    Http::preventStrayRequests();
    Http::fake(['sso.test/.well-known/openid-configuration' => Http::response('Blocked', 403)]);

    $this->get(route('login.mnfurs'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('sso');
});

test('the mnfurs.org button only shows when log in is configured', function () {
    $this->withoutVite();
    $this->get(route('login'))->assertSee('Log in with mnfurs.org');

    config(['services.mnfurs.client_id' => null]);

    $this->get(route('login'))->assertDontSee('Log in with mnfurs.org');
    $this->get(route('login.mnfurs'))->assertNotFound();
});
