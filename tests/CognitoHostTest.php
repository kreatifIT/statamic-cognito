<?php

namespace Kreatif\StatamicCognito\Tests;

/**
 * COGNITO_HOST hat einen Standard (Kreatif-User-Pool). Ein gesetzter Wert in der .env gewinnt, ein leerer
 * Eintrag (`COGNITO_HOST=` aus alten .env.example-Vorlagen) fällt auf den Standard zurück.
 */
class CognitoHostTest extends TestCase
{
    private const DEFAULT_HOST = 'https://eu-central-13cvql8tfc.auth.eu-central-1.amazoncognito.com';

    protected function tearDown(): void
    {
        $this->setEnv(null);

        parent::tearDown();
    }

    public function test_host_defaults_to_kreatif_user_pool(): void
    {
        $this->setEnv(null);
        $this->refreshApplication();

        $this->assertSame(self::DEFAULT_HOST, config('statamic-cognito.service.host'));
        $this->assertSame(self::DEFAULT_HOST, config('services.cognito.host'));
    }

    public function test_empty_env_value_falls_back_to_default(): void
    {
        $this->setEnv('');
        $this->refreshApplication();

        $this->assertSame(self::DEFAULT_HOST, config('services.cognito.host'));
    }

    public function test_env_value_overrides_default(): void
    {
        $this->setEnv('https://other-pool.auth.eu-west-1.amazoncognito.com');
        $this->refreshApplication();

        $this->assertSame('https://other-pool.auth.eu-west-1.amazoncognito.com', config('statamic-cognito.service.host'));
        $this->assertSame('https://other-pool.auth.eu-west-1.amazoncognito.com', config('services.cognito.host'));
    }

    public function test_project_services_config_still_wins(): void
    {
        $this->setEnv(null);
        $this->refreshApplication();

        config(['services.cognito' => ['host' => 'https://project.auth.eu-central-1.amazoncognito.com']]);
        (fn () => $this->bootServiceConfig())->call($this->app->getProvider(\Kreatif\StatamicCognito\ServiceProvider::class));

        $this->assertSame('https://project.auth.eu-central-1.amazoncognito.com', config('services.cognito.host'));
    }

    private function setEnv(?string $value): void
    {
        if ($value === null) {
            putenv('COGNITO_HOST');
            unset($_ENV['COGNITO_HOST'], $_SERVER['COGNITO_HOST']);

            return;
        }

        putenv("COGNITO_HOST={$value}");
        $_ENV['COGNITO_HOST'] = $value;
        $_SERVER['COGNITO_HOST'] = $value;
    }
}
