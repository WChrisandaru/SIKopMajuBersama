<?php

namespace Tests\Feature;

use App\BusinessReadModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LoanReportingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 1)->setTime(10, 0));
        $this->seed();
        $this->actingAs(User::where('role', 'bendahara')->first());
    }

    public function test_historical_balance_uses_actual_payment_date_and_counts_unique_members(): void
    {
        $this->post('/loans', ['member_id' => 6, 'type' => 'Reguler', 'principal' => 1000000, 'interest_rate' => 1, 'months' => 2, 'first_due' => '2026-11-01'])->assertRedirect();
        $loan = DB::table('loans')->max('id');
        $this->post('/loans/'.$loan.'/disburse', ['approved_by' => 'Pengurus', 'approved_on' => '2026-10-02', 'date' => '2026-10-02', 'confirmed' => 1])->assertRedirect();
        $this->post('/action/finalize', ['period' => '2026-11'])->assertRedirect();
        $items = DB::table('bill_items')->where('loan_id', $loan)->where('due_date', '2026-11-01')->get();
        foreach ($items as $index => $item) {
            $this->post('/action/pay', ['member_id' => 6, 'items' => [$item->id], 'amount' => $item->amount, 'date' => $index === 0 ? '2026-11-05' : '2026-11-10', 'method' => 'Tunai', 'verified' => 1, 'confirmed' => 1])->assertRedirect();
        }
        $october = BusinessReadModel::data('laporan', null, '2026-10')['report'];
        $november = BusinessReadModel::data('laporan', null, '2026-11')['report'];
        $this->assertSame(1000000, $october['principal']);
        $this->assertSame(1, $october['disbursements']->count());
        $this->assertSame(0, $october['payments']->count());
        $this->assertSame(500000, $november['principal']);
        $this->assertSame(0, $november['arrears']);
        $this->assertSame(2, $november['payments']->pluck('payment_id')->unique()->count());
        $this->assertSame(1, $november['payments']->pluck('member_id')->unique()->count());
        $this->assertSame(510000, (int) $november['payments']->sum('amount'));
        $this->get('/laporan?period=2026-10')->assertOk()->assertSee('Rp 1.000.000');
        $this->get('/laporan?period=2026-11')->assertOk()->assertSee('2 / 1')->assertSee('Rp 500.000');
    }

    public function test_fine_waived_after_month_end_does_not_erase_historical_arrears(): void
    {
        $this->post('/loans', ['member_id' => 6, 'type' => 'Reguler', 'principal' => 1000000, 'interest_rate' => 0, 'months' => 1, 'first_due' => '2026-11-01'])->assertRedirect();
        $loan = DB::table('loans')->max('id');
        $this->post('/loans/'.$loan.'/disburse', ['approved_by' => 'Pengurus', 'approved_on' => '2026-10-02', 'date' => '2026-10-02', 'confirmed' => 1])->assertRedirect();
        $installment = DB::table('loan_installments')->where('loan_id', $loan)->value('id');
        $this->post('/installments/'.$installment.'/penalty', ['amount' => 5000, 'date' => '2026-11-15', 'reason' => 'Terlambat'])->assertRedirect();
        $fine = DB::table('bill_items')->where('loan_id', $loan)->where('category', 'Denda')->value('id');
        $this->post('/penalties/'.$fine.'/waive', ['reason' => 'Keputusan Desember'])->assertRedirect();
        $this->assertSame(1005000, (int) BusinessReadModel::data('laporan', null, '2026-11')['report']['arrears']);
        $this->assertSame(1000000, (int) BusinessReadModel::data('laporan', null, '2026-12')['report']['arrears']);
    }

    public function test_backdated_disbursement_cannot_spend_later_committed_cash(): void
    {
        DB::table('cash_entries')->update(['amount' => 1000000]);
        DB::table('cash_entries')->insert(['date' => '2026-11-15', 'category' => 'Operasional', 'description' => 'Biaya', 'amount' => -900000, 'user_id' => auth()->id()]);
        $this->post('/loans', ['member_id' => 6, 'type' => 'Reguler', 'principal' => 500000, 'interest_rate' => 0, 'months' => 1, 'first_due' => '2026-12-01'])->assertRedirect();
        $loan = DB::table('loans')->max('id');
        $this->postJson('/loans/'.$loan.'/disburse', ['approved_by' => 'Pengurus', 'approved_on' => '2026-11-01', 'date' => '2026-11-01', 'confirmed' => 1])->assertUnprocessable()->assertJsonValidationErrors('date');
        $this->assertDatabaseHas('loans', ['id' => $loan, 'status' => 'Draft']);
        $this->assertDatabaseCount('loan_installments', 0);
    }
}
