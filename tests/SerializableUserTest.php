<?php

namespace Kreatif\StatamicCognito\Tests;

use Illuminate\Support\Facades\File;
use Kreatif\StatamicCognito\FileUser;
use Statamic\Facades\Stache;
use Statamic\Facades\User;

/**
 * Der Stache cacht Benutzer serialisiert. Laravel 13 entpackt nur Klassen aus cache.serializable_classes
 * (Skeleton: false). Ohne Eintrag kam FileUser als __PHP_Incomplete_Class aus dem Cache und der CP-Login
 * scheiterte mit „The script tried to call a method on an incomplete object“.
 */
class SerializableUserTest extends TestCase
{
    private const EMAIL = 'cached-user@example.test';

    private string $cachePath;

    protected function resolveApplicationConfiguration($app)
    {
        parent::resolveApplicationConfiguration($app);

        $this->cachePath = sys_get_temp_dir().'/statamic-cognito-cache-'.uniqid();

        // Wie im Laravel-13-Skeleton und im Projekt: Datei-Cache, nur freigegebene Klassen.
        $app['config']->set('cache.default', 'file');
        $app['config']->set('cache.stores.file.path', $this->cachePath);
        $app['config']->set('cache.serializable_classes', false);
    }

    protected function tearDown(): void
    {
        if ($user = User::findByEmail(self::EMAIL)) {
            $user->delete();
        }

        File::deleteDirectory($this->cachePath);

        parent::tearDown();
    }

    public function test_file_user_is_registered_as_serializable_class(): void
    {
        $this->assertContains(FileUser::class, config('cache.serializable_classes'));
    }

    public function test_cached_user_round_trips_through_the_stache_cache(): void
    {
        $user = User::make()->email(self::EMAIL)->data(['name' => 'Cached User']);
        $user->save();

        $store = Stache::cacheStore();
        $store->forever('cognito-test-user', $user);
        $cached = $store->get('cognito-test-user');

        $this->assertInstanceOf(FileUser::class, $cached);
        $this->assertSame(self::EMAIL, $cached->email());
        $this->assertSame('Cached User', $cached->get('name'));
        $this->assertSame('', $cached->getAuthPassword());
    }
}
