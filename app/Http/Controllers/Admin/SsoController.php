<?php

namespace App\Http\Controllers\Admin;

use App\Auth\MnfursOidcProvider;
use App\Exceptions\OidcException;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SsoController extends Controller
{
    private const SESSION_KEY = 'mnfurs_oidc';

    public function __construct(private MnfursOidcProvider $provider) {}

    public function redirect(Request $request): RedirectResponse
    {
        abort_unless($this->provider->isConfigured(), 404);

        $attempt = ['state' => Str::random(40), 'nonce' => Str::random(40), 'code_verifier' => Str::random(64)];

        try {
            $url = $this->provider->authorizationUrl($attempt['state'], $attempt['nonce'], $attempt['code_verifier']);
        } catch (OidcException|ConnectionException|RequestException $exception) {
            report($exception);

            return $this->failed('We could not reach mnfurs.org. Please try again later.');
        }

        $request->session()->put(self::SESSION_KEY, $attempt);

        return redirect()->away($url);
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless($this->provider->isConfigured(), 404);

        $attempt = $request->session()->pull(self::SESSION_KEY);

        if (! is_array($attempt) || ! hash_equals($attempt['state'], $request->string('state')->toString())) {
            return $this->failed('Your log in attempt expired. Please try again.');
        }

        if ($request->filled('error') || ! $request->filled('code')) {
            Log::notice('mnfurs.org declined a log in.', ['error' => $request->string('error')->toString()]);

            return $this->failed('The mnfurs.org log in was cancelled or declined.');
        }

        try {
            $claims = $this->provider->claims($request->string('code')->toString(), $attempt['nonce'], $attempt['code_verifier']);
        } catch (OidcException|ConnectionException|RequestException $exception) {
            report($exception);

            return $this->failed('We could not confirm your mnfurs.org log in. Please try again.');
        }

        if (! $this->hasAdminRole($claims)) {
            User::where('oidc_subject', $claims['sub'])->update(['is_admin' => false]);

            return $this->failed('Your mnfurs.org account does not have access to the cookbook admin area.');
        }

        $user = $this->findOrCreateAdmin($claims);

        if ($user === null) {
            return $this->failed('Your mnfurs.org email address is missing, unverified or already linked to another account.');
        }

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->intended(route('admin.recipes.index'));
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    private function hasAdminRole(array $claims): bool
    {
        $roles = $claims['roles'] ?? [];
        $roles = is_string($roles) ? preg_split('/[\s,]+/', $roles, flags: PREG_SPLIT_NO_EMPTY) : (array) $roles;

        if (array_intersect(array_filter($roles, is_string(...)), config('services.mnfurs.admin_roles')) !== []) {
            return true;
        }

        Log::notice('A mnfurs.org member without an admin role tried to log in.', ['sub' => $claims['sub'], 'roles' => $roles]);

        return false;
    }

    /**
     * Find the linked account, link an existing one by email, or create one.
     *
     * @param  array<string, mixed>  $claims
     */
    private function findOrCreateAdmin(array $claims): ?User
    {
        $user = User::firstWhere('oidc_subject', $claims['sub']);

        if ($user === null) {
            $email = Str::lower((string) ($claims['email'] ?? ''));

            if ($email === '' || in_array($claims['email_verified'] ?? null, [false, 'false', 0, '0'], true)) {
                return null;
            }

            $user = User::whereRaw('LOWER(email) = ?', [$email])->first() ?? new User(['email' => $email, 'password' => Str::random(64)]);

            if ($user->oidc_subject !== null) {
                return null;
            }

            $user->oidc_subject = $claims['sub'];
        }

        $user->name = ($claims['name'] ?? null) ?: ($claims['preferred_username'] ?? null) ?: $user->name ?: $user->email;
        $user->is_admin = true;
        $user->save();

        return $user;
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('admin.login')->withErrors(['sso' => $message]);
    }
}
