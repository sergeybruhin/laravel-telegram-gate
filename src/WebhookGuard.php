<?php

declare(strict_types=1);

namespace SergeyBruhin\Telegram;

use Closure;

final class WebhookGuard
{
    public static function authenticates(string $secret, string $provided): bool
    {
        return $secret !== '' && hash_equals($secret, $provided);
    }

    public static function shouldDispatch(mixed $updateId, Closure $cacheAdd): bool
    {
        return $updateId === null || $cacheAdd("telegram-update:{$updateId}", true, 300);
    }
}
