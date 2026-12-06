<?php

namespace App;

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class LoanSchedule
{
    /** @return array<int, array{sequence: int, due_date: string, principal: int, interest: int}> */
    public static function calculate(int $principal, string $rate, int $months, string $firstDue): array
    {
        $units = (int) round((float) $rate * 10000);
        $product = $principal * $units;
        if ($product % 1000000 !== 0) {
            throw ValidationException::withMessages(['interest_rate' => 'Bunga menghasilkan pecahan rupiah. Gunakan nominal/tarif yang menghasilkan rupiah bulat; kebijakan pembulatan bunga belum disepakati.']);
        }
        if ($months > $principal) {
            throw ValidationException::withMessages(['months' => 'Pokok per angsuran minimal satu rupiah.']);
        }
        $interest = intdiv($product, 1000000);
        $base = intdiv($principal, $months);
        $date = CarbonImmutable::parse($firstDue);
        $rows = [];
        for ($i = 0; $i < $months; $i++) {
            $rows[] = ['sequence' => $i + 1, 'due_date' => $date->addMonthsNoOverflow($i)->toDateString(), 'principal' => $i === $months - 1 ? $principal - $base * ($months - 1) : $base, 'interest' => $interest];
        }

        return $rows;
    }
}
