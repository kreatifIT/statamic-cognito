<?php

namespace Kreatif\StatamicCognito\Tests;

use Kreatif\StatamicCognito\ServiceProvider;
use Statamic\Testing\AddonTestCase;

abstract class TestCase extends AddonTestCase
{
    protected string $addonServiceProvider = ServiceProvider::class;

    /**
     * Wie im Projekt: Die Config steht, bevor die Provider registriert werden. getEnvironmentSetUp()
     * liefe erst danach – dort sähe ServiceProvider::register() noch Statamics Standard 'eloquent'.
     */
    protected function resolveApplicationConfiguration($app)
    {
        parent::resolveApplicationConfiguration($app);

        $app['config']->set('statamic.users.repository', 'file');
        $app['config']->set('auth.providers.users.driver', 'statamic');
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
    }
}
