<?php

namespace Kreatif\StatamicCognito\Tests;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Kreatif\StatamicCognito\FileUser;
use Kreatif\StatamicCognito\ServiceProvider;
use Statamic\Contracts\Auth\User as UserContract;
use Statamic\Facades\User;

/**
 * Cognito-Benutzer haben kein Passwort. Ohne FileUser wirft Laravel 12 bei einem nicht passenden
 * Remember-Cookie in SessionGuard::userFromRecaller() einen TypeError (hash_equals mit null, Zeile 239).
 * Laravel 13 bricht dort stattdessen ab und meldet auch bei passendem Cookie ab – beides deckt der Test ab.
 * Den TypeError reproduziert nur ein Lauf mit Laravel 12: composer update -W --with orchestra/testbench:^10.0
 */
class RememberCookieTest extends TestCase
{
    private const EMAIL = 'cognito-user@example.test';

    protected function defineRoutes($router)
    {
        Route::middleware('web')->get('/remember-cookie-test', fn () => Auth::guard('web')->check() ? 'user' : 'guest');
    }

    protected function tearDown(): void
    {
        if ($user = User::findByEmail(self::EMAIL)) {
            // Statamic löscht die Meta-Datei (remember_token) nicht mit.
            @unlink(storage_path("statamic/users/{$user->id()}.yaml"));
            $user->delete();
        }

        parent::tearDown();
    }

    private function passwordlessUserWithRememberToken(): UserContract
    {
        $user = User::make()->email(self::EMAIL);
        $user->save();
        $user->setRememberToken('test-token');

        return $user;
    }

    private function recaller(UserContract $user, string $hash): string
    {
        return $user->id().'|test-token|'.$hash;
    }

    public function test_file_users_are_bound_to_the_package_class(): void
    {
        $user = User::make()->email(self::EMAIL);

        $this->assertInstanceOf(FileUser::class, $user);
        $this->assertSame('', $user->getAuthPassword());
    }

    public function test_mismatching_remember_cookie_of_passwordless_user_is_ignored(): void
    {
        $user = $this->passwordlessUserWithRememberToken();

        $this->withCookie(Auth::guard('web')->getRecallerName(), $this->recaller($user, 'not-the-right-hash'))
            ->get('/remember-cookie-test')
            ->assertOk()
            ->assertSee('guest');
    }

    public function test_matching_remember_cookie_of_passwordless_user_still_logs_in(): void
    {
        $user = $this->passwordlessUserWithRememberToken();
        $guard = Auth::guard('web');

        $this->withCookie($guard->getRecallerName(), $this->recaller($user, $guard->hashPasswordForCookie('')))
            ->get('/remember-cookie-test')
            ->assertOk()
            ->assertSee('user');
    }

    public function test_password_login_of_passwordless_user_still_fails(): void
    {
        $this->passwordlessUserWithRememberToken();

        $this->assertFalse(Auth::guard('web')->attempt(['email' => self::EMAIL, 'password' => '']));
    }

    public function test_project_binding_is_kept(): void
    {
        $this->app->bind(UserContract::class, ProjectUser::class);

        (new ServiceProvider($this->app))->register();

        $this->assertInstanceOf(ProjectUser::class, $this->app->make(UserContract::class));
    }
}
