<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ArisanWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 11, 1)->setTime(10, 0));
        $this->seed();
        $this->actingAs(User::where('role', 'bendahara')->first());
    }

    private function program(string $type = 'Uang', array $members = [6, 7, 8, 9]): int
    {
        $this->post('/arisan-programs', ['type' => $type, 'name' => 'Putaran uji '.$type, 'contribution' => 100000])->assertRedirect();
        $id = (int) DB::table('arisan_programs')->max('id');
        $this->post('/arisan-programs/'.$id.'/participants', ['members' => $members])->assertRedirect();

        return $id;
    }

    private function start(int $id): void
    {
        $this->post('/arisan-programs/'.$id.'/start', ['confirmed' => 1])->assertRedirect();
    }

    private function meeting(int $id, string $date = '2026-11-01'): int
    {
        $this->post('/arisan-programs/'.$id.'/meetings', ['date' => $date])->assertRedirect();
        DB::table('bills')->update(['status' => 'Final']);

        return (int) DB::table('arisan_meetings')->max('id');
    }

    private function collectDues(int $meeting, string $date = '2026-11-01'): void
    {
        $items = DB::table('bill_items')->join('bills', 'bills.id', '=', 'bill_items.bill_id')->where('meeting_id', $meeting)->select('bill_items.*', 'bills.member_id')->get();
        foreach ($items as $item) {
            $this->post('/action/pay', ['member_id' => $item->member_id, 'items' => [$item->id], 'amount' => $item->amount, 'date' => $date, 'method' => 'Tunai', 'verified' => 1, 'confirmed' => 1])->assertRedirect();
        }
    }

    public function test_odd_participants_cannot_start_and_active_participants_are_locked(): void
    {
        $id = $this->program('Uang', [6, 7, 8]);
        $this->postJson('/arisan-programs/'.$id.'/start', ['confirmed' => 1])->assertUnprocessable()->assertJsonValidationErrors('members');
        $this->post('/arisan-programs/'.$id.'/participants', ['members' => [6, 7, 8, 9]])->assertRedirect();
        $this->start($id);
        $this->assertDatabaseHas('arisan_programs', ['id' => $id, 'entitlement' => 200000, 'meeting_count' => 2, 'status' => 'Aktif']);
        $this->postJson('/arisan-programs/'.$id.'/participants', ['members' => [6, 7]])->assertUnprocessable();
        $this->assertDatabaseCount('arisan_participants', 4);
        $this->get('/arisan/'.$id)->assertOk()->assertSee('Peserta dikunci');
        $this->get('/arisan-emas/'.$id)->assertNotFound();
    }

    public function test_program_funds_are_required_even_when_general_cash_is_sufficient(): void
    {
        $id = $this->program();
        $this->start($id);
        $meeting = $this->meeting($id);
        $this->post('/arisan-meetings/'.$meeting.'/recipients', ['members' => [6, 7]])->assertRedirect();
        $recipient = DB::table('arisan_recipients')->value('id');
        $this->postJson('/arisan-recipients/'.$recipient.'/deliver', ['date' => '2026-11-01', 'confirmed' => 1])->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->assertDatabaseMissing('cash_entries', ['recipient_id' => $recipient]);
        $this->assertDatabaseHas('arisan_recipients', ['id' => $recipient, 'status' => 'Terpilih']);
    }

    public function test_full_money_round_preserves_dues_for_winners_and_completes_once_settled(): void
    {
        $id = $this->program();
        $this->start($id);
        $first = $this->meeting($id);
        $this->collectDues($first);
        $this->post('/arisan-meetings/'.$first.'/recipients', ['members' => [6, 7]])->assertRedirect();
        foreach (DB::table('arisan_recipients')->pluck('id') as $recipient) {
            $this->post('/arisan-recipients/'.$recipient.'/deliver', ['date' => '2026-11-01', 'confirmed' => 1])->assertRedirect();
            $this->postJson('/arisan-recipients/'.$recipient.'/deliver', ['date' => '2026-11-01', 'confirmed' => 1])->assertUnprocessable();
        }
        $this->postJson('/arisan-programs/'.$id.'/complete')->assertUnprocessable();
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 11, 15));
        $second = $this->meeting($id, '2026-11-15');
        $this->assertSame(4, DB::table('bill_items')->where('meeting_id', $second)->count());
        $this->postJson('/arisan-meetings/'.$second.'/recipients', ['members' => [8, 6]])->assertUnprocessable();
        $this->assertDatabaseCount('arisan_recipients', 2);
        $this->collectDues($second, '2026-11-15');
        $this->post('/arisan-meetings/'.$second.'/recipients', ['members' => [8, 9]])->assertRedirect();
        foreach (DB::table('arisan_recipients')->where('meeting_id', $second)->pluck('id') as $recipient) {
            $this->post('/arisan-recipients/'.$recipient.'/deliver', ['date' => '2026-11-15', 'confirmed' => 1])->assertRedirect();
        }
        $this->assertSame(0, (int) DB::table('cash_entries')->where('program_id', $id)->sum('amount'));
        $this->post('/arisan-programs/'.$id.'/complete')->assertRedirect();
        $this->assertDatabaseHas('arisan_programs', ['id' => $id, 'status' => 'Selesai']);
        $this->postJson('/arisan-programs/'.$id.'/meetings', ['date' => '2026-12-01'])->assertUnprocessable();
        $this->get('/arisan/'.$id)->assertOk()->assertSee('Diterima');
    }

    public function test_gold_purchase_settles_topup_and_refund_and_delivery_posts_no_second_expense(): void
    {
        $id = $this->program('Emas', [6, 7]);
        $this->start($id);
        $m = $this->meeting($id);
        $this->collectDues($m);
        $this->post('/arisan-meetings/'.$m.'/recipients', ['members' => [6, 7]])->assertRedirect();
        $awards = DB::table('arisan_recipients')->orderBy('id')->get();
        foreach ($awards as $index => $award) {
            $cost = $index === 0 ? 90000 : 110000;
            $data = ['date' => '2026-11-01', 'purchase_amount' => $cost, 'purchase_fee' => 0, 'price_per_gram' => 1000000, 'grams' => $cost / 1000000, 'purity' => '24 karat', 'purchase_proof' => 'NOTA-'.$index, 'confirmed' => 1];
            $this->post('/arisan-recipients/'.$award->id.'/purchase', $data)->assertRedirect();
            $this->postJson('/arisan-recipients/'.$award->id.'/purchase', $data)->assertUnprocessable();
            $cashCount = DB::table('cash_entries')->count();
            $this->post('/arisan-recipients/'.$award->id.'/deliver', ['date' => '2026-11-01', 'confirmed' => 1])->assertRedirect();
            $this->assertDatabaseCount('cash_entries', $cashCount);
        }
        $this->assertDatabaseHas('arisan_recipients', ['id' => $awards[0]->id, 'refund' => 10000, 'top_up' => 0]);
        $this->assertDatabaseHas('arisan_recipients', ['id' => $awards[1]->id, 'refund' => 0, 'top_up' => 10000]);
        $this->assertSame(0, (int) DB::table('cash_entries')->where('program_id', $id)->sum('amount'));
        $this->post('/arisan-programs/'.$id.'/complete')->assertRedirect();
        $this->get('/arisan-emas/'.$id)->assertOk()->assertSee('NOTA-0')->assertSee('NOTA-1');
    }

    public function test_duplicate_recipients_nonparticipants_and_more_than_two_are_rejected(): void
    {
        $id = $this->program();
        $this->start($id);
        $m = $this->meeting($id);
        foreach ([[6, 6], [1, 6], [6, 7, 8]] as $members) {
            $this->postJson('/arisan-meetings/'.$m.'/recipients', ['members' => $members])->assertUnprocessable();
        }
        $this->assertDatabaseCount('arisan_recipients', 0);
    }

    public function test_ketua_cannot_mutate_program_and_can_monitor(): void
    {
        $id = $this->program();
        $this->actingAs(User::where('role', 'ketua')->first());
        foreach (['/arisan-programs', '/arisan-programs/'.$id.'/participants', '/arisan-programs/'.$id.'/start', '/arisan-programs/'.$id.'/meetings', '/arisan-programs/'.$id.'/complete', '/arisan-meetings/1/recipients', '/arisan-recipients/1/purchase', '/arisan-recipients/1/deliver'] as $url) {
            $this->post($url)->assertForbidden();
        }
        $this->get('/arisan/'.$id)->assertOk()->assertDontSee('Simpan peserta draft');
    }
}
