<?php

namespace Database\Seeders;

use App\CooperativeLedger as Ledger;
use App\LoanSchedule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data demo pinjaman yang lengkap: tarif, tenor, jadwal angsuran, pencairan,
 * pembayaran, denda, dan pinjaman lunas. Semuanya mengikuti alur aplikasi
 * (LoanController::disburse dan PaymentController::save), sehingga halaman
 * anggota, detail pinjaman, Buku Kas, dan Laporan menampilkan data yang sama.
 *
 * Melengkapi 5 pinjaman "data lama" dari DatabaseSeeder (tanpa tarif/jadwal) di
 * tempat, sehingga nomor pinjaman tetap #1–#5.
 * Dijalankan otomatis oleh DatabaseSeeder di luar mode pengujian. Untuk
 * database demo yang sudah ada:
 *
 *     php artisan db:seed --class=DemoPinjamanSeeder
 *
 * Aman dijalankan ulang; tidak melakukan apa pun bila sudah ada pinjaman
 * berjadwal. Hanya untuk database demo (butuh baris "Saldo awal demo").
 */
class DemoPinjamanSeeder extends Seeder
{
    private int $officer;

    private string $today;

    /** Seluruh nominal ilustratif; tarif bukan keputusan koperasi. */
    private const SCENARIOS = [
        // Reguler berjalan: 2 angsuran sudah dibayar, sisa 10 jatuh tempo ke depan.
        ['member' => 'MB-001', 'type' => 'Reguler', 'principal' => 6000000, 'rate' => '1', 'months' => 12, 'disbursed' => '2026-10-05', 'first_due' => '2026-10-25',
            'pay' => [[1, '2026-10-25', 'Tunai'], [2, '2026-11-25', 'Transfer']]],
        // Sebrakan berjalan: jatuh tempo pada pertemuan berikutnya, belum jatuh tempo.
        ['member' => 'MB-002', 'type' => 'Sebrakan', 'principal' => 400000, 'rate' => '2.5', 'months' => 1, 'disbursed' => '2026-11-03', 'first_due' => '2026-12-15', 'pay' => []],
        // Reguler lunas: contoh "Riwayat pinjaman lunas".
        ['member' => 'MB-003', 'type' => 'Reguler', 'principal' => 1200000, 'rate' => '1', 'months' => 2, 'disbursed' => '2026-10-02', 'first_due' => '2026-10-30',
            'pay' => [[1, '2026-10-30', 'Tunai'], [2, '2026-11-30', 'Tunai']]],
        // Sebrakan lunas tanpa bunga.
        ['member' => 'MB-004', 'type' => 'Sebrakan', 'principal' => 300000, 'rate' => '0', 'months' => 1, 'disbursed' => '2026-10-20', 'first_due' => '2026-11-20',
            'pay' => [[1, '2026-11-20', 'Tunai']]],
        // Reguler tertunggak + denda manual: bisa dipakai mencoba alur Pembayaran.
        ['member' => 'MB-005', 'type' => 'Reguler', 'principal' => 4800000, 'rate' => '1.5', 'months' => 12, 'disbursed' => '2026-11-02', 'first_due' => '2026-11-30',
            'pay' => [], 'fine' => [1, 20000, '2026-12-02', 'Angsuran pertama belum dibayar sampai pertemuan Desember']],
    ];

    public function run(): void
    {
        if (! DB::table('cash_entries')->where('category', 'Saldo awal demo')->exists()) {
            $this->command?->warn('DemoPinjamanSeeder dilewati: ini bukan database demo (baris "Saldo awal demo" tidak ada).');

            return;
        }
        if (DB::table('loans')->where('managed', true)->exists()) {
            return;
        }
        $this->officer = (int) DB::table('users')->where('role', 'bendahara')->value('id');
        $this->today = now('Asia/Jakarta')->toDateString();

        DB::transaction(function (): void {
            Ledger::lock();
            $loans = [];
            foreach (self::SCENARIOS as $scenario) {
                $loans[] = [$this->disburse($scenario), $scenario];
            }
            // Sisa pinjaman data lama yang tidak dirujuk transaksi apa pun tidak lagi diperlukan.
            $this->unreferencedLegacyLoans()->delete();
            // Periode lampau hanya berisi kewajiban pinjaman; difinalisasi agar dapat dibayar seperti alur normal.
            foreach (DB::table('bills')->where('period', '<', '2026-12')->where('status', 'Draft')->pluck('id') as $bill) {
                DB::table('bills')->where('id', $bill)->update(['status' => 'Final']);
                Ledger::refreshBill((int) $bill);
            }
            foreach ($loans as [$loan, $scenario]) {
                foreach ($scenario['pay'] as [$sequence, $date, $method]) {
                    $this->pay($loan, $sequence, $date, $method);
                }
                if (isset($scenario['fine'])) {
                    $this->fine($loan, ...$scenario['fine']);
                }
            }
        });
    }

    /** Pinjaman data lama (tanpa jadwal) yang belum dirujuk tagihan atau kas mana pun. */
    private function unreferencedLegacyLoans(): \Illuminate\Database\Query\Builder
    {
        return DB::table('loans')->where('managed', false)
            ->whereNotIn('id', DB::table('bill_items')->whereNotNull('loan_id')->select('loan_id'))
            ->whereNotIn('id', DB::table('cash_entries')->whereNotNull('loan_id')->select('loan_id'));
    }

