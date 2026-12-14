<?php

namespace Kreatif\StatamicCognito\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Kreatif\StatamicCognito\FileUser;
use Statamic\Auth\Eloquent\User as EloquentUser;
use Statamic\Contracts\Auth\User as UserContract;
use Statamic\Facades\Blink;
use Statamic\Facades\User;

/**
 * Cognito-Login mit Benutzern in der Datenbank (statamic.users.repository = eloquent). Dort wird jeder
 * Datenschlüssel zur Spalte; Rollen liegen in role_user. Bis 1.1.0 brach der Login mit „Unknown column
 * 'roles'“ ab, neue Benutzer bekamen keine Rollen.
 */
class DatabaseUserLoginTest extends CognitoLoginTestCase
{
    protected function resolveApplicationConfiguration($app)
    {
        parent::resolveApplicationConfiguration($app);

        $this->useDatabaseUsers($app);
        $app['config']->set('auth.providers.users.model', DatabaseUserModel::class);
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
    }

    /** AddonTestCase setzt hier wieder 'file' – im Projekt steht 'eloquent'. */
    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        $this->useDatabaseUsers($app);
    }

    private function useDatabaseUsers($app): void
    {
        $app['config']->set('statamic.users.repository', 'eloquent');
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Wie die Stubs von „php please auth:migration“
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->boolean('super')->default(false);
            $table->string('avatar')->nullable();
            $table->json('preferences')->nullable();
            $table->timestamp('last_login')->nullable();
        });

        Schema::create('role_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role_id');
        });

        Schema::create('group_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('group_id');
        });
    }

    protected function reload(UserContract $user): UserContract
    {
        Blink::flush();

        return User::find($user->id());
    }

    public function test_users_come_from_the_database(): void
    {
        $user = User::make();

        $this->assertInstanceOf(EloquentUser::class, $user);
        $this->assertNotInstanceOf(FileUser::class, $user);
    }

    public function test_roles_are_stored_in_role_user(): void
    {
        $user = $this->login($this->socialite(['super', 'editor', 'reviewer']));

        $this->assertSame(
            ['editor', 'reviewer'],
            DB::table('role_user')->where('user_id', $user->id())->orderBy('role_id')->pluck('role_id')->all()
        );
        $this->assertSame(1, DB::table('users')->where('email', self::EMAIL)->where('super', true)->count());
    }
}
