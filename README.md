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
  CP-Sprache aus `custom:Language`
- optional: E-Mail-Domain-Whitelist (`COGNITO_ALLOWED_DOMAINS=kreatif.it`)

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
COGNITO_HOST=https://<pool-domain>.auth.eu-central-1.amazoncognito.com
COGNITO_CLIENT_ID=
COGNITO_CLIENT_SECRET=
# optional
#COGNITO_CALLBACK_URL="${APP_URL}/oauth/cognito/callback"
#COGNITO_ALLOWED_DOMAINS=kreatif.it
#COGNITO_LABEL=Kreatif-Account
```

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
