<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BusinessWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 1)->setTime(10, 0));
        $this->seed();
        $this->actingAs(User::where('role', 'bendahara')->first());
    }

    private function draft(array $overrides = []): int
    {
        $this->post('/loans', array_replace(['member_id' => 6, 'type' => 'Reguler', 'principal' => 1000000, 'interest_rate' => 1, 'months' => 3, 'first_due' => '2026-01-31'], $overrides))->assertRedirect();

        return (int) DB::table('loans')->max('id');
    }

    private function disburse(int $loan, string $date = '2026-01-01'): void
    {
        $this->post('/loans/'.$loan.'/disburse', ['approved_by' => 'Pengurus', 'approved_on' => $date, 'date' => $date, 'confirmed' => 1])->assertRedirect();
    }

    private function pay(array $items, string $date): void
    {
        $this->post('/action/pay', ['member_id' => 6, 'items' => $items, 'amount' => DB::table('bill_items')->whereIn('id', $items)->sum('amount'), 'date' => $date, 'method' => 'Tunai', 'verified' => 1, 'confirmed' => 1])->assertRedirect();
    }

    public function test_simulation_and_draft_do_not_post_cash_or_activate_balances(): void
    {
        $this->post('/loans/preview', ['member_id' => 6, 'type' => 'Reguler', 'principal' => 3000000, 'interest_rate' => 1, 'months' => 12, 'first_due' => '2027-01-31'])->assertSessionHas('loan_preview', fn ($rows) => count($rows) === 12 && array_sum(array_column($rows, 'interest')) === 360000);
        $this->assertDatabaseCount('loans', 5);
        $id = $this->draft();
        $this->assertDatabaseHas('loans', ['id' => $id, 'status' => 'Draft', 'balance' => 0]);
        $this->assertDatabaseCount('cash_entries', 1);
        $this->assertDatabaseCount('loan_installments', 0);
    }

    public function test_disbursement_is_atomic_once_and_schedule_preserves_month_anchor_and_principal(): void
    {
        // The fixture opening balance predates the example disbursement.
        DB::table('cash_entries')->update(['date' => '2025-12-01']);
        $id = $this->draft();
        $this->disburse($id);
        $rows = DB::table('loan_installments')->where('loan_id', $id)->orderBy('sequence')->get();
        $this->assertSame(['2026-01-31', '2026-02-28', '2026-03-31'], $rows->pluck('due_date')->all());
        $this->assertSame([333333, 333333, 333334], $rows->pluck('principal')->all());
        $this->assertDatabaseHas('loans', ['id' => $id, 'status' => 'Aktif', 'balance' => 1000000, 'interest_rate' => 1]);
        $this->assertDatabaseHas('cash_entries', ['loan_id' => $id, 'amount' => -1000000]);
        $this->postJson('/loans/'.$id.'/disburse', ['approved_by' => 'Pengurus', 'approved_on' => '2026-01-01', 'date' => '2026-01-01', 'confirmed' => 1])->assertUnprocessable();
        $this->assertDatabaseCount('loan_installments', 3);
        $this->assertDatabaseCount('cash_entries', 2);
        $this->get('/pinjaman/'.$id)->assertOk()->assertSee('Jadwal dan histori angsuran');
    }

    public function test_interest_fraction_is_explicitly_rejected_without_rounding_policy(): void
    {
        $this->postJson('/loans/preview', ['member_id' => 6, 'type' => 'Reguler', 'principal' => 999, 'interest_rate' => 1, 'months' => 3, 'first_due' => '2027-01-31'])->assertUnprocessable()->assertJsonValidationErrors('interest_rate');
        $this->assertDatabaseCount('cash_entries', 1);
    }

    public function test_sebrakan_checks_savings_at_disbursement_and_prevents_second_active_loan(): void
    {
        $id = $this->draft(['type' => 'Sebrakan', 'principal' => 600000, 'first_due' => '2026-12-20']);
        $data = ['approved_by' => 'Pengurus', 'approved_on' => '2026-12-01', 'date' => '2026-12-01', 'confirmed' => 1];
        // Voluntary savings exist but do not increase the 500,000 Pokok + Wajib limit.
        $this->postJson('/loans/'.$id.'/disburse', $data)->assertUnprocessable()->assertJsonValidationErrors('principal');
        $this->assertDatabaseMissing('cash_entries', ['loan_id' => $id]);
        DB::table('savings')->insert(['member_id' => 6, 'type' => 'Wajib', 'date' => '2026-11-01', 'amount' => 200000]);
        $this->post('/loans/'.$id.'/disburse', $data)->assertRedirect();
        $this->assertDatabaseHas('loan_installments', ['loan_id' => $id, 'principal' => 600000, 'interest' => 6000, 'due_date' => '2026-12-20']);
        $other = $this->draft(['type' => 'Sebrakan', 'principal' => 100000, 'first_due' => '2026-12-20']);
        $this->postJson('/loans/'.$other.'/disburse', $data)->assertUnprocessable()->assertJsonValidationErrors('principal');
        $this->assertSame(700000, (int) DB::table('savings')->where('member_id', 6)->whereIn('type', ['Pokok', 'Wajib'])->sum('amount'));
    }

    public function test_arisan_funds_cannot_finance_disbursement_and_failure_creates_no_schedule(): void
    {
        DB::table('cash_entries')->delete();
        DB::table('cash_entries')->insert(['date' => '2026-11-01', 'category' => 'Arisan', 'description' => 'Titipan lama', 'amount' => 10000000, 'user_id' => auth()->id()]);
        $id = $this->draft(['first_due' => '2026-12-31']);
        $this->postJson('/loans/'.$id.'/disburse', ['approved_by' => 'Pengurus', 'approved_on' => '2026-12-01', 'date' => '2026-12-01', 'confirmed' => 1])->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->assertDatabaseCount('loan_installments', 0);
        $this->assertDatabaseHas('loans', ['id' => $id, 'status' => 'Draft', 'balance' => 0]);
    }

    public function test_paying_principal_alone_does_not_close_loan_and_fine_waiver_preserves_history(): void
    {
        $id = $this->draft(['principal' => 300000, 'months' => 1, 'first_due' => '2026-11-15']);
        $this->disburse($id, '2026-11-01');
        $i = DB::table('loan_installments')->where('loan_id', $id)->first();
        $this->post('/installments/'.$i->id.'/penalty', ['date' => '2026-11-20', 'amount' => 5000, 'reason' => 'Terlambat sesuai keputusan pengurus'])->assertRedirect();
        DB::table('bills')->where('member_id', 6)->update(['status' => 'Final']);
        $principal = DB::table('bill_items')->where('loan_id', $id)->where('category', 'Angsuran Pokok Reguler')->value('id');
        $this->pay([$principal], '2026-11-21');
        $this->assertDatabaseHas('loans', ['id' => $id, 'balance' => 0, 'status' => 'Aktif']);
        $interest = DB::table('bill_items')->where('loan_id', $id)->where('category', 'Bunga Reguler')->value('id');
        $this->pay([$interest], '2026-11-21');
        $this->assertDatabaseHas('loans', ['id' => $id, 'status' => 'Aktif']);
        $fine = DB::table('bill_items')->where('loan_id', $id)->where('category', 'Denda')->value('id');
        $this->post('/penalties/'.$fine.'/waive', ['reason' => 'Dibebaskan oleh pengurus'])->assertRedirect();
        $this->assertDatabaseHas('bill_items', ['id' => $fine, 'waived' => true, 'amount' => 5000, 'waiver_reason' => 'Dibebaskan oleh pengurus']);
        $this->assertDatabaseHas('loans', ['id' => $id, 'status' => 'Lunas', 'closed_on' => '2026-12-01']);
        $this->getJson('/payments/members/6/items')->assertOk()->assertDontSee('Denda');
        $this->postJson('/action/pay', ['member_id' => 6, 'items' => [$fine], 'amount' => 5000, 'date' => '2026-12-01', 'method' => 'Tunai', 'verified' => 1, 'confirmed' => 1])->assertUnprocessable()->assertJsonValidationErrors('items');

        $this->get('/anggota/6')->assertOk()->assertSee('Riwayat pinjaman lunas');
        $this->get('/pinjaman/'.$id)->assertOk()->assertSee('1 dari 1')->assertSee('Dibebaskan oleh pengurus');
        $this->assertDatabaseHas('audit_entries', ['action' => 'Pembebasan denda #'.$fine.': Dibebaskan oleh pengurus']);
    }

    public function test_schedule_generation_is_not_duplicated_and_wajib_is_added_to_existing_draft(): void
    {
        $id = $this->draft(['first_due' => '2026-12-20']);
        $this->disburse($id, '2026-11-01');
        foreach ([1, 2] as $_) {
            $this->post('/action/generate', ['period' => '2026-12', 'amount' => 100000])->assertRedirect();
        }
        $bill = DB::table('bills')->where('member_id', 6)->where('period', '2026-12')->value('id');
        $this->assertSame(3, DB::table('bill_items')->where('bill_id', $bill)->count());
        $this->assertSame(1, DB::table('bill_items')->where('bill_id', $bill)->where('category', 'Simpanan Wajib')->count());
    }

    public function test_finalized_future_installment_can_be_paid_early_but_draft_and_out_of_order_cannot(): void
    {
        $id = $this->draft(['first_due' => '2026-12-20', 'months' => 2]);
        $this->disburse($id, '2026-11-01');
        $first = DB::table('bill_items')->where('loan_id', $id)->where('due_date', '2026-12-20')->pluck('id')->all();
        $second = DB::table('bill_items')->where('loan_id', $id)->where('due_date', '2027-01-20')->pluck('id')->all();
        $this->getJson('/payments/members/6/items')->assertOk()->assertJsonMissing(['loan_id' => $id]);
        $this->postJson('/action/pay', ['member_id' => 6, 'items' => $first, 'amount' => DB::table('bill_items')->whereIn('id', $first)->sum('amount'), 'date' => '2026-12-01', 'method' => 'Tunai', 'verified' => 1, 'confirmed' => 1])->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->post('/action/finalize', ['period' => '2026-12'])->assertRedirect();
        $this->post('/action/finalize', ['period' => '2027-01'])->assertRedirect();
        $this->getJson('/payments/members/6/items')->assertOk()->assertJsonFragment(['id' => $first[0]]);
        $this->postJson('/action/pay', ['member_id' => 6, 'items' => $second, 'amount' => DB::table('bill_items')->whereIn('id', $second)->sum('amount'), 'date' => '2026-12-01', 'method' => 'Tunai', 'verified' => 1, 'confirmed' => 1])->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->postJson('/action/pay', ['member_id' => 6, 'items' => $first, 'amount' => DB::table('bill_items')->whereIn('id', $first)->sum('amount'), 'date' => '2026-12-01', 'method' => 'Tunai', 'verified' => 1, 'confirmed' => 1])->assertRedirect();
        $this->assertDatabaseCount('payments', 1);
        $this->postJson('/action/pay', ['member_id' => 6, 'items' => $second, 'amount' => DB::table('bill_items')->whereIn('id', $second)->sum('amount'), 'date' => '2026-12-01', 'method' => 'Tunai', 'verified' => 1, 'confirmed' => 1])->assertRedirect();
        $this->assertDatabaseHas('loans', ['id' => $id, 'status' => 'Lunas']);
    }

    public function test_manual_components_cannot_bypass_managed_loan_or_arisan_sources(): void
    {
        $id = $this->draft(['first_due' => '2026-12-20']);
        $this->disburse($id, '2026-11-01');
        $bill = DB::table('bills')->where('member_id', 6)->where('period', '2026-12')->value('id');
        $before = DB::table('bill_items')->count();
        foreach (['Arisan', 'Arisan Emas', 'Bunga Reguler', 'Denda'] as $category) {
            $this->postJson('/action/bill-component', ['bill_id' => $bill, 'category' => $category, 'amount' => 10000])->assertUnprocessable()->assertJsonValidationErrors('category');
        }
        $this->postJson('/action/bill-component', ['bill_id' => $bill, 'category' => 'Angsuran Pokok Reguler', 'loan_id' => $id, 'amount' => 10000])->assertUnprocessable()->assertJsonValidationErrors('loan_id');
        $this->assertDatabaseCount('bill_items', $before);
    }

    public function test_canceled_draft_does_not_post_cash_and_cannot_be_disbursed(): void
    {
        $id = $this->draft(['first_due' => '2026-12-20']);
        $this->post('/loans/'.$id.'/cancel')->assertRedirect();
        $this->assertDatabaseHas('loans', ['id' => $id, 'status' => 'Dibatalkan']);
        $this->postJson('/loans/'.$id.'/disburse', ['approved_by' => 'Pengurus', 'approved_on' => '2026-12-01', 'date' => '2026-12-01', 'confirmed' => 1])->assertUnprocessable();
        $this->assertDatabaseCount('cash_entries', 1);
        $this->assertDatabaseCount('loan_installments', 0);
    }

    public function test_ketua_cannot_call_loan_actions_and_can_view_details(): void
    {
        $id = $this->draft();
        $this->actingAs(User::where('role', 'ketua')->first());
        foreach (['/loans', '/loans/preview', '/loans/'.$id.'/disburse', '/loans/'.$id.'/cancel', '/installments/1/penalty', '/penalties/1/waive'] as $url) {
            $this->post($url)->assertForbidden();
        }
        $this->get('/pinjaman/'.$id)->assertOk()->assertDontSee('Konfirmasi pencairan');
    }
}
