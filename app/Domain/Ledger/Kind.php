<?php

declare(strict_types=1);

namespace App\Domain\Ledger;

enum Kind: string
{
    case Income = 'income';
    case Expense = 'expense';
    case Transfer = 'transfer';
    case Opening = 'opening';
    case Refund = 'refund';
    case Reversal = 'reversal';
}
