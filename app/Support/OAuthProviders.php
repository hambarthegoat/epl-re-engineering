<?php

namespace App\Support;

use App\Models\User;
use JoelButcher\Socialstream\Providers;

/**
 * Reads the Socialstream provider list and reports, per provider, whether the
 * server has credentials for it and whether a given user has connected it.
 */
final class OAuthProviders
{
    /**
     * @return list<array{id: string, label: string, configured: bool, connected: bool}>
     */
    public function statusFor(User $user): array
    {
        $connected = $user->connectedAccounts()->pluck('provider')
            ->map(fn (mixed $provider): string => (string) $provider)
            ->all();

        return array_map(fn (string $provider): array => [
            'id' => $provider,
            'label' => Providers::name($provider),
            'configured' => $this->isConfigured($provider),
            'connected' => in_array($provider, $connected, true),
        ], $this->ids());
    }

    /**
     * Provider ids from config, which may list plain strings or arrays with an `id` key.
     *
     * @return list<string>
     */
    public function ids(): array
    {
        $ids = array_map(
            static fn (mixed $provider): string => is_array($provider) ? (string) ($provider['id'] ?? '') : (string) $provider,
            (array) config('socialstream.providers', []),
        );

        return array_values(array_filter($ids));
    }

    private function isConfigured(string $provider): bool
    {
        return filled(config("services.{$provider}.client_id"))
            && filled(config("services.{$provider}.client_secret"));
    }
}
