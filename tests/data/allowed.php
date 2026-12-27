<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoStaticMethodsTakingTheirOwnClass\Tests\data;

use Countable;

final readonly class Price implements Countable
{
    private function __construct(public int $pence)
    {
    }

    public static function parse(string $text): self
    {
        return new self((int) $text);
    }

    public static function fromCost(Cost $cost): self
    {
        return new self($cost->pence);
    }

    public static function orFree(?self $price): self
    {
        return $price ?? new self(0);
    }

    public static function of(self|int $price): self
    {
        return $price instanceof self ? $price : new self($price);
    }

    public static function total(self ...$prices): self
    {
        return new self(array_sum(array_map(static fn (self $price): int => $price->pence, $prices)));
    }

    /**
     * @param list<self> $prices
     */
    public static function totalOf(array $prices): self
    {
        return self::total(...$prices);
    }

    public static function counted(Countable $countable): self
    {
        return new self(count($countable));
    }

    public function plus(self $other): self
    {
        return new self($this->pence + $other->pence);
    }

    public function count(): int
    {
        return $this->pence;
    }
}

final readonly class Cost
{
    public function __construct(public int $pence)
    {
    }
}

final readonly class Costs
{
    public static function sum(Cost $a, Cost $b): Cost
    {
        return new Cost($a->pence + $b->pence);
    }
}

/**
 * @template-covariant T
 */
final readonly class Row
{
    /**
     * @param list<T> $items
     */
    public function __construct(public array $items)
    {
    }

    /**
     * @param self<int> $row
     */
    public static function sum(self $row): int
    {
        return array_sum($row->items);
    }

    /**
     * @template U of string
     *
     * @param self<U> $row
     */
    public static function joined(self $row): string
    {
        return implode(', ', $row->items);
    }

    /**
     * @template U
     *
     * @param self<self<U>> $rows
     * @return self<U>
     */
    public static function flattened(self $rows): self
    {
        return new self(array_merge(...array_map(static fn (self $row): array => $row->items, $rows->items)));
    }
}
