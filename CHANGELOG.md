# Changelog — kreatif/statamic-cognito

Kreatif SSO: Control-Panel-Login über AWS Cognito (Socialite) für Statamic 6

Versionierung nach [semver](https://semver.org/lang/de/): Ein **Major** bedeutet, dass ein Projekt beim
Update etwas anpassen muss (Konfiguration, Feldnamen, Blueprints). **Minor** bringt neue Funktionen
ohne Anpassung, **Patch** nur Fehlerbehebungen.

Bei jeder Änderung hier eine Zeile ergänzen, **bevor** der Tag gesetzt wird.

## [Unveröffentlicht]

Geplant als Patch **1.1.1**.

### Behoben

- CP-Login mit Benutzern in der Datenbank (`statamic.users.repository = eloquent`): Das Addon gab die
  Cognito-Gruppen als Benutzerdaten `roles` weiter, und Statamic schreibt dort jeden Datenschlüssel als Spalte.
  Wiederkehrende Benutzer scheiterten mit `SQLSTATE[42S22] Unknown column 'roles'`, neue Benutzer wurden ohne
  Rollen angelegt. Die Rollen laufen jetzt über `explicitRoles()` und landen in `role_user`. Bei Benutzern als
  Dateien ändert sich nichts: Die Rollen stehen wie bisher unter `roles` in der YAML-Datei.

**Nach dem Update:** nichts zu tun. Projekte mit eigenen Login-Callbacks für Datenbank-Benutzer (web-cms:
`App\Auth\CognitoEloquentUsers`) können sie entfernen.

## [1.1.0] — 2026-12-01

### Neu

- `COGNITO_HOST` hat einen Standard: den Kreatif-User-Pool
  `https://eu-central-13cvql8tfc.auth.eu-central-1.amazoncognito.com`. Projekte müssen den Host nicht mehr in
  der `.env` setzen. Ein gesetzter Wert hat weiter Vorrang, ein leerer Eintrag (`COGNITO_HOST=`) fällt auf den
  Standard zurück.

**Nach dem Update:** nichts zu tun. `COGNITO_HOST` kann aus der `.env` raus, wenn es auf den Kreatif-Pool zeigt.

## [1.0.2] — 2026-11-25

### Behoben

- CP-Login scheiterte unter Laravel 13 mit „The script tried to call a method on an incomplete object …
  `Kreatif\StatamicCognito\FileUser`“: Der Stache cacht Benutzer serialisiert, und Laravel 13 entpackt nur
  Klassen aus `cache.serializable_classes` (Skeleton: `false`). Das Addon meldet `FileUser` jetzt über
  `registerSerializableClasses()` an; ist `cache.serializable_classes` `null` oder `true`, ändert sich nichts.
- Voraussetzung jetzt Statamic ^6.10 (seitdem gibt es `registerSerializableClasses()`); ältere Statamic-6-
  Stände schränken das Entpacken nicht ein und bleiben auf 1.0.1.

**Nach dem Update:** Projekte, die `FileUser` selbst in `cache.serializable_classes` eingetragen haben
(investa: `AppServiceProvider::register()`), können den Eintrag entfernen. Den Cache muss niemand leeren: Die
gecachten Benutzer sind unverändert und lassen sich nach dem Update wieder entpacken.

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
