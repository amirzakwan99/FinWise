<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

enum CollectionType: string
{
    case Accounts = 'accounts';
    case Categories = 'categories';
    case Tags = 'tags';
}
