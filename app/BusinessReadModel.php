<?php

namespace App;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BusinessReadModel
{
    public static function data(string $page, ?int $id, string $period): array
    {
        $items = DB::table('bill_items')->join('bills', 'bills.id', '=', 'bill_items.bill_id')->leftJoin('arisan_meetings', 'arisan_meetings.id', '=', 'bill_items.meeting_id')->leftJoin('arisan_programs', 'arisan_programs.id', '=', 'bill_items.program_id')->select('bill_items.*', 'bills.member_id', 'arisan_meetings.sequence as meeting_sequence', 'arisan_programs.name as program_name')->get();
        $allocations = DB::table('payment_items')->join('payments', 'payments.id', '=', 'payment_items.payment_id')->select('payment_items.*', 'payments.date', 'payments.reference')->get()->keyBy('bill_item_id');
        $installments = DB::table('loan_installments')->orderBy('sequence')->get();
        foreach ($installments as $i) {
            $i->items = $items->where('installment_id', $i->id);
            $i->paid_count = $i->items->where('waived', false)->where('paid', false)->count();
        }
        $loan = $page === 'pinjaman' && $id ? DB::table('loans')->join('members', 'members.id', '=', 'loans.member_id')->select('loans.*', 'members.name')->where('loans.id', $id)->first() : null;
        if ($page === 'pinjaman' && $id) {
            abort_unless($loan, 404);
        }
        $billInfo = DB::table('bills')->select('id', 'period', 'status')->get()->keyBy('id');
        $type = $page === 'arisan-emas' ? 'Emas' : 'Uang';
        $programs = DB::table('arisan_programs')->where('type', $type)->orderByDesc('id')->get();
        $program = in_array($page, ['arisan', 'arisan-emas']) && $id ? $programs->firstWhere('id', $id) : null;
        if (in_array($page, ['arisan', 'arisan-emas']) && $id) {
            abort_unless($program, 404);
        }
        $participants = $program ? DB::table('arisan_participants')->join('members', 'members.id', '=', 'arisan_participants.member_id')->where('program_id', $program->id)->select('members.*')->get() : collect();
        $meetings = $program ? DB::table('arisan_meetings')->where('program_id', $program->id)->orderBy('sequence')->get() : collect();
        $recipients = $program ? DB::table('arisan_recipients')->join('members', 'members.id', '=', 'arisan_recipients.member_id')->select('arisan_recipients.*', 'members.name')->where('program_id', $program->id)->get() : collect();
        $programCash = $program ? DB::table('cash_entries')->where('program_id', $program->id)->sum('amount') : 0;
        $programTypes = DB::table('arisan_programs')->pluck('type', 'id');
        $report = $page === 'laporan' ? self::report($period, $items, $allocations) : null;

        return compact('billInfo', 'installments', 'items', 'allocations', 'loan', 'programs', 'program', 'participants', 'meetings', 'recipients', 'programCash', 'programTypes', 'report');
    }

    private static function report(string $period, Collection $items, Collection $allocations): array
    {
        $end = CarbonImmutable::createFromFormat('!Y-m', $period)->endOfMonth()->toDateString();
        $loans = DB::table('loans')->join('members', 'members.id', '=', 'loans.member_id')->where('managed', true)->whereNotNull('disbursed_on')->where('disbursed_on', '<=', $end)->select('loans.*', 'members.name')->get();
        $principal = 0;
        $arrears = 0;
        foreach ($loans as $l) {
            $loanItems = $items->where('loan_id', $l->id);
            $repaid = $loanItems->filter(fn ($i) => str_starts_with($i->category, 'Angsuran Pokok '))->sum(function ($i) use ($allocations, $end): int {
                $a = $allocations->get($i->id);

                return $a && $a->date <= $end ? (int) $a->amount : 0;
            });
            $l->period_balance = $l->principal - $repaid;
            $principal += $l->period_balance;
            $l->arrears = $loanItems->filter(function ($i) use ($allocations, $end): bool {
                $a = $allocations->get($i->id);

                return $i->due_date <= $end && (! $i->assessed_on || $i->assessed_on <= $end) && (! $i->waived_on || $i->waived_on > $end) && (! $a || $a->date > $end);
            })->sum('amount');
            $arrears += $l->arrears;
        }
        $payments = DB::table('payment_items')->join('bill_items', 'bill_items.id', '=', 'payment_items.bill_item_id')->join('payments', 'payments.id', '=', 'payment_items.payment_id')->join('bills', 'bills.id', '=', 'bill_items.bill_id')->join('members', 'members.id', '=', 'bills.member_id')->whereBetween('payments.date', [$period.'-01', $end])->where(function ($q): void {
            $q->where('bill_items.category', 'like', 'Angsuran Pokok %')->orWhere('bill_items.category', 'like', 'Bunga %')->orWhere('bill_items.category', 'Denda');
        })->select('payments.id as payment_id', 'payments.date', 'payments.reference', 'members.id as member_id', 'members.name', 'bill_items.loan_id', 'bill_items.category', 'payment_items.amount')->get();
        $disbursements = $loans->filter(fn ($l) => substr($l->disbursed_on, 0, 7) === $period);

        return compact('end', 'loans', 'principal', 'arrears', 'payments', 'disbursements');
    }
}