    /** Setara Draft + pencairan: pinjaman Aktif, jadwal, komponen tagihan, dan kas keluar. */
    private function disburse(array $s): int
    {
        $member = DB::table('members')->where('number', $s['member'])->first();
        $rows = LoanSchedule::calculate($s['principal'], $s['rate'], $s['months'], $s['first_due']);
        $attributes = [
            'member_id' => $member->id, 'type' => $s['type'], 'principal' => $s['principal'], 'balance' => $s['principal'],
            'due' => end($rows)['due_date'], 'status' => 'Aktif', 'managed' => true, 'interest_rate' => $s['rate'], 'months' => $s['months'],
            'first_due' => $s['first_due'], 'disbursed_on' => $s['disbursed'], 'approved_by' => 'Rapat pengurus (contoh)', 'approved_on' => $s['disbursed'],
            'created_at' => $s['disbursed'].' 09:00:00',
        ];
        // Pinjaman data lama milik anggota yang sama dilengkapi di tempat agar nomor pinjaman tetap #1–#5.
        $legacy = $this->unreferencedLegacyLoans()->where('member_id', $member->id)->orderBy('id')->first();
        if ($legacy) {
            DB::table('loans')->where('id', $legacy->id)->update($attributes);
            $loan = (int) $legacy->id;
        } else {
            $loan = DB::table('loans')->insertGetId($attributes);
        }
        Ledger::audit($this->officer, 'Draft pinjaman #'.$loan);
        foreach ($rows as $row) {
            $installment = DB::table('loan_installments')->insertGetId(['loan_id' => $loan] + $row);
            $bill = Ledger::bill($member->id, substr($row['due_date'], 0, 7));
            foreach (['principal' => 'Angsuran Pokok ', 'interest' => 'Bunga '] as $field => $label) {
                if ($row[$field] > 0) {
                    DB::table('bill_items')->insert(['bill_id' => $bill, 'loan_id' => $loan, 'installment_id' => $installment, 'category' => $label.$s['type'], 'amount' => $row[$field], 'due_date' => $row['due_date'], 'source_key' => 'installment:'.$installment.':'.$field]);
                }
            }
            Ledger::refreshBill($bill);
        }
        DB::table('cash_entries')->insert(['loan_id' => $loan, 'date' => $s['disbursed'], 'category' => 'Pencairan '.$s['type'], 'description' => 'Pinjaman #'.$loan.' · '.$member->name, 'amount' => -$s['principal'], 'user_id' => $this->officer]);
        Ledger::audit($this->officer, 'Pencairan pinjaman #'.$loan);

        return $loan;
    }

    /** Setara pembayaran satu angsuran lewat menu Pembayaran: bukti, kas masuk, saldo pokok, dan status. */
    private function pay(int $loan, int $sequence, string $date, string $method): void
    {
        if ($date > $this->today) {
            return;
        }
        $installment = DB::table('loan_installments')->where('loan_id', $loan)->where('sequence', $sequence)->first();
        $items = DB::table('bill_items')->where('installment_id', $installment->id)->where('paid', false)->where('waived', false)->orderBy('id')->get();
        $payment = DB::table('payments')->insertGetId(['bill_id' => $items->first()->bill_id, 'user_id' => $this->officer, 'amount' => (int) $items->sum('amount'), 'method' => $method, 'date' => $date, 'reference' => 'MB-'.strtoupper(bin2hex(random_bytes(8))), 'recorded_at' => $date.' 10:00:00']);
        foreach ($items as $item) {
            DB::table('payment_items')->insert(['payment_id' => $payment, 'bill_item_id' => $item->id, 'amount' => $item->amount]);
            DB::table('cash_entries')->insert(['payment_id' => $payment, 'date' => $date, 'category' => $item->category, 'description' => $item->category.' · tagihan #'.$item->bill_id, 'loan_id' => $loan, 'amount' => $item->amount, 'user_id' => $this->officer]);
            DB::table('bill_items')->where('id', $item->id)->update(['paid' => true]);
            if (str_starts_with($item->category, 'Angsuran Pokok ')) {
                DB::table('loans')->where('id', $loan)->decrement('balance', $item->amount);
            }
        }
        foreach ($items->pluck('bill_id')->unique() as $bill) {
            Ledger::refreshBill((int) $bill);
        }
        Ledger::refreshLoan($loan);
        Ledger::audit($this->officer, 'Konfirmasi pembayaran #'.$payment);
    }

    /** Setara denda manual pada angsuran terlambat (LoanController::penalty). */
    private function fine(int $loan, int $sequence, int $amount, string $date, string $reason): void
    {
        if ($date > $this->today) {
            return;
        }
        $installment = DB::table('loan_installments')->where('loan_id', $loan)->where('sequence', $sequence)->first();
        $bill = Ledger::bill((int) DB::table('loans')->where('id', $loan)->value('member_id'), substr($installment->due_date, 0, 7));
        DB::table('bill_items')->insert(['bill_id' => $bill, 'loan_id' => $loan, 'installment_id' => $installment->id, 'category' => 'Denda', 'amount' => $amount, 'reason' => $reason, 'assessed_on' => $date, 'due_date' => $date]);
        Ledger::refreshBill($bill);
        Ledger::audit($this->officer, 'Denda pinjaman #'.$loan.' angsuran '.$sequence.': '.$reason);
    }
}
