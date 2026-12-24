<?php

namespace App\Http\Controllers;

use App\Auth\MnfursOidcProvider;
use App\Exceptions\OidcException;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SsoController extends Controller
{
    private const SESSION_KEY = 'mnfurs_oidc';

    public function __construct(private MnfursOidcProvider $provider) {}

    public function create(): View
    {
        return view('login', ['isSsoEnabled' => $this->provider->isConfigured()]);
    }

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
            $error = $request->string('error')->limit(100)->toString() ?: 'no code returned';
            $description = $request->string('error_description')->limit(300)->toString();

            Log::notice('mnfurs.org declined a log in.', ['error' => $error, 'description' => $description]);

            return $this->failed('The mnfurs.org log in was cancelled or declined. Reason given: '.($description ?: $error));
        }

        try {
            $claims = $this->provider->claims($request->string('code')->toString(), $attempt['nonce'], $attempt['code_verifier']);
        } catch (OidcException|ConnectionException|RequestException $exception) {
            report($exception);

            return $this->failed('We could not confirm your mnfurs.org log in. Please try again.');
        }

        $user = $this->findOrCreateUser($claims);

        if ($user === null) {
            return $this->failed('Your mnfurs.org email address is unverified or already used by another cookbook account.');
        }

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->intended(route($user->can('access-admin') ? 'admin.recipes.index' : 'submissions.index'));
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    private function hasAdminRole(array $claims): bool
    {
        $roles = $claims['roles'] ?? [];
        $roles = is_string($roles) ? preg_split('/[\s,]+/', $roles, flags: PREG_SPLIT_NO_EMPTY) : (array) $roles;

        return array_intersect(array_filter($roles, is_string(...)), config('services.mnfurs.admin_roles')) !== [];
    }

    /**
     * Find the linked account, link an existing one by email, or create one.
     *
     * When the "roles" scope is requested, admin access follows the member's
     * mnfurs.org roles on every log in. Otherwise it is left as it is.
     *
     * Accounts that exist without a link are password admins, so only a member
     * with an admin role may take one over by email.
     *
     * @param  array<string, mixed>  $claims
     */
    private function findOrCreateUser(array $claims): ?User
    {
        $email = Str::lower((string) ($claims['email'] ?? '')) ?: null;
        $userWithEmail = $email === null ? null : User::whereRaw('LOWER(email) = ?', [$email])->first();
        $managesAdmins = in_array('roles', explode(' ', config('services.mnfurs.scopes')), true);
        $isAdmin = $managesAdmins && $this->hasAdminRole($claims);
        $user = User::firstWhere('oidc_subject', $claims['sub']);

        if ($user === null) {
            if ($email !== null && in_array($claims['email_verified'] ?? null, [false, 'false', 0, '0'], true)) {
                return null;
            }

            if ($userWithEmail !== null && ($userWithEmail->oidc_subject !== null || ! $isAdmin)) {
                return null;
            }

            $user = $userWithEmail ?? new User(['password' => Str::random(64)]);
            $user->oidc_subject = $claims['sub'];
        }

        if ($userWithEmail === null) {
            $user->email ??= $email;
        }

        $user->name = ($claims['name'] ?? null) ?: ($claims['preferred_username'] ?? null) ?: $user->name ?: User::PLACEHOLDER_NAME;

        if ($managesAdmins) {
            $user->is_admin = $isAdmin;
        }

        $user->save();

        return $user;
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['sso' => $message]);
    }
}
