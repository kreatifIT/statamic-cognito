# kreatif/statamic-cognito

Kreatif-SSO für das Statamic-Control-Panel: Login über AWS Cognito (Socialite-Provider
`socialiteproviders/cognito`). Ersetzt den bisher je Projekt kopierten `bootCognitoOAuth()`-Block
im `AppServiceProvider`.

## Was das Addon macht

- registriert den Socialite-Provider `cognito`
- befüllt `services.cognito` aus `config/statamic-cognito.php` (alles env-gesteuert)
- trägt `cognito` als Provider in `statamic.oauth.providers` ein (Label „Kreatif-Account")
- mappt den Cognito-User auf den Statamic-User: Name, `super` aus der Gruppe `super`,
  übrige `cognito:groups` als Rollen (nur wenn die Rolle im Projekt existiert),
  CP-Sprache aus `custom:Language`. Geht mit Benutzern als Dateien und in der Datenbank
  (`statamic.users.repository = eloquent`, Rollen dort in `role_user`)
- optional: E-Mail-Domain-Whitelist (`COGNITO_ALLOWED_DOMAINS=kreatif.it`)
- bindet beim File-Repository eine eigene User-Klasse (`FileUser`), die statt `null` ein leeres
  Passwort liefert – sonst bricht Laravel 12 bei Cognito-Konten mit nicht passendem
  „Angemeldet bleiben"-Cookie auf jeder Seite mit 500 ab. Bindet das Projekt
  `Statamic\Contracts\Auth\User` selbst, bleibt dessen Klasse.

## Installation im Projekt

```json
"repositories": [{ "type": "path", "url": "addons/kreatif/statamic-cognito" }],
"require": { "kreatif/statamic-cognito": "*@dev" }
```

```bash
composer update kreatif/statamic-cognito
```

`.env`:

```
STATAMIC_OAUTH_ENABLED=true
COGNITO_CLIENT_ID=
COGNITO_CLIENT_SECRET=
# optional
#COGNITO_HOST=https://<pool-domain>.auth.eu-central-1.amazoncognito.com
#COGNITO_CALLBACK_URL="${APP_URL}/oauth/cognito/callback"
#COGNITO_ALLOWED_DOMAINS=kreatif.it
#COGNITO_LABEL=Kreatif-Account
```

`COGNITO_HOST` muss nicht gesetzt werden: Standard ist der Kreatif-User-Pool
`https://eu-central-13cvql8tfc.auth.eu-central-1.amazoncognito.com`. Ein gesetzter Wert in der `.env`
hat Vorrang, ein leerer Eintrag (`COGNITO_HOST=`) gilt als nicht gesetzt.

Im Cognito App-Client muss die Callback-URL `https://<domain>/oauth/cognito/callback` je Umgebung
(lokal, Staging, Production) eingetragen sein. `config/statamic/oauth.php` braucht **keinen** Eintrag
für `cognito`, `config/services.php` **keinen** `cognito`-Block.

Config veröffentlichen (optional): `php artisan vendor:publish --tag=statamic-cognito-config`.

## Cognito-Gruppen → Statamic

| Cognito-Gruppe | Statamic |
|---|---|
| `super` | Super-User |
| `<handle>` | Rolle `<handle>` aus `resources/users/roles.yaml` (sonst ignoriert) |

E-Mail/Passwort-Login bleibt parallel aktiv (`email_login_enabled`), damit Kunden-Redakteure ohne
Cognito arbeiten können.

## Update

Beim Update auf 1.0.1 (oder höher von 1.0.0 aus) `php please stache:clear` ausführen: Die User-Klasse
wechselt, Benutzer im Stache haben sonst die alte Klasse.

## Tests

```bash
composer install
composer test
```

Den Remember-Cookie-Fehler reproduziert nur Laravel 12:
`composer update -W --with orchestra/testbench:^10.0`.
