<?php

declare(strict_types=1);

namespace SergeyBruhin\Telegram;

trait MenuBehavior
{
    public function label(): string
    {
        return match ($this) {
            self::Orders => 'Заказы',
            self::Support => 'Поддержка',
            self::Products => 'Товары',
            self::Community => 'Сообщество',
            self::Faq => 'Ответы на вопросы',
            self::Menu => 'Меню',
        };
    }

    public function command(): string
    {
        return '/'.$this->value;
    }

    /**
     * The buttons of the persistent keyboard, in rows. `Menu` is absent by
     * design — see the class docblock.
     *
     * @return array<int, array<int, self>>
     */
    public static function rows(): array
    {
        return [
            [self::Orders, self::Support, self::Products],
            [self::Community, self::Faq],
        ];
    }

    /**
     * A `ReplyKeyboardMarkup` — the menu pinned under the message input, as
     * opposed to the inline keyboards attached to individual messages elsewhere
     * in this module.
     *
     * `is_persistent` keeps it open after a press instead of collapsing to the
     * keyboard icon, which is the whole point of a menu people return to.
     *
     * @return array<string, mixed>
     */
    public static function keyboard(): array
    {
        return [
            'keyboard' => array_map(
                fn (array $row) => array_map(fn (self $item) => $item->label(), $row),
                self::rows(),
            ),
            'resize_keyboard' => true,
            'is_persistent' => true,
        ];
    }

    /**
     * The payload for `setMyCommands`.
     *
     * @return array<int, array{command: string, description: string}>
     */
    public static function commands(): array
    {
        return array_map(fn (self $item) => [
            'command' => $item->value,
            'description' => $item->description(),
        ], self::cases());
    }

    /**
     * Resolve a message the customer sent: a button caption or a slash command.
     * Null means "not a menu request" — which the router treats as something to
     * pass to support, so this must not guess.
     *
     * `/orders@example_bot` is matched too: Telegram appends the bot name when a
     * command is typed in a group, and the same message shape reaches us here.
     */
    public static function fromText(string $text): ?self
    {
        $text = trim($text);

        foreach (self::cases() as $item) {
            if ($text === $item->label()) {
                return $item;
            }
        }

        if (! preg_match('#^(/[a-z_]+)(?:@\S+)?$#u', mb_strtolower($text), $matches)) {
            return null;
        }

        foreach (self::cases() as $item) {
            if ($matches[1] === $item->command()) {
                return $item;
            }
        }

        return null;
    }
}
