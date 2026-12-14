<?php

namespace Kreatif\StatamicCognito\Tests;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Statamic\Contracts\Auth\User as UserContract;
use Statamic\Facades\User;
use Statamic\Facades\YAML;

/** Cognito-Login mit Benutzern als Dateien: Rollen stehen wie bisher unter „roles“ in der YAML-Datei. */
class FileUserLoginTest extends CognitoLoginTestCase
{
    protected function tearDown(): void
    {
        if ($user = User::findByEmail(self::EMAIL)) {
            $user->delete();
        }

        parent::tearDown();
    }

    protected function reload(UserContract $user): UserContract
    {
        // Aus der YAML-Datei, nicht aus dem Stache-Objekt des Logins.
        $yaml = YAML::parse(File::get($user->path()));

        return User::make()
            ->id($yaml['id'])
            ->email($user->email())
            ->preferences($yaml['preferences'] ?? [])
            ->data(Arr::except($yaml, ['id', 'preferences', 'password_hash']));
    }

    public function test_roles_are_stored_as_handles_in_the_user_file(): void
    {
        $user = $this->login($this->socialite(['super', 'editor']));

        $yaml = YAML::parse(File::get($user->path()));
        $this->assertSame(['editor'], $yaml['roles']);
        $this->assertTrue($yaml['super']);
        $this->assertSame('Cognito Login', $yaml['name']);
        $this->assertArrayNotHasKey('groups', $yaml);
    }
}
