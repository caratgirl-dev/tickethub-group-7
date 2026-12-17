<?php

namespace App\Support;

final class Money
{
    /**
     * Convertit un prix décimal ("15000.00") en { amount, currency }.
     * `amount` est un entier exprimé dans la plus petite unité de la devise (ISO 4217).
     *
     * @return array{amount: int, currency: string}|null
     */
    public static function from(string|int|float|null $price): ?array
    {
        if ($price === null) {
            return null;
        }

        $decimals = config()->integer('api.currency_decimals');

        return [
            'amount' => (int) round((float) $price * (10 ** $decimals)),
            'currency' => config()->string('api.currency'),
        ];
    }
}
