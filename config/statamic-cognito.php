<?php

/*
|--------------------------------------------------------------------------
| Kreatif Cognito SSO
|--------------------------------------------------------------------------
| Alles env-gesteuert. Aktiv, sobald STATAMIC_OAUTH_ENABLED=true und
| COGNITO_CLIENT_ID / COGNITO_CLIENT_SECRET gesetzt sind. COGNITO_HOST ist
| optional: ohne (oder mit leerem) Eintrag gilt der Kreatif-User-Pool.
| Das Addon trägt den Provider selbst in statamic.oauth.providers ein und
| füllt services.cognito – im Projekt ist keine weitere Config nötig.
*/

return [

    // Beschriftung des Login-Buttons im CP
    'label' => env('COGNITO_LABEL', 'Kreatif-Account'),

    // Socialite-Provider-Config (landet in services.cognito, Projektwerte gewinnen)
    'service' => [
        // Kreatif-User-Pool als Standard; ein gesetztes COGNITO_HOST gewinnt, ein leeres nicht
        'host' => env('COGNITO_HOST') ?: 'https://eu-central-13cvql8tfc.auth.eu-central-1.amazoncognito.com',
        'client_id' => env('COGNITO_CLIENT_ID'),
        'client_secret' => env('COGNITO_CLIENT_SECRET'),
        // aws.cognito.signin.user.admin liefert die cognito:groups im Access-Token
        'scope' => explode(',', env('COGNITO_LOGIN_SCOPE', 'openid,profile,email,aws.cognito.signin.user.admin')),
        'redirect' => env('COGNITO_CALLBACK_URL', rtrim((string) env('APP_URL'), '/').'/oauth/cognito/callback'),
        'logout_uri' => env('COGNITO_SIGN_OUT_URL', rtrim((string) env('APP_URL'), '/').'/oauth/cognito/callback'),
    ],

    // Cognito-Gruppe, die den Statamic-Super-User ergibt
    'super_group' => env('COGNITO_SUPER_GROUP', 'super'),

    // Übrige Cognito-Gruppen werden 1:1 als Statamic-Rollen-Handles übernommen …
    'sync_roles' => true,
    // … aber nur, wenn die Rolle im Projekt existiert (resources/users/roles.yaml)
    'only_existing_roles' => true,

    // Cognito-Attribut, aus dem die CP-Sprache des Users gelesen wird (leer = ignorieren)
    'locale_claim' => env('COGNITO_LOCALE_CLAIM', 'custom:Language'),

    // Nur E-Mail-Adressen dieser Domains dürfen sich anmelden (leer = alle Pool-User)
    'allowed_domains' => array_values(array_filter(explode(',', (string) env('COGNITO_ALLOWED_DOMAINS', '')))),

];
