<?php

namespace App;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CooperativeLedger
{
    /** Serialize financial writes, including on SQLite where row locks are unavailable. Call inside a transaction. */
    public static function lock(): void
    {
        DB::table('ledger_locks')->where('id', 1)->increment('revision');
    }

    public static function audit(int $user, string $action): void
    {
        DB::table('audit_entries')->insert(['user_id' => $user, 'action' => $action, 'created_at' => now()]);
    }

    public static function freeCash(string $date): int
    {
        return (int) DB::table('cash_entries')->where('date', '<=', $date)->whereNull('program_id')->whereNotIn('category', ['Arisan', 'Arisan Emas'])->sum('amount');
    }

    public static function requireCash(int $amount, string $date, ?int $program = null): void
    {
        $available = $program === null ? self::freeCash($date) : (int) DB::table('cash_entries')->where('program_id', $program)->where('date', '<=', $date)->sum('amount');
        if ($available < $amount || DB::table('cash_entries')->where('date', '<=', $date)->sum('amount') < $amount) {
            throw ValidationException::withMessages(['amount' => $program ? 'Dana program arisan belum cukup pada tanggal transaksi. Hak penerima tidak dikurangi.' : 'Dana koperasi di luar dana arisan belum cukup pada tanggal transaksi.']);
        }
        // A backdated withdrawal must not spend funds already committed on a later date.
        $future = DB::table('cash_entries')->where('date', '>', $date)->select('date')->distinct()->pluck('date');
        foreach ($future as $day) {
            $balance = $program === null ? self::freeCash($day) : (int) DB::table('cash_entries')->where('program_id', $program)->where('date', '<=', $day)->sum('amount');
            if ($balance < $amount || DB::table('cash_entries')->where('date', '<=', $day)->sum('amount') < $amount) {
                throw ValidationException::withMessages(['date' => 'Tanggal transaksi akan membuat saldo pada tanggal berikutnya tidak mencukupi.']);
            }
        }
    }

    public static function bill(int $member, string $period): int
    {
        DB::table('bills')->insertOrIgnore(['member_id' => $member, 'period' => $period, 'amount' => 0, 'status' => 'Draft']);

        return (int) DB::table('bills')->where('member_id', $member)->where('period', $period)->value('id');
    }

    public static function refreshBill(int $bill): void
    {
        $header = DB::table('bills')->where('id', $bill)->first();
        $items = DB::table('bill_items')->where('bill_id', $bill)->where('waived', false)->get();
        $status = $header->status === 'Draft' ? 'Draft' : ($items->where('paid', false)->isEmpty() ? 'Lunas' : ($items->where('paid', true)->isNotEmpty() ? 'Sebagian' : 'Final'));
        DB::table('bills')->where('id', $bill)->update(['amount' => $items->sum('amount'), 'status' => $status]);
    }

    public static function refreshLoan(int $loan): void
    {
        $record = DB::table('loans')->where('id', $loan)->first();
        if (! $record || ! $record->managed || ! $record->disbursed_on) {
            return;
        }
        $owed = DB::table('bill_items')->where('loan_id', $loan)->where('waived', false)->where('paid', false)->exists();
        $paidOn = DB::table('payments')->join('payment_items', 'payments.id', '=', 'payment_items.payment_id')->join('bill_items', 'bill_items.id', '=', 'payment_items.bill_item_id')->where('bill_items.loan_id', $loan)->max('payments.date');
        $waivedOn = DB::table('bill_items')->where('loan_id', $loan)->max('waived_on');
        DB::table('loans')->where('id', $loan)->update(['status' => $owed ? 'Aktif' : 'Lunas', 'closed_on' => $owed ? null : max($paidOn ?? '', $waivedOn ?? '', $record->disbursed_on)]);
    }
}
