<?php

namespace App\Enums;

enum TransactionType: string
{
    case Credit = 'CR';
    case Debit = 'DR';

    public function label(): string
    {
        return match ($this) {
            self::Credit => 'Credit',
            self::Debit => 'Debit',
        };
    }

    public function value(): string
    {
        return match ($this) {
            self::Credit => 'credit',
            self::Debit => 'debit',
        };
    }

    public static function fromRequest(string $value): ?self
    {
        return match (strtolower($value)) {
            'credit' => self::Credit,
            'debit'  => self::Debit,
            default  => null,
        };
    }
}
