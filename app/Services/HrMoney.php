<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;

final class HrMoney
{
    public static function cents(string $value): int
    {
        $value = trim($value);
        if (!preg_match('/^(0|[1-9][0-9]{0,11})(?:[.,]([0-9]{1,2}))?$/D', $value, $matches)) {
            throw new InvalidArgumentException('Montant invalide : utilisez un nombre positif avec au maximum deux décimales.');
        }
        return (int) $matches[1] * 100 + (int) str_pad($matches[2] ?? '', 2, '0');
    }

    public static function decimal(int $cents): string
    {
        if ($cents < 0) {
            throw new InvalidArgumentException('Le montant ne peut pas être négatif.');
        }
        return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
