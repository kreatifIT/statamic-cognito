<?php

namespace Kreatif\StatamicCognito;

use Illuminate\Support\Str;
use SocialiteProviders\Manager\OAuth2\User as SocialiteUser;
use Statamic\Facades\Role;

/**
 * Übersetzt den Socialite-/Cognito-User in Statamic-User-Daten.
 * Rollen und Super-Flag kommen aus den cognito:groups des Access-Tokens.
 */
class CognitoUser
{
    /** @return array{data: array, preferences: array} */
    public static function map(SocialiteUser $socialite): array
    {
        static::assertAllowed($socialite);

        $claims = static::claims($socialite);
        $groups = array_values(array_filter((array) ($claims['cognito:groups'] ?? []), 'is_string'));

        $superGroup = (string) config('statamic-cognito.super_group', 'super');
        $isSuper = in_array($superGroup, $groups, true);

        $roles = [];
        if (config('statamic-cognito.sync_roles', true)) {
            $roles = array_values(array_diff($groups, [$superGroup]));
            if (config('statamic-cognito.only_existing_roles', true)) {
                $roles = array_values(array_filter($roles, fn ($handle) => Role::find($handle) !== null));
            }
        }

        $data = [
            'name' => $socialite->getName() ?: ($socialite->user['name'] ?? $socialite->getEmail()),
            'super' => $isSuper,
            'roles' => $roles,
        ];

        $preferences = [];
        $localeClaim = (string) config('statamic-cognito.locale_claim', '');
        if ($localeClaim !== '' && ! empty($socialite->user[$localeClaim])) {
            $preferences['locale'] = $socialite->user[$localeClaim];
        }

        return ['data' => $data, 'preferences' => $preferences];
    }

    /** Payload des Access-Tokens (JWT) ohne Signaturprüfung – das Token kommt direkt von Cognito. */
    public static function claims(SocialiteUser $socialite): array
    {
        $parts = explode('.', (string) $socialite->token);
        if (count($parts) < 2) {
            return [];
        }

        $payload = base64_decode(strtr($parts[1], '-_', '+/'), true);
        $claims = $payload ? json_decode($payload, true) : null;

        return is_array($claims) ? $claims : [];
    }

    protected static function assertAllowed(SocialiteUser $socialite): void
    {
        $domains = (array) config('statamic-cognito.allowed_domains', []);
        if ($domains === []) {
            return;
        }

        $email = Str::lower((string) $socialite->getEmail());
        foreach ($domains as $domain) {
            if (Str::endsWith($email, '@'.Str::lower(trim($domain)))) {
                return;
            }
        }

        abort(403, 'Diese E-Mail-Domain ist für den CP-Login nicht freigegeben.');
    }
}
