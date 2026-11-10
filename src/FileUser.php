<?php

namespace Kreatif\StatamicCognito;

use Statamic\Auth\File\User;

/**
 * Cognito-Benutzer haben kein Passwort. Laravel prüft das „Angemeldet bleiben"-Cookie in
 * SessionGuard::userFromRecaller() mit hash_equals($userPassword, ...) und wirft bei null einen
 * TypeError – mit einem nicht passenden Cookie lieferte dann jede Seite (auch das Frontend) 500.
 * '' verhält sich sonst wie null: passende Cookies bleiben gültig, Passwort-Login schlägt weiter fehl.
 */
class FileUser extends User
{
    public function getAuthPassword()
    {
        return parent::getAuthPassword() ?? '';
    }
}
