<?php

namespace App\Http\Controllers;

use App\CooperativeLedger as Ledger;
use App\LoanSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoanController extends Controller
{
    private function data(Request $r): array
    {
        abort_unless($r->user()->role === 'bendahara', 403);
        $v = $r->validate([
            'member_id' => 'required|integer|exists:members,id', 'type' => 'required|in:Reguler,Sebrakan',
            'principal' => 'required|integer|min:1|max:100000000', 'interest_rate' => 'required|numeric|decimal:0,4|min:0|max:10000',
            'months' => 'required_if:type,Reguler|nullable|integer|in:12,24,36,48,60', 'first_due' => 'required|date_format:Y-m-d',
        ]);
        $v['months'] = $v['type'] === 'Sebrakan' ? 1 : (int) $v['months'];
        if (DB::table('members')->where('id', $v['member_id'])->value('status') !== 'Aktif') {
            throw ValidationException::withMessages(['member_id' => 'Pilih anggota aktif.']);
        }

        return $v;
    }

    public function preview(Request $r): RedirectResponse
    {
        $v = $this->data($r);
        $tenors = $v['type'] === 'Reguler' ? [12, 24, 36, 48, 60] : [1];
        $rows = collect($tenors)->map(function (int $months) use ($v): array {
            $schedule = LoanSchedule::calculate((int) $v['principal'], (string) $v['interest_rate'], $months, $v['first_due']);
            $totalInterest = array_sum(array_column($schedule, 'interest'));
            $totalPayment = array_sum(array_column($schedule, 'principal')) + $totalInterest;

            return [
                'months' => $months,
                'selected' => $months === $v['months'],
                'principal_per_month' => (int) floor((int) $v['principal'] / $months),
                'monthly_payment' => (int) round($totalPayment / $months),
                'total_interest' => $totalInterest,
                'total_payment' => $totalPayment,
            ];
        })->all();

        return redirect('/pinjaman')->withInput()->with('loan_preview', $rows);
    }

    public function store(Request $r): RedirectResponse
    {
        $v = $this->data($r);
        $rows = LoanSchedule::calculate((int) $v['principal'], (string) $v['interest_rate'], $v['months'], $v['first_due']);
        $id = DB::transaction(function () use ($v, $rows, $r): int {
            Ledger::lock();
            $id = DB::table('loans')->insertGetId($v + ['managed' => true, 'balance' => 0, 'status' => 'Draft', 'due' => end($rows)['due_date'], 'created_at' => now()]);
            Ledger::audit($r->user()->id, 'Draft pinjaman #'.$id);

            return $id;
        });

        return redirect('/pinjaman/'.$id)->with('success', 'Draft tersimpan. Belum ada pencairan atau transaksi kas.');
    }

    public function disburse(Request $r, int $loan): RedirectResponse
    {
        abort_unless($r->user()->role === 'bendahara', 403);
        $v = $r->validate(['approved_by' => 'required|string|max:150', 'approved_on' => 'required|date_format:Y-m-d|before_or_equal:date', 'date' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Jakarta')->toDateString(), 'confirmed' => 'accepted']);
        DB::transaction(function () use ($v, $r, $loan): void {
            Ledger::lock();
            $l = DB::table('loans')->where('id', $loan)->first();
            abort_unless($l, 404);
            if (! $l->managed || $l->status !== 'Draft') {
                throw ValidationException::withMessages(['loan' => 'Hanya draft baru yang dapat dicairkan sekali.']);
            }
            $member = DB::table('members')->where('id', $l->member_id)->first();
            if ($member->status !== 'Aktif' || $l->first_due <= $v['date']) {
                throw ValidationException::withMessages(['date' => 'Anggota harus aktif dan jatuh tempo pertama harus setelah pencairan.']);
            }
            if ($l->type === 'Sebrakan') {
                $limit = DB::table('savings')->where('member_id', $l->member_id)->whereIn('type', ['Pokok', 'Wajib'])->where('date', '<=', $v['date'])->sum('amount');
                $existing = DB::table('loans')->where('member_id', $l->member_id)->where('type', 'Sebrakan')->where('id', '!=', $loan)->whereNotIn('status', ['Draft', 'Dibatalkan'])->where(function ($q) use ($v): void {
                    $q->where('status', '!=', 'Lunas')->orWhere('closed_on', '>=', $v['date']);
                })->exists();
                if ($limit < $l->principal || $existing) {
                    throw ValidationException::withMessages(['principal' => 'Sebrakan melebihi saldo Pokok + Wajib atau masih ada Sebrakan belum lunas pada tanggal pencairan.']);
                }
            }
            Ledger::requireCash((int) $l->principal, $v['date']);
            $rows = LoanSchedule::calculate((int) $l->principal, (string) $l->interest_rate, $l->months, $l->first_due);
            foreach ($rows as $row) {
                $installment = DB::table('loan_installments')->insertGetId(['loan_id' => $loan] + $row);
                $bill = Ledger::bill($l->member_id, substr($row['due_date'], 0, 7));
                foreach (['principal' => 'Angsuran Pokok ', 'interest' => 'Bunga '] as $field => $label) {
                    if ($row[$field] > 0) {
                        DB::table('bill_items')->insert(['bill_id' => $bill, 'loan_id' => $loan, 'installment_id' => $installment, 'category' => $label.$l->type, 'amount' => $row[$field], 'due_date' => $row['due_date'], 'source_key' => 'installment:'.$installment.':'.$field]);
                    }
                }
                Ledger::refreshBill($bill);
            }
            DB::table('loans')->where('id', $loan)->update(['status' => 'Aktif', 'balance' => $l->principal, 'approved_by' => $v['approved_by'], 'approved_on' => $v['approved_on'], 'disbursed_on' => $v['date']]);
            DB::table('cash_entries')->insert(['loan_id' => $loan, 'date' => $v['date'], 'category' => 'Pencairan '.$l->type, 'description' => 'Pinjaman #'.$loan.' · '.$member->name, 'amount' => -$l->principal, 'user_id' => $r->user()->id]);
            Ledger::audit($r->user()->id, 'Pencairan pinjaman #'.$loan);
        }, 3);

        return back()->with('success', 'Pencairan dan kas keluar tercatat. Jadwal menjadi sumber tagihan; tinjau/finalisasi draft periode sebelum pembayaran.');
    }

    public function cancel(Request $r, int $loan): RedirectResponse
    {
        abort_unless($r->user()->role === 'bendahara', 403);
        DB::transaction(function () use ($r, $loan): void {
            Ledger::lock();
            if (DB::table('loans')->where('id', $loan)->where('managed', true)->where('status', 'Draft')->update(['status' => 'Dibatalkan']) !== 1) {
                throw ValidationException::withMessages(['loan' => 'Hanya draft sebelum pencairan yang dapat dibatalkan.']);
            }
            Ledger::audit($r->user()->id, 'Batalkan draft pinjaman #'.$loan);
        });

        return back()->with('success', 'Draft dibatalkan; histori tetap tersimpan.');
    }

    public function penalty(Request $r, int $installment): RedirectResponse
    {
        abort_unless($r->user()->role === 'bendahara', 403);
        $v = $r->validate(['amount' => 'required|integer|min:1|max:100000000', 'reason' => 'required|string|max:500', 'date' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Jakarta')->toDateString()]);
        DB::transaction(function () use ($r, $installment, $v): void {
            Ledger::lock();
            $i = DB::table('loan_installments')->where('id', $installment)->first();
            abort_unless($i, 404);
            $l = DB::table('loans')->where('id', $i->loan_id)->first();
            $unpaid = DB::table('bill_items')->where('installment_id', $installment)->where('waived', false)->where('paid', false)->exists();
            if ($l->status !== 'Aktif' || $i->due_date >= $v['date'] || ! $unpaid) {
                throw ValidationException::withMessages(['date' => 'Denda hanya untuk kewajiban aktif yang belum selesai dan sudah lewat jatuh tempo.']);
            }
            $bill = Ledger::bill($l->member_id, substr($i->due_date, 0, 7));
            DB::table('bill_items')->insert(['bill_id' => $bill, 'loan_id' => $l->id, 'installment_id' => $i->id, 'category' => 'Denda', 'amount' => $v['amount'], 'reason' => $v['reason'], 'assessed_on' => $v['date'], 'due_date' => $v['date']]);
            Ledger::refreshBill($bill);
            Ledger::audit($r->user()->id, 'Denda pinjaman #'.$l->id.' angsuran '.$i->sequence.': '.$v['reason']);
        });

        return back()->with('success', 'Denda manual tercatat beserta alasannya.');
    }

    public function waive(Request $r, int $item): RedirectResponse
    {
        abort_unless($r->user()->role === 'bendahara', 403);
        $v = $r->validate(['reason' => 'required|string|max:500']);
        DB::transaction(function () use ($r, $item, $v): void {
            Ledger::lock();
            $i = DB::table('bill_items')->where('id', $item)->first();
            abort_unless($i, 404);
            if ($i->category !== 'Denda' || ! $i->installment_id || $i->paid || $i->waived) {
                throw ValidationException::withMessages(['item' => 'Hanya denda angsuran yang belum dibayar/dibebaskan yang dapat dibebaskan.']);
            }
            DB::table('bill_items')->where('id', $item)->update(['waived' => true, 'waived_on' => now('Asia/Jakarta')->toDateString(), 'waiver_reason' => $v['reason']]);
            Ledger::refreshBill($i->bill_id);
            Ledger::refreshLoan($i->loan_id);
            Ledger::audit($r->user()->id, 'Pembebasan denda #'.$item.': '.$v['reason']);
        });

        return back()->with('success', 'Denda dibebaskan dengan histori tetap tersimpan.');
    }
}
