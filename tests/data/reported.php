<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoStaticMethodsTakingTheirOwnClass\Tests\data;

final readonly class Money
{
    private function __construct(public int $pence)
    {
    }

    public static function plus(self $a, self $b): self // reported: plus, a
    {
        return new self($a->pence + $b->pence);
    }

    public static function times(int $factor, Money $money): self // reported: times, money
    {
        return new self(self::pence($money) * $factor);
    }

    private static function pence(self $money): int // reported: pence, money
    {
        return $money->pence;
    }
}

/**
 * @template-covariant T
 */
final readonly class Items
{
    /**
     * @param list<T> $items
     */
    private function __construct(public array $items)
    {
    }

    /**
     * @template U
     *
     * @param self<U> $items
     * @return U|null
     */
    public static function first(self $items): mixed // reported: first, items
    {
        return $items->items[0] ?? null;
    }

    /**
     * @param self<mixed> $items
     */
    public static function size(self $items): int // reported: size, items
    {
        return count($items->items);
    }
}

enum Suit
{
    case Hearts;
    case Spades;

    public static function isRed(self $suit): bool // reported: isRed, suit
    {
        return $suit === self::Hearts;
    }
}

interface Shape
{
    public static function area(self $shape): int; // reported: area, shape
}
