<?php

namespace App\Services;

/**
 * Splits money in whole sen, so shares always add up to the bill.
 * frontend/src/money.js follows the same rules; tests/split-cases.json checks both.
 */
class BillSplitter
{
    /** Leftover sen go to the first people. @return int[] */
    public static function equal(int $sen, int $people): array
    {
        $base = intdiv($sen, $people);
        $extra = $sen % $people;

        return array_map(fn (int $i) => $base + ($i < $extra ? 1 : 0), range(0, $people - 1));
    }

    /**
     * Each item is split between the people who had it. Service charge and tax follow
     * what each person ordered, and leftover sen go to the largest remainders.
     *
     * @param  array<array{price: int, people: int[]}>  $items
     * @return int[]
     */
    public static function byItem(array $items, int $extras, int $people): array
    {
        $shares = array_fill(0, $people, 0);
        foreach ($items as $item) {
            foreach (self::equal($item['price'], count($item['people'])) as $i => $sen) {
                $shares[$item['people'][$i]] += $sen;
            }
        }

        $subtotal = array_sum($shares);
        $remainders = array_map(fn (int $s) => ($extras * $s) % $subtotal, $shares);
        $added = array_map(fn (int $s) => intdiv($extras * $s, $subtotal), $shares);
        arsort($remainders); // keeps the original order for equal remainders
        foreach (array_slice(array_keys($remainders), 0, $extras - array_sum($added)) as $i) {
            $added[$i]++;
        }

        return array_map(fn (int $a, int $b) => $a + $b, $shares, $added);
    }
}
