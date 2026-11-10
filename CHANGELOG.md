# Changelog — kreatif/statamic-cognito

Kreatif SSO: Control-Panel-Login über AWS Cognito (Socialite) für Statamic 6

Versionierung nach [semver](https://semver.org/lang/de/): Ein **Major** bedeutet, dass ein Projekt beim
Update etwas anpassen muss (Konfiguration, Feldnamen, Blueprints). **Minor** bringt neue Funktionen
ohne Anpassung, **Patch** nur Fehlerbehebungen.

Bei jeder Änderung hier eine Zeile ergänzen, **bevor** der Tag gesetzt wird.

## [Unveröffentlicht]

## [1.0.1] — 2026-11-10

### Behoben

- 500 auf jeder Seite (auch im Frontend) für Cognito-Benutzer ohne Passwort, sobald nach Ablauf der
  Sitzung ein nicht passendes „Angemeldet bleiben"-Cookie geprüft wird: Laravel 12 ruft in
  `SessionGuard::userFromRecaller()` `hash_equals()` mit `null` auf (TypeError). Das Addon bindet beim
  File-Repository jetzt `Kreatif\StatamicCognito\FileUser` (Passwort `''` statt `null`); passende Cookies
  bleiben gültig, der Passwort-Login für diese Konten schlägt weiter fehl. Eine eigene Bindung von
  `Statamic\Contracts\Auth\User` im Projekt hat Vorrang.

**Nach dem Update:** `php please stache:clear` – Benutzer im Stache haben sonst noch die alte Klasse.
Projekte mit eigener Klasse für denselben Zweck (Athesia: `App\Auth\FileUser` und die Bindung im
`AppServiceProvider`) können sie entfernen.

## [1.0.0] — 2026-09-16

Erste eigenständige Veröffentlichung. Vorher lag der Code als Kopie in jedem Projekt.

Voraussetzungen: PHP ^8.3, Statamic ^6.0.
