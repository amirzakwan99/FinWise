<?php

declare(strict_types=1);

namespace App\Domain\Analytics;

interface Valuations
{
    /** Supplemental monetary values, always separate from posted cash flow.
     * @return list<array{label:string,currency:string,minor:string}>
     */
    public function asOf(string $workspace, string $date): array;
}
