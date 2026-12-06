<?php

declare(strict_types=1);

namespace SergeyBruhin\Telegram;

use GuzzleHttp\Promise\PromiseInterface;
use Psr\Http\Message\ResponseInterface;
use Telegram\Bot\Exceptions\TelegramSDKException;
use Telegram\Bot\HttpClients\GuzzleHttpClient;

/**
 * The SDK's client, with the token out of its transport errors, so that it
 * reaches neither the logs nor failed_jobs. The original exception is dropped
 * on purpose: its message quotes the same URL.
 */
final class RedactingHttpClient extends GuzzleHttpClient
{
    public function send(
        string $url,
        string $method,
        array $headers = [],
        array $options = [],
        bool $isAsyncRequest = false
    ): ResponseInterface|PromiseInterface|null {
        try {
            return parent::send($url, $method, $headers, $options, $isAsyncRequest);
        } catch (TelegramSDKException $exception) {
            throw new TelegramSDKException(BotTokenRedactor::redact($exception->getMessage()), $exception->getCode());
        }
    }
}
