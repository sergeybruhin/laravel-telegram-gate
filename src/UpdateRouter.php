<?php

declare(strict_types=1);

namespace SergeyBruhin\Telegram;

use Closure;
use Telegram\Bot\Exceptions\TelegramResponseException;
use Throwable;

final class UpdateRouter
{
    public static function dispatch(array $update, Closure $text, Closure $callback): void
    {
        if (isset($update['callback_query']) && is_array($update['callback_query'])) {
            $callback($update['callback_query']);

            return;
        }

        if (is_string($update['message']['text'] ?? null)) {
            $text($update['message']);
        }
    }

    public static function callbackBranch(string $data): ?string
    {
        return match (explode(':', $data, 2)[0]) {
            'confirm', 'cancel', 'fprocess', 'frelease' => 'order',
            'support' => 'support',
            'orders' => 'orders',
            'faq' => 'faq',
            'ticket' => 'ticket',
            default => null,
        };
    }

    public static function isStartCommand(string $text): bool
    {
        return str_starts_with(trim($text), '/start');
    }

    public static function startToken(string $text): ?string
    {
        if (! preg_match('#^/start(?:@\S+)?(?:\s+(?<token>\S+))?$#u', trim($text), $matches)) {
            return null;
        }

        return $matches['token'] ?? '';
    }

    public static function isPermanentlyBlocked(Throwable $exception): bool
    {
        return $exception instanceof TelegramResponseException && $exception->getCode() === 403;
    }
}
