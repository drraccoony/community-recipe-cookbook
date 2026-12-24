<?php

namespace App\Auth;

use App\Exceptions\OidcException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * OpenID Connect client for the mnfurs.org WordPress site, using the
 * authorization code flow with a client secret and PKCE (S256).
 */
class MnfursOidcProvider
{
    private const CLOCK_SKEW_SECONDS = 60;

    public function isConfigured(): bool
    {
        return filled(config('services.mnfurs.issuer'))
            && filled(config('services.mnfurs.client_id'))
            && filled(config('services.mnfurs.client_secret'));
    }

    /**
     * Built from APP_URL so it always matches the URI registered with the provider.
     */
    public function redirectUri(): string
    {
        return rtrim(config('app.url'), '/').route('login.mnfurs.callback', absolute: false);
    }

    /**
     * @throws OidcException|ConnectionException|RequestException
     */
    public function authorizationUrl(string $state, string $nonce, string $codeVerifier): string
    {
        $endpoint = $this->discover()['authorization_endpoint'];

        return $endpoint.(str_contains($endpoint, '?') ? '&' : '?').http_build_query([
            'response_type' => 'code',
            'client_id' => config('services.mnfurs.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'scope' => config('services.mnfurs.scopes'),
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $this->base64UrlEncode(hash('sha256', $codeVerifier, true)),
            'code_challenge_method' => 'S256',
        ], encoding_type: PHP_QUERY_RFC3986);
    }

    /**
     * Exchange an authorization code for the member's verified claims.
     *
     * @return array<string, mixed>
     *
     * @throws OidcException|ConnectionException|RequestException
     */
    public function claims(string $code, string $nonce, string $codeVerifier): array
    {
        $discovery = $this->discover();
        $tokens = $this->exchangeCode($discovery, $code, $codeVerifier);
        $idTokenClaims = $this->validatedIdTokenClaims($tokens['id_token'] ?? null, $nonce);

        if (blank($discovery['userinfo_endpoint'] ?? null) || blank($tokens['access_token'] ?? null)) {
            return $idTokenClaims;
        }

        $userInfo = Http::connectTimeout(3)
            ->timeout(10)
            ->withoutRedirecting()
            ->acceptJson()
            ->withToken($tokens['access_token'])
            ->get($discovery['userinfo_endpoint'])
            ->throw()
            ->json();

        if (! is_array($userInfo) || (string) ($userInfo['sub'] ?? '') !== $idTokenClaims['sub']) {
            throw new OidcException('The userinfo response does not belong to the member in the ID token.');
        }

        return [...$idTokenClaims, ...$userInfo, 'sub' => $idTokenClaims['sub']];
    }

    /**
     * @return array<string, mixed>
     */
    private function discover(): array
    {
        $issuer = rtrim(config('services.mnfurs.issuer'), '/');

        return Cache::remember('mnfurs-oidc-discovery:'.$issuer, now()->addHour(), function () use ($issuer): array {
            $discovery = Http::connectTimeout(3)
                ->timeout(10)
                ->acceptJson()
                ->get($issuer.'/.well-known/openid-configuration')
                ->throw()
                ->json();

            if (! is_array($discovery) || rtrim((string) ($discovery['issuer'] ?? ''), '/') !== $issuer) {
                throw new OidcException('The discovery document is not JSON or its issuer does not match MNFURS_OIDC_ISSUER.');
            }

            foreach (['authorization_endpoint', 'token_endpoint', 'userinfo_endpoint'] as $endpoint) {
                $isOptional = $endpoint === 'userinfo_endpoint' && ! isset($discovery[$endpoint]);

                if (! $isOptional && ! Str::startsWith((string) ($discovery[$endpoint] ?? ''), 'https://')) {
                    throw new OidcException("The discovery document has no HTTPS {$endpoint}.");
                }
            }

            return $discovery;
        });
    }

    /**
     * @param  array<string, mixed>  $discovery
     * @return array<string, mixed>
     */
    private function exchangeCode(array $discovery, string $code, string $codeVerifier): array
    {
        $clientId = config('services.mnfurs.client_id');
        $clientSecret = config('services.mnfurs.client_secret');
        $supportedMethods = $discovery['token_endpoint_auth_methods_supported'] ?? ['client_secret_basic'];

        $request = Http::connectTimeout(3)->timeout(10)->withoutRedirecting()->acceptJson()->asForm();
        $parameters = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $this->redirectUri(),
            'code_verifier' => $codeVerifier,
        ];

        if (in_array('client_secret_basic', $supportedMethods, true)) {
            $request->withBasicAuth(urlencode($clientId), urlencode($clientSecret));
        } else {
            $parameters += ['client_id' => $clientId, 'client_secret' => $clientSecret];
        }

        $tokens = $request->post($discovery['token_endpoint'], $parameters)->throw()->json();

        if (! is_array($tokens)) {
            throw new OidcException('The token endpoint did not return JSON.');
        }

        return $tokens;
    }

    /**
     * Validate the ID token's claims.
     *
     * The signature is not checked: the token comes straight from the token
     * endpoint over TLS, which OpenID Connect Core 3.1.3.7 (6) accepts instead.
     * Never pass in a token that arrived through the browser.
     *
     * @return array<string, mixed>
     */
    private function validatedIdTokenClaims(mixed $idToken, string $nonce): array
    {
        $segments = is_string($idToken) ? explode('.', $idToken) : [];
        $claims = count($segments) === 3
            ? json_decode((string) base64_decode(strtr($segments[1], '-_', '+/')), true)
            : null;

        if (! is_array($claims)) {
            throw new OidcException('The token response has no readable ID token.');
        }

        $clientId = config('services.mnfurs.client_id');
        $audiences = (array) ($claims['aud'] ?? []);

        $failure = match (true) {
            rtrim((string) ($claims['iss'] ?? ''), '/') !== rtrim(config('services.mnfurs.issuer'), '/') => 'issuer',
            ! in_array($clientId, $audiences, true) => 'audience',
            (count($audiences) > 1 || isset($claims['azp'])) && ($claims['azp'] ?? null) !== $clientId => 'authorized party',
            (int) ($claims['exp'] ?? 0) + self::CLOCK_SKEW_SECONDS <= now()->getTimestamp() => 'expiry',
            ! hash_equals($nonce, (string) ($claims['nonce'] ?? '')) => 'nonce',
            blank($claims['sub'] ?? null) => 'subject',
            default => null,
        };

        if ($failure !== null) {
            throw new OidcException("The ID token has an invalid {$failure}.");
        }

        return [...$claims, 'sub' => (string) $claims['sub']];
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
