<?php

use App\Models\User;
use App\Support\OAuthProviders;

it('reads provider ids from plain strings and from arrays with an id key', function () {
    config()->set('socialstream.providers', ['github', ['id' => 'google', 'label' => 'Google'], '', ['label' => 'no id']]);

    expect((new OAuthProviders())->ids())->toBe(['github', 'google']);
});

it('reports configured and connected state per provider', function () {
    config()->set('socialstream.providers', ['github', 'google']);
    config()->set('services.github', ['client_id' => 'id', 'client_secret' => 'secret']);
    config()->set('services.google', ['client_id' => null, 'client_secret' => null]);

    $user = User::factory()->create();
    $user->connectedAccounts()->create([
        'provider' => 'google',
        'provider_id' => 'g-1',
        'token' => 'token',
    ]);

    $status = (new OAuthProviders())->statusFor($user);

    expect(array_column($status, 'id'))->toBe(['github', 'google'])
        ->and($status[0])->toMatchArray(['configured' => true, 'connected' => false])
        ->and($status[1])->toMatchArray(['configured' => false, 'connected' => true])
        ->and($status[0]['label'])->toBeString()->not->toBe('');
});

it('returns an empty list when no providers are configured', function () {
    config()->set('socialstream.providers', []);

    expect((new OAuthProviders())->statusFor(User::factory()->create()))->toBe([]);
});
