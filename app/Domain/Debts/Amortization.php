<?php

declare(strict_types=1);

namespace App\Domain\Debts;

use Carbon\CarbonImmutable;

final class Amortization
{
    public static function interest(int $principal, int $rate): int
    {
        // Basis points / 12 months. Split the product before multiplication.
        $part = ($principal % 120000) * $rate;
        $q = intdiv($principal, 120000) * $rate + intdiv($part, 120000);
        $r = $part % 120000;

        return $q + (int) ($r > 60000 || ($r === 60000 && $q % 2 === 1));
    }

    /** @return list<array{number:int,due_date:string,amount:int,interest:int}> */
    public function plan(int $principal, int $rate, int $months, string $first): array
    {
        $low = 0;
        $high = $principal + self::interest($principal, $rate);
        // Find the smallest whole-minor payment amortizing the rounded balance.
        while ($low < $high) {
            $payment = intdiv($low + $high, 2);
            $balance = $principal;
            for ($i = 0; $i < $months && $balance > 0; $i++) {
                $interest = self::interest($balance, $rate);
                if ($payment <= $interest) {
                    break;
                }
                $balance -= $payment - $interest;
            }
            if ($balance > 0) {
                $low = $payment + 1;
            } else {
                $high = $payment;
            }
        }
        $anchor = CarbonImmutable::parse($first);
        $rows = [];
        for ($i = 0; $i < $months && $principal > 0; $i++) {
            $interest = self::interest($principal, $rate);
            $amount = min($principal + $interest, $high);
            $rows[] = ['number' => $i + 1, 'due_date' => $anchor->addMonthsNoOverflow($i)->toDateString(), 'amount' => $amount, 'interest' => $interest];
            $principal -= $amount - $interest;
        }

        return $rows;
    }
}
