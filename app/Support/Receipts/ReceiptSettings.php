<?php

/*
 * ReceiptSettings.php
 *
 * This file is part of Firefly III (https://github.com/firefly-iii).
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

declare(strict_types=1);

namespace FireflyIII\Support\Receipts;

use FireflyIII\Support\Facades\Preferences;
use FireflyIII\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Provider, API key and model of one user. The user's own choice (saved from the scan panel)
 * wins over the server-wide values in .env. API keys are stored encrypted with the APP_KEY and
 * never leave the server again: the browser only gets the last four characters.
 */
final readonly class ReceiptSettings
{
    public const string PREF_PROVIDER = 'receipt_scan_provider';
    public const string PREF_MODEL    = 'receipt_scan_model';
    public const string PREF_KEY         = 'receipt_scan_key_'; // + provider
    public const string PREF_UNAVAILABLE = 'receipt_scan_unavailable_'; // + provider

    public function __construct(private User $user) {}

    public static function providers(): array
    {
        return array_keys((array) config('receipts.providers'));
    }

    public function provider(): string
    {
        $chosen = (string) Preferences::getForUser($this->user, self::PREF_PROVIDER, null)?->data;
        if (in_array($chosen, self::providers(), true)) {
            return $chosen;
        }
        $default = (string) config('receipts.provider');

        return in_array($default, self::providers(), true) ? $default : self::providers()[0];
    }

    /**
     * @return array{0: string, 1: string} the key and where it comes from: "user", "server" or "none".
     */
    public function key(?string $provider = null): array
    {
        $provider ??= $this->provider();
        $stored     = (string) Preferences::getForUser($this->user, self::PREF_KEY.$provider, null)?->data;
        if ('' !== $stored) {
            try {
                return [Crypt::decryptString($stored), 'user'];
            } catch (DecryptException) {
                // APP_KEY changed: the key is lost, the user has to enter it again.
            }
        }
        $server     = (string) config(sprintf('receipts.providers.%s.key', $provider));

        return '' !== $server ? [$server, 'server'] : ['', 'none'];
    }

    public function model(): string
    {
        $chosen = (string) Preferences::getForUser($this->user, self::PREF_MODEL, null)?->data;

        return '' !== $chosen ? $chosen : (string) config(sprintf('receipts.providers.%s.model', $this->provider()));
    }

    public function setProvider(string $provider): void
    {
        if ($provider !== $this->provider()) {
            // a model of the other provider makes no sense any more.
            Preferences::setForUser($this->user, self::PREF_MODEL, null);
        }
        Preferences::setForUser($this->user, self::PREF_PROVIDER, $provider);
    }

    public function setKey(string $provider, string $key): void
    {
        Preferences::setForUser($this->user, self::PREF_KEY.$provider, '' === $key ? null : Crypt::encryptString($key));
    }

    public function setModel(string $model): void
    {
        Preferences::setForUser($this->user, self::PREF_MODEL, '' === $model ? null : $model);
    }

    /**
     * Models the provider refused with "no longer available" for this user's key. The providers
     * still list retired models, so this is the only way to keep them out of the dropdown.
     *
     * @return array<int, string>
     */
    public function unavailableModels(): array
    {
        $list = Preferences::getForUser($this->user, self::PREF_UNAVAILABLE.$this->provider(), null)?->data;

        return is_array($list) ? array_values(array_filter($list, 'is_string')) : [];
    }

    public function markUnavailable(string $model): void
    {
        $list   = $this->unavailableModels();
        $list[] = $model;
        Preferences::setForUser($this->user, self::PREF_UNAVAILABLE.$this->provider(), array_values(array_unique($list)));
        if ($model === $this->model()) {
            $this->setModel('');
        }
    }

    public function summary(): array
    {
        $providers = [];
        foreach ((array) config('receipts.providers') as $id => $info) {
            [$key, $source]   = $this->key($id);
            $providers[]      = [
                'id'         => $id,
                'name'       => $info['name'],
                'key_source' => $source,
                'key_hint'   => '' === $key ? null : '••••'.mb_substr($key, -4),
                'key_url'    => $info['key_url'],
                'price_url'  => $info['price_url'],
            ];
        }

        return [
            'provider'  => $this->provider(),
            'model'     => $this->model(),
            'providers' => $providers,
        ];
    }
}
