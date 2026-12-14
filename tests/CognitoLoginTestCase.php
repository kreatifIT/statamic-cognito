<?php

namespace Kreatif\StatamicCognito\Tests;

use Illuminate\Support\Facades\File;
use SocialiteProviders\Manager\OAuth2\User as SocialiteUser;
use Statamic\Contracts\Auth\User as UserContract;
use Statamic\Facades\OAuth;
use Statamic\OAuth\Provider;

/**
 * Cognito-Login wie im OAuthController: bekannter Benutzer → mergeUser(), sonst createUser().
 * Die Tests hier laufen für Datei- und Datenbank-Benutzer; die Unterklassen legen das Repository fest
 * und prüfen, wo die Rollen landen.
 */
abstract class CognitoLoginTestCase extends TestCase
{
    protected const EMAIL = 'cognito-login@kreatif.test';

    protected string $rolesPath;

    protected function resolveApplicationConfiguration($app)
    {
        parent::resolveApplicationConfiguration($app);

        $app['config']->set('statamic.oauth.enabled', true);

        // Rollen „editor“ und „reviewer“ gibt es im Projekt, „marketing“ nicht (ohne Facades: noch nicht gebootet).
        $this->rolesPath = sys_get_temp_dir().'/statamic-cognito-roles-'.uniqid();
        mkdir($this->rolesPath);
        file_put_contents($this->rolesPath.'/roles.yaml', "editor:\n  title: Editor\nreviewer:\n  title: Reviewer\n");

        // Vollständig setzen: Statamic mischt seine config/users.php nur auf oberster Ebene darunter.
        $paths = ['roles' => $this->rolesPath.'/roles.yaml', 'groups' => $this->rolesPath.'/groups.yaml'];
        $app['config']->set('statamic.users.repositories', [
            'file' => ['driver' => 'file', 'paths' => $paths],
            'eloquent' => ['driver' => 'eloquent', 'paths' => $paths],
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        File::delete($this->oauthIdsPath());
    }

    protected function tearDown(): void
    {
        File::delete($this->oauthIdsPath());
        File::deleteDirectory($this->rolesPath);

        parent::tearDown();
    }

    /** Ein Cognito-Benutzer, dessen Access-Token die Gruppen als cognito:groups trägt. */
    protected function socialite(array $groups, array $raw = []): SocialiteUser
    {
        $payload = rtrim(strtr(base64_encode(json_encode(['cognito:groups' => $groups])), '+/', '-_'), '=');

        return (new SocialiteUser)
            ->setRaw(array_merge(['sub' => 'cognito-sub-1', 'email' => self::EMAIL, 'name' => 'Cognito Login'], $raw))
            ->map(['id' => 'cognito-sub-1', 'email' => self::EMAIL, 'name' => 'Cognito Login'])
            ->setToken("header.{$payload}.signature");
    }

    /** Ablauf aus Statamic\Http\Controllers\OAuthController::handleProviderCallback(). */
    protected function login(SocialiteUser $socialite): UserContract
    {
        $provider = $this->provider();

        if ($user = $provider->findUser($socialite)) {
            return $provider->mergeUser($user, $socialite);
        }

        return $provider->createUser($socialite);
    }

    protected function provider(): Provider
    {
        return OAuth::provider('cognito');
    }

    /** Benutzer neu aus dem Speicher laden, nicht aus dem Objekt des Logins. */
    abstract protected function reload(UserContract $user): UserContract;

    public function test_new_user_gets_super_and_existing_roles_from_cognito_groups(): void
    {
        $user = $this->login($this->socialite(['super', 'editor', 'marketing']));

        $user = $this->reload($user);
        $this->assertSame(self::EMAIL, $user->email());
        $this->assertSame('Cognito Login', $user->name());
        $this->assertTrue($user->isSuper());
        $this->assertSame(['editor'], $user->explicitRoles()->keys()->all());
    }

    public function test_returning_user_roles_follow_cognito_groups(): void
    {
        $this->login($this->socialite(['editor']));

        $user = $this->login($this->socialite(['reviewer']));

        $user = $this->reload($user);
        $this->assertFalse($user->isSuper());
        $this->assertSame(['reviewer'], $user->explicitRoles()->keys()->all());
    }

    public function test_returning_user_loses_roles_removed_in_cognito(): void
    {
        $this->login($this->socialite(['editor', 'reviewer']));

        $user = $this->login($this->socialite([]));

        $this->assertSame([], $this->reload($user)->explicitRoles()->keys()->all());
    }

    public function test_locale_claim_becomes_cp_preference(): void
    {
        $user = $this->login($this->socialite(['editor'], ['custom:Language' => 'it']));

        $this->assertSame('it', $this->reload($user)->getPreference('locale'));
    }

    public function test_roles_are_never_passed_as_user_data(): void
    {
        $user = $this->login($this->socialite(['editor']));

        $data = $this->provider()->userData($this->socialite(['reviewer']), $user);

        $this->assertSame(['name' => 'Cognito Login', 'super' => false], $data);
    }

    private function oauthIdsPath(): string
    {
        return storage_path('statamic/oauth/cognito.php');
    }
}
