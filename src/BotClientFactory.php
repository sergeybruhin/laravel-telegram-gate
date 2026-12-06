<?php

declare(strict_types=1);

namespace SergeyBruhin\Telegram;

use GuzzleHttp\Client;
use Telegram\Bot\Api;

final class BotClientFactory
{
    public static function make(string $token, ?string $proxy): Api
    {
        $proxy = trim((string) $proxy);
        $client = new Client($proxy === '' ? [] : ['proxy' => $proxy]);

        return new Api($token, false, new RedactingHttpClient($client));
    }
}
