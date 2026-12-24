<?php

namespace Tests\Unit;

use App\Services\BillSplitter;
use PHPUnit\Framework\TestCase;

class BillSplitterTest extends TestCase
{
    public function test_it_follows_the_shared_split_cases(): void
    {
        $cases = json_decode(file_get_contents(__DIR__ . '/../split-cases.json'), true);

        foreach ($cases['equal'] as $c) {
            $this->assertSame($c['shares'], BillSplitter::equal($c['sen'], $c['people']));
        }
        foreach ($cases['byItem'] as $c) {
            $shares = BillSplitter::byItem($c['items'], $c['extras'], $c['people']);
            $this->assertSame($c['shares'], $shares);
            $this->assertSame(array_sum(array_column($c['items'], 'price')) + $c['extras'], array_sum($shares));
        }
    }
}
