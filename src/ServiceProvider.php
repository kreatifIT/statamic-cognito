<?php

namespace Kreatif\StatamicCognito;

use Illuminate\Support\Facades\Event;
use SocialiteProviders\Cognito\Provider as CognitoProvider;
use SocialiteProviders\Manager\OAuth2\User as SocialiteUser;
use SocialiteProviders\Manager\SocialiteWasCalled;
use Statamic\Contracts\Auth\User as UserContract;
use Statamic\Facades\OAuth;
use Statamic\Facades\User;
use Statamic\Providers\AddonServiceProvider;

class ServiceProvider extends AddonServiceProvider
{
    public function register()
    {
        parent::register();

        $this->registerUserClass();
    }

    /**
     * Eigene File-User-Klasse ohne null-Passwort (siehe FileUser). Statamic bindet seine Klasse
     * erst beim ersten Zugriff auf das User-Repository und nur, wenn noch nichts gebunden ist –
     * eine Bindung im Projekt (AppServiceProvider, registriert nach den Paketen) gewinnt weiterhin.
     */
    protected function registerUserClass(): void
    {
        if (config('statamic.users.repository') !== 'file' || $this->app->bound(UserContract::class)) {
            return;
        }

        $this->app->bind(UserContract::class, FileUser::class);

        // Der Stache cacht Benutzer serialisiert. Laravel 13 entpackt nur Klassen aus
        // cache.serializable_classes – sonst wird jeder Benutzer zu __PHP_Incomplete_Class und der
        // CP-Login scheitert. Ohne Einschränkung (null/true) tut Statamics Methode nichts.
        $this->registerSerializableClasses([FileUser::class]);
    }

    public function bootAddon(): void
    {
        $this->bootServiceConfig();
        $this->registerSocialiteProvider();

        if (! config('statamic.oauth.enabled')) {
            return;
        }

        $this->registerOAuthProvider();
        $this->bootUserMapping();
    }

    /** services.cognito aus der Addon-Config befüllen – explizite Projektwerte gewinnen. */
    protected function bootServiceConfig(): void
    {
        $defaults = (array) config('statamic-cognito.service', []);
        $project = (array) config('services.cognito', []);

        config(['services.cognito' => array_merge($defaults, array_filter($project, fn ($v) => $v !== null && $v !== ''))]);
    }

    protected function registerSocialiteProvider(): void
    {
        Event::listen(SocialiteWasCalled::class, function (SocialiteWasCalled $event) {
            $event->extendSocialite('cognito', CognitoProvider::class);
        });
    }

    /** 'cognito' in statamic.oauth.providers eintragen, falls das Projekt es nicht selbst tut. */
    protected function registerOAuthProvider(): void
    {
        $providers = (array) config('statamic.oauth.providers', []);

        if (array_key_exists('cognito', $providers) || in_array('cognito', $providers, true)) {
            return;
        }

        $providers['cognito'] = config('statamic-cognito.label', 'Kreatif-Account');
        config(['statamic.oauth.providers' => $providers]);
    }

    protected function bootUserMapping(): void
    {
        $provider = OAuth::provider('cognito');
        if (! $provider) {
            return;
        }

        // Bestehender User: Daten + Preferences aktualisieren
        $provider->withUserData(function (SocialiteUser $socialite, $user) {
            $mapped = CognitoUser::map($socialite);
            if ($user && $mapped['preferences']) {
                $user->preferences($mapped['preferences']);
            }

            return $mapped['data'];
        });

        // Neuer User
        $provider->withUser(function (SocialiteUser $socialite) {
            $mapped = CognitoUser::map($socialite);
            $user = User::make()->email($socialite->getEmail())->data($mapped['data']);
            if ($mapped['preferences']) {
                $user->preferences($mapped['preferences']);
            }

            return $user;
        });
    }
}
