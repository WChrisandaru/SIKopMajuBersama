<?php

namespace App\Http\Controllers;

use App\BusinessReadModel;
use App\CooperativeLedger as Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CooperativeController extends Controller
{
    public function login()
    {
        return view('login');
    }

    public function authenticate(Request $r)
    {
        $c = $r->validate(['email' => 'required|email', 'password' => 'required']);
        if (! Auth::attempt($c)) {
            return back()->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])->onlyInput('email');
        }$r->session()->regenerate();

        return redirect('/dashboard');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/login');
    }

    public function page(Request $r, string $page, ?int $id = null)
    {
        $titles = ['dashboard' => 'Ringkasan koperasi', 'anggota' => 'Anggota', 'tagihan' => 'Tagihan', 'pembayaran' => 'Pembayaran', 'bukti' => 'Bukti pembayaran', 'simpanan' => 'Simpanan', 'pinjaman' => 'Pinjaman', 'arisan' => 'Arisan', 'arisan-emas' => 'Arisan Emas', 'buku-kas' => 'Buku Kas', 'laporan' => 'Laporan', 'pengguna' => 'Pengguna & akses', 'audit' => 'Jejak aktivitas', 'pengaturan' => 'Pengaturan'];
        abort_unless(isset($titles[$page]), 404);
        $r->validate(['period' => 'nullable|date_format:Y-m', 'q' => 'nullable|string|max:150']);
        $selectedPeriod = $r->filled('bill') ? DB::table('bills')->where('id', $r->query('bill'))->value('period') : null;
        $period = $r->query('period', $selectedPeriod ?? now('Asia/Jakarta')->format('Y-m'));
        $q = $r->query('q', '');
        $members = DB::table('members')->where(fn ($b) => $b->where('name', 'like', "%$q%")->orWhere('number', 'like', "%$q%"))->get();
        $allMembers = DB::table('members')->get();
        $bills = DB::table('bills')->join('members', 'members.id', '=', 'bills.member_id')->select('bills.*', 'members.name', 'members.number')->where('period', $period)->get();
        $payments = DB::table('payments')->join('bills', 'bills.id', '=', 'payments.bill_id')->join('members', 'members.id', '=', 'bills.member_id')->join('users', 'users.id', '=', 'payments.user_id')->select('payments.*', 'members.name', 'members.number', 'bills.period', 'users.name as officer')->orderByDesc('payments.id')->get();
        $cash = DB::table('cash_entries')->join('users', 'users.id', '=', 'cash_entries.user_id')
            ->leftJoin('payments', 'payments.id', '=', 'cash_entries.payment_id')
            ->leftJoin('bills', 'bills.id', '=', 'payments.bill_id')
            ->leftJoin('members as payer', 'payer.id', '=', 'bills.member_id')
            ->select('cash_entries.*', 'users.name as officer', 'payer.name as member_name')
            ->orderBy('date')->orderBy('cash_entries.id')->get();
        $savings = DB::table('savings')->join('members', 'members.id', '=', 'savings.member_id')->select('savings.*', 'members.name')->get();
        $loans = DB::table('loans')->join('members', 'members.id', '=', 'loans.member_id')->select('loans.*', 'members.name')->get();
        $member = $id && $page === 'anggota' ? $allMembers->firstWhere('id', $id) : null;
        $receipt = $page === 'bukti' ? $payments->firstWhere('id', $id) : null;
        if (($page === 'anggota' && $id && ! $member) || ($page === 'bukti' && ! $receipt)) {
            abort(404);
        }
        $billItems = DB::table('bill_items')->get()->groupBy('bill_id');
        foreach ($bills as $bill) {
            $details = $billItems->get($bill->id, collect());
            $bill->remaining = $details->where('waived', false)->where('paid', false)->sum('amount');
            $bill->components = $details->pluck('category')->unique()->implode(', ');
        }
        $allocations = DB::table('payment_items')->join('bill_items', 'bill_items.id', '=', 'payment_items.bill_item_id')->join('bills', 'bills.id', '=', 'bill_items.bill_id')->leftJoin('arisan_meetings', 'arisan_meetings.id', '=', 'bill_items.meeting_id')->leftJoin('arisan_programs', 'arisan_programs.id', '=', 'bill_items.program_id')->select('arisan_meetings.sequence as meeting_sequence', 'arisan_programs.name as program_name', 'payment_items.*', 'bill_items.category', 'bill_items.loan_id', 'bill_items.installment_id', 'bill_items.meeting_id', 'bill_items.program_id', 'bills.period')->get();
        $receiptItems = $receipt ? $allocations->where('payment_id', $receipt->id) : collect();
        $paymentPeriodTotal = $allocations->where('period', $period)->sum('amount');
        // Data awal untuk form pembayaran
        $paymentMemberId = old('member_id', $r->query('member'));

        if (! $paymentMemberId && $r->filled('bill')) {
            $paymentMemberId = DB::table('bills')
                ->where('id', $r->query('bill'))
                ->value('member_id');
        }

        // Data awal untuk memilih angsuran dan pinjaman
        $paymentInstallmentId = old(
            'installment_id',
            $r->query('installment')
        );

        $paymentLoanId = old(
            'loan_id',
            $r->query('loan')
        );
        $editingMember = null;
        if ($page === 'anggota' && Auth::user()->role === 'bendahara') {
            $r->validate(['edit' => 'nullable|integer|min:1']);
            $editId = session()->hasOldInput('member_form') ? old('id') : $r->query('edit');
            if ($editId && filter_var($editId, FILTER_VALIDATE_INT)) {
                $editingMember = DB::table('members')->where('id', (int) $editId)->first();
                abort_unless($editingMember, 404);
            }
        }

        $business = BusinessReadModel::data($page, $id, $period);


        return view('app', compact(
            'business',
            'receiptItems',
            'paymentPeriodTotal',
            'paymentMemberId',
            'paymentInstallmentId',
            'paymentLoanId',
            'editingMember',
            'page',
            'titles',
            'members',
            'allMembers',
            'bills',
            'payments',
            'cash',
            'savings',
            'loans',
            'period',
            'q',
            'member',
            'receipt'
        ));
    }

    public function printReport(Request $r)
    {
        $r->validate(['period' => 'nullable|date_format:Y-m']);

        $period = $r->query('period', now('Asia/Jakarta')->format('Y-m'));

        // Ambil data kas dengan sumber data yang sama seperti halaman laporan.
        $cash = DB::table('cash_entries')
            ->join('users', 'users.id', '=', 'cash_entries.user_id')
            ->select('cash_entries.*', 'users.name as officer')
            ->orderBy('date')
            ->orderBy('cash_entries.id')
            ->get();

        $filtered = $cash->filter(fn ($c) => substr($c->date, 0, 7) === $period);
        $opening = $cash->filter(fn ($c) => substr($c->date, 0, 7) < $period)->sum('amount');

        // Gunakan perhitungan laporan pinjaman yang sudah dipakai halaman /laporan.
        $business = BusinessReadModel::data('laporan', null, $period);

        $billRows = DB::table('bills')->where('period', $period)->get();
        $billItems = DB::table('bill_items')->get()->groupBy('bill_id');
        $unpaidObligations = $billRows
            ->whereIn('status', ['Final', 'Sebagian'])
            ->sum(fn ($bill) => $billItems->get($bill->id, collect())
                ->where('waived', false)
                ->where('paid', false)
                ->sum('amount'));

        $paymentPeriodTotal = DB::table('payment_items')
            ->join('bill_items', 'bill_items.id', '=', 'payment_items.bill_item_id')
            ->join('bills', 'bills.id', '=', 'bill_items.bill_id')
            ->where('bills.period', $period)
            ->sum('payment_items.amount');

        $money = fn ($value) => 'Rp ' . number_format((int) $value, 0, ',', '.');
        $generatedAt = now('Asia/Jakarta')->format('d-m-Y H:i') . ' WIB';

        return view('reports.print', compact(
            'period',
            'cash',
            'filtered',
            'opening',
            'business',
            'unpaidObligations',
            'paymentPeriodTotal',
            'money',
            'generatedAt'
        ));
    }

    public function mutate(Request $r, string $action)
    {
        abort_unless(Auth::user()->role === 'bendahara', 403);
        if ($action === 'generate') {
            $v = $r->validate(['period' => 'required|date_format:Y-m', 'amount' => 'required|integer|min:1|max:100000000']);
            DB::transaction(function () use ($v, $r): void {
                Ledger::lock();
                foreach (DB::table('members')->where('status', 'Aktif')->get() as $m) {
                    $billId = Ledger::bill($m->id, $v['period']);
                    if (DB::table('bills')->where('id', $billId)->value('status') === 'Draft' && ! DB::table('bill_items')->where('bill_id', $billId)->where('category', 'Simpanan Wajib')->exists()) {
                        DB::table('bill_items')->insert(['bill_id' => $billId, 'category' => 'Simpanan Wajib', 'amount' => $v['amount']]);
                        Ledger::refreshBill($billId);
                    }
                }
                Ledger::audit($r->user()->id, 'Perubahan generate');
            });
        } elseif ($action === 'finalize') {
            $r->validate(['period' => 'required|date_format:Y-m']);
            DB::transaction(function () use ($r): void {
                Ledger::lock();
                DB::table('bills')->where('period', $r->period)->where('status', 'Draft')->update(['status' => 'Final']);
                Ledger::audit($r->user()->id, 'Perubahan finalize');
            });
        } elseif ($action === 'expense') {
            $v = $r->validate(['date' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Jakarta')->toDateString(), 'category' => 'required|in:Operasional,Administrasi,Sosial', 'description' => 'required|max:255', 'amount' => 'required|integer|min:1|max:100000000']);
            $v['amount'] = -(int) $v['amount'];
            $v['user_id'] = Auth::id();
            DB::transaction(function () use ($v, $r): void {
                Ledger::lock();
                Ledger::requireCash(abs($v['amount']), $v['date']);
                DB::table('cash_entries')->insert($v);
                Ledger::audit($r->user()->id, 'Perubahan expense');
            });
        } else {
            abort(404);
        }

        return back()->with('success', 'Data berhasil disimpan.');
    }
}
