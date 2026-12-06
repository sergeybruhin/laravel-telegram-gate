<?php

declare(strict_types=1);

namespace SergeyBruhin\Telegram;

use Sentry\Breadcrumb;
use Sentry\Event;

/**
 * Bot API URLs carry the token in their path, so transport errors quote a full
 * credential. This strips it from text, and from Sentry events, where it also
 * sits in chained exceptions and in the stack frames' recorded arguments.
 */
final class BotTokenRedactor
{
    private const TOKEN = '/(?<!\d)\d{6,}:[A-Za-z0-9_-]{30,}/';

    public static function redact(string $text): string
    {
        return (string) preg_replace(self::TOKEN, '<bot-token>', $text);
    }

    /** The `before_send` hook in config/sentry.php. */
    public static function beforeSend(Event $event): Event
    {
        foreach ($event->getExceptions() as $exception) {
            $exception->setValue(self::redact($exception->getValue()));

            foreach ($exception->getStacktrace()?->getFrames() ?? [] as $frame) {
                $frame->setVars(self::redactAll($frame->getVars()));
            }
        }

        if ($event->getMessage() !== null) {
            $event->setMessage(self::redact($event->getMessage()), self::redactAll($event->getMessageParams()), self::redactNullable($event->getMessageFormatted()));
        }

        $event->setRequest(self::redactAll($event->getRequest()));
        $event->setExtra(self::redactAll($event->getExtra()));
        $event->setBreadcrumb(array_map(self::redactBreadcrumb(...), $event->getBreadcrumbs()));

        return $event;
    }

    private static function redactBreadcrumb(Breadcrumb $breadcrumb): Breadcrumb
    {
        if ($breadcrumb->getMessage() !== null) {
            $breadcrumb = $breadcrumb->withMessage(self::redact($breadcrumb->getMessage()));
        }

        foreach (self::redactAll($breadcrumb->getMetadata()) as $name => $value) {
            $breadcrumb = $breadcrumb->withMetadata((string) $name, $value);
        }

        return $breadcrumb;
    }

    private static function redactNullable(?string $text): ?string
    {
        return $text === null ? null : self::redact($text);
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    private static function redactAll(array $values): array
    {
        return array_map(fn (mixed $value): mixed => match (true) {
            is_string($value) => self::redact($value),
            is_array($value) => self::redactAll($value),
            default => $value,
        }, $values);
    }
}
