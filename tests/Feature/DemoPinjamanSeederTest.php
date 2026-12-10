<?php

namespace Tests\Feature;

use App\BusinessReadModel;
use App\Models\User;
use Database\Seeders\DemoPinjamanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoPinjamanSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 9)->setTime(10, 0));
        $this->seed();
        $this->seed(DemoPinjamanSeeder::class);
        $this->actingAs(User::where('role', 'bendahara')->first());
    }

    public function test_every_demo_loan_has_rate_schedule_and_disbursement(): void
    {
        $this->assertSame(5, DB::table('loans')->count());
        $this->assertSame(0, DB::table('loans')->where('managed', false)->count());
        foreach (DB::table('loans')->get() as $loan) {
            $this->assertNotNull($loan->interest_rate);
            $this->assertNotNull($loan->disbursed_on);
            $this->assertSame((int) $loan->months, DB::table('loan_installments')->where('loan_id', $loan->id)->count());
            $this->assertSame((int) $loan->principal, (int) DB::table('loan_installments')->where('loan_id', $loan->id)->sum('principal'));
            $this->assertSame(1, DB::table('cash_entries')->where('loan_id', $loan->id)->where('amount', -$loan->principal)->count());
        }
    }

    public function test_balances_statuses_and_cash_are_consistent(): void
    {
        foreach (DB::table('loans')->get() as $loan) {
            $repaid = (int) DB::table('bill_items')->where('loan_id', $loan->id)->where('paid', true)->where('category', 'like', 'Angsuran Pokok %')->sum('amount');
            $this->assertSame((int) $loan->principal - $repaid, (int) $loan->balance, 'Saldo pinjaman #'.$loan->id);
        }
        $status = DB::table('loans')->join('members', 'members.id', '=', 'loans.member_id')->pluck('loans.status', 'members.number');
        $this->assertSame(['MB-001' => 'Aktif', 'MB-002' => 'Aktif', 'MB-003' => 'Lunas', 'MB-004' => 'Lunas', 'MB-005' => 'Aktif'], $status->all());
        $this->assertSame('2026-11-30', DB::table('loans')->where('member_id', 3)->value('closed_on'));
        // 25.000.000 saldo awal − 12.700.000 pencairan + 2.644.000 angsuran diterima.
        $this->assertSame(14944000, (int) DB::table('cash_entries')->sum('amount'));
        $this->assertSame(0, DB::table('cash_entries')->join('payments', 'payments.id', '=', 'cash_entries.payment_id')->whereColumn('payments.date', '!=', 'cash_entries.date')->count());
        $this->assertSame(
            (int) DB::table('payments')->sum('amount'),
            (int) DB::table('payment_items')->sum('amount'),
        );
    }

    public function test_monthly_report_lists_disbursements_and_payments_in_their_own_month(): void
    {
        $october = BusinessReadModel::data('laporan', null, '2026-10')['report'];
        $november = BusinessReadModel::data('laporan', null, '2026-11')['report'];
        $this->assertSame(3, $october['disbursements']->count());
        $this->assertSame(2, $october['payments']->pluck('payment_id')->unique()->count());
        $this->assertSame(2, $november['disbursements']->count());
        $this->assertSame(3, $november['payments']->pluck('payment_id')->unique()->count());
        $this->assertSame(3, $november['payments']->pluck('member_id')->unique()->count());
        $this->assertSame(472000, (int) $november['arrears']);
        $this->get('/laporan?period=2026-11')->assertOk()->assertSee('Elisa Kartika')->assertSee('Bima Pratama')->assertSee('Citra Lestari');
    }

    public function test_member_and_loan_pages_show_rate_schedule_and_fine_not_legacy_notice(): void
    {
        $this->get('/anggota/1')->assertOk()->assertSee('Pinjaman berjalan')->assertDontSee('Jadwal data lama belum tersedia');
        $this->get('/anggota/3')->assertOk()->assertSee('Riwayat pinjaman lunas')->assertDontSee('Jadwal data lama belum tersedia');
        $this->get('/pinjaman/1')->assertOk()->assertSee('flat per bulan')->assertSee('2 dari 12');
        $this->get('/pinjaman/5')->assertOk()->assertSee('Denda')->assertSee('Rp 20.000')->assertSee('Tertunggak');
        $this->get('/pinjaman')->assertOk()->assertDontSee('Data lama; jadwal belum tersedia');
        $this->get('/buku-kas')->assertOk()->assertSee('Pencairan Reguler')->assertSee('Pencairan Sebrakan');
    }

    public function test_demo_overdue_installment_can_be_paid_through_the_normal_flow(): void
    {
        $installment = DB::table('loan_installments')->where('loan_id', 5)->where('sequence', 1)->value('id');
        $items = DB::table('bill_items')->where('installment_id', $installment)->get();
        $this->assertCount(3, $items); // pokok, bunga, denda
        $total = (int) $items->sum('amount');
        $this->assertSame(492000, $total);
        $this->post('/action/pay', ['member_id' => 5, 'items' => $items->pluck('id')->all(), 'amount' => $total, 'date' => '2026-12-09', 'method' => 'Tunai', 'verified' => 1, 'confirmed' => 1])->assertRedirect();
        $this->assertSame(4400000, (int) DB::table('loans')->where('id', 5)->value('balance'));
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(DemoPinjamanSeeder::class);
        $this->assertSame(5, DB::table('loans')->count());
        $this->assertSame(14944000, (int) DB::table('cash_entries')->sum('amount'));
        $this->assertSame(1, DB::table('loan_installments')->where('loan_id', 2)->count());
    }
}
