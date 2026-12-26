<?php

declare(strict_types=1);

namespace App\Domain\Ledger;

use Illuminate\Validation\ValidationException;

final class Money
{
    /** Parse a positive decimal in the currency's native precision. */
    public static function minor(string $value, int $digits): int
    {
        if (! preg_match('/^(0|[1-9][0-9]*)(?:\.([0-9]+))?$/D', $value, $parts)) {
            self::invalid();
        }
        $fraction = $parts[2] ?? '';
        $minor = ltrim($parts[1].str_pad($fraction, $digits, '0'), '0');
        if (strlen($fraction) > $digits || strlen($minor) > 18 || $minor === '') {
            self::invalid();
        }

        return (int) $minor;
    }

    public static function decimal(int $minor, int $digits): string
    {
        $value = str_pad((string) abs($minor), $digits + 1, '0', STR_PAD_LEFT);

        return ($minor < 0 ? '-' : '').($digits ? substr($value, 0, -$digits).'.'.substr($value, -$digits) : $value);
    }

    private static function invalid(): never
    {
        throw ValidationException::withMessages(['amount' => 'invalid']);
    }
}
