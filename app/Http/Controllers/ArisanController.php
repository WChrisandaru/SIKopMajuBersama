<?php

namespace App\Http\Controllers;

use App\CooperativeLedger as Ledger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ArisanController extends Controller
{
    private function operator(Request $r): void
    {
        abort_unless($r->user()->role === 'bendahara', 403);
    }

    private function program(int $id, string $status = 'Aktif'): object
    {
        $p = DB::table('arisan_programs')->where('id', $id)->first();
        abort_unless($p, 404);
        if ($p->status !== $status) {
            throw ValidationException::withMessages(['program' => 'Aksi tidak tersedia untuk status program ini.']);
        }

        return $p;
    }

    public function store(Request $r): RedirectResponse
    {
        $this->operator($r);
        $v = $r->validate(['name' => 'required|string|max:150', 'type' => 'required|in:Uang,Emas', 'contribution' => 'required|integer|min:1|max:100000000']);
        $id = DB::transaction(function () use ($r, $v): int {
            Ledger::lock();
            $id = DB::table('arisan_programs')->insertGetId($v + ['created_at' => now()]);
            Ledger::audit($r->user()->id, 'Buat program arisan #'.$id);

            return $id;
        });

        return redirect(($v['type'] === 'Emas' ? '/arisan-emas/' : '/arisan/').$id)->with('success', 'Program Draft dibuat. Pilih peserta sebelum memulai.');
    }

    public function participants(Request $r, int $program): RedirectResponse
    {
        $this->operator($r);
        $v = $r->validate(['members' => 'required|array|min:1|max:1000', 'members.*' => 'required|integer|distinct|exists:members,id']);
        DB::transaction(function () use ($r, $v, $program): void {
            Ledger::lock();
            $this->program($program, 'Draft');
            if (DB::table('members')->whereIn('id', $v['members'])->where('status', '!=', 'Aktif')->exists()) {
                throw ValidationException::withMessages(['members' => 'Peserta baru harus anggota aktif.']);
            }
            DB::table('arisan_participants')->where('program_id', $program)->delete();
            foreach ($v['members'] as $member) {
                DB::table('arisan_participants')->insert(['program_id' => $program, 'member_id' => $member]);
            }
            Ledger::audit($r->user()->id, 'Ubah peserta draft arisan #'.$program);
        });

        return back()->with('success', 'Peserta draft disimpan.');
    }

    public function start(Request $r, int $program): RedirectResponse
    {
        $this->operator($r);
        $v = $r->validate(['confirmed' => 'accepted']);
        DB::transaction(function () use ($r, $program): void {
            Ledger::lock();
            $p = $this->program($program, 'Draft');
            $members = DB::table('arisan_participants')->where('program_id', $program)->pluck('member_id');
            $count = $members->count();
            if ($count < 2 || $count % 2 || DB::table('members')->whereIn('id', $members)->where('status', '!=', 'Aktif')->exists()) {
                throw ValidationException::withMessages(['members' => 'Program memerlukan minimal dua peserta aktif dengan jumlah genap.']);
            }
            DB::table('arisan_programs')->where('id', $program)->update(['status' => 'Aktif', 'started_on' => now('Asia/Jakarta')->toDateString(), 'entitlement' => intdiv($count, 2) * $p->contribution, 'meeting_count' => intdiv($count, 2)]);
            Ledger::audit($r->user()->id, 'Mulai dan kunci peserta arisan #'.$program);
        });

        return back()->with('success', 'Program dimulai. Peserta, iuran, dan hak penerima dikunci.');
    }

    public function meeting(Request $r, int $program): RedirectResponse
    {
        $this->operator($r);
        $v = $r->validate(['date' => 'required|date_format:Y-m-d']);
        DB::transaction(function () use ($r, $v, $program): void {
            Ledger::lock();
            $p = $this->program($program);
            $last = DB::table('arisan_meetings')->where('program_id', $program)->orderByDesc('sequence')->first();
            $sequence = ($last?->sequence ?? 0) + 1;
            if ($sequence > $p->meeting_count || $v['date'] < $p->started_on || ($last && $v['date'] <= $last->date)) {
                throw ValidationException::withMessages(['date' => 'Tanggal harus berurutan sejak program dimulai dan jumlah pertemuan tidak boleh melebihi putaran.']);
            }
            $meeting = DB::table('arisan_meetings')->insertGetId(['program_id' => $program, 'sequence' => $sequence, 'date' => $v['date']]);
            foreach (DB::table('arisan_participants')->where('program_id', $program)->get() as $participant) {
                $bill = Ledger::bill($participant->member_id, substr($v['date'], 0, 7));
                DB::table('bill_items')->insert(['bill_id' => $bill, 'program_id' => $program, 'meeting_id' => $meeting, 'category' => $p->type === 'Emas' ? 'Arisan Emas' : 'Arisan', 'amount' => $p->contribution, 'due_date' => $v['date'], 'source_key' => 'meeting:'.$meeting.':member:'.$participant->member_id]);
                Ledger::refreshBill($bill);
            }
            Ledger::audit($r->user()->id, 'Pertemuan '.$sequence.' arisan #'.$program);
        });

        return back()->with('success', 'Pertemuan dan iuran seluruh peserta dibuat. Finalisasi tagihan draft sebelum pembayaran.');
    }

    public function recipients(Request $r, int $meeting): RedirectResponse
    {
        $this->operator($r);
        $v = $r->validate(['members' => 'required|array|size:2', 'members.*' => 'required|integer|distinct|exists:members,id']);
        DB::transaction(function () use ($r, $v, $meeting): void {
            Ledger::lock();
            $m = DB::table('arisan_meetings')->where('id', $meeting)->first();
            abort_unless($m, 404);
            $this->program($m->program_id);
            if ($m->date > now('Asia/Jakarta')->toDateString() || DB::table('arisan_recipients')->where('meeting_id', $meeting)->exists()) {
                throw ValidationException::withMessages(['members' => 'Hasil hanya dicatat sekali pada/sesudah tanggal pertemuan.']);
            }
            foreach ($v['members'] as $member) {
                if (! DB::table('arisan_participants')->where('program_id', $m->program_id)->where('member_id', $member)->exists() || DB::table('arisan_recipients')->where('program_id', $m->program_id)->where('member_id', $member)->exists()) {
                    throw ValidationException::withMessages(['members' => 'Pilih dua peserta berbeda yang belum pernah menerima pada program ini.']);
                }
                DB::table('arisan_recipients')->insert(['program_id' => $m->program_id, 'meeting_id' => $meeting, 'member_id' => $member]);
            }
            Ledger::audit($r->user()->id, 'Catat dua hasil undian pertemuan #'.$meeting);
        });

        return back()->with('success', 'Dua penerima dicatat. Penyerahan menunggu dana mencukupi.');
    }

    public function purchase(Request $r, int $recipient): RedirectResponse
    {
        $this->operator($r);
        $v = $r->validate(['date' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Jakarta')->toDateString(), 'purchase_amount' => 'required|integer|min:1|max:100000000', 'purchase_fee' => 'required|integer|min:0|max:100000000', 'price_per_gram' => 'required|integer|min:1|max:100000000', 'grams' => 'required|numeric|decimal:0,4|gt:0|max:100000', 'purity' => 'required|string|max:80', 'purchase_proof' => 'required|string|max:255', 'confirmed' => 'accepted']);
        DB::transaction(function () use ($r, $v, $recipient): void {
            Ledger::lock();
            $a = DB::table('arisan_recipients')->where('id', $recipient)->first();
            abort_unless($a, 404);
            $p = $this->program($a->program_id);
            $meeting = DB::table('arisan_meetings')->where('id', $a->meeting_id)->first();
            if ($p->type !== 'Emas' || $a->status !== 'Terpilih' || $v['date'] < $meeting->date) {
                throw ValidationException::withMessages(['recipient' => 'Pembelian emas belum tersedia atau sudah dicatat.']);
            }
            $cost = $v['purchase_amount'] + $v['purchase_fee'];
            $topUp = max(0, $cost - $p->entitlement);
            $refund = max(0, $p->entitlement - $cost);
            // The program must fund the entire entitlement, even if purchase costs less.
            Ledger::requireCash((int) $p->entitlement, $v['date'], $p->id);
            $base = ['program_id' => $p->id, 'recipient_id' => $recipient, 'date' => $v['date'], 'user_id' => $r->user()->id];
            if ($topUp) {
                DB::table('cash_entries')->insert($base + ['category' => 'Tambahan Arisan Emas', 'description' => 'Tambahan diterima atas persetujuan penerima #'.$recipient, 'amount' => $topUp]);
            }
            DB::table('cash_entries')->insert($base + ['category' => 'Pembelian Arisan Emas', 'description' => 'Pembelian + biaya penerima #'.$recipient.' · '.$v['purchase_proof'], 'amount' => -$cost]);
            if ($refund) {
                DB::table('cash_entries')->insert($base + ['category' => 'Sisa Arisan Emas', 'description' => 'Sisa hak dikembalikan kepada penerima #'.$recipient, 'amount' => -$refund]);
            }
            DB::table('arisan_recipients')->where('id', $recipient)->update(collect($v)->except(['date', 'confirmed'])->all() + ['status' => 'Dibeli', 'purchased_on' => $v['date'], 'top_up' => $topUp, 'refund' => $refund]);
            Ledger::audit($r->user()->id, 'Pembelian emas penerima #'.$recipient.'; tambahan Rp'.$topUp.'; sisa Rp'.$refund);
        }, 3);

        return back()->with('success', 'Pembelian, tambahan/sisa, dan kas dicatat. Selanjutnya catat serah terima emas.');
    }

    public function deliver(Request $r, int $recipient): RedirectResponse
    {
        $this->operator($r);
        $v = $r->validate(['date' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Jakarta')->toDateString(), 'confirmed' => 'accepted']);
        DB::transaction(function () use ($r, $v, $recipient): void {
            Ledger::lock();
            $a = DB::table('arisan_recipients')->where('id', $recipient)->first();
            abort_unless($a, 404);
            $p = $this->program($a->program_id);
            $m = DB::table('arisan_meetings')->where('id', $a->meeting_id)->first();
            if ($a->status === 'Diterima' || $v['date'] < $m->date || ($p->type === 'Emas' && ($a->status !== 'Dibeli' || $v['date'] < $a->purchased_on))) {
                throw ValidationException::withMessages(['date' => 'Penyerahan sudah dicatat atau tanggal/status belum sesuai.']);
            }
            if ($p->type === 'Uang') {
                Ledger::requireCash((int) $p->entitlement, $v['date'], $p->id);
                DB::table('cash_entries')->insert(['program_id' => $p->id, 'recipient_id' => $recipient, 'date' => $v['date'], 'category' => 'Penyerahan Arisan', 'description' => 'Hak penerima #'.$recipient, 'amount' => -$p->entitlement, 'user_id' => $r->user()->id]);
            }
            DB::table('arisan_recipients')->where('id', $recipient)->update(['status' => 'Diterima', 'delivered_on' => $v['date']]);
            Ledger::audit($r->user()->id, 'Serah terima arisan penerima #'.$recipient);
        }, 3);

        return back()->with('success', 'Penyerahan tercatat. Peserta tetap wajib membayar sampai putaran selesai.');
    }

    public function complete(Request $r, int $program): RedirectResponse
    {
        $this->operator($r);
        DB::transaction(function () use ($r, $program): void {
            Ledger::lock();
            $p = $this->program($program);
            $meetings = DB::table('arisan_meetings')->where('program_id', $program)->count();
            $delivered = DB::table('arisan_recipients')->where('program_id', $program)->where('status', 'Diterima')->count();
            $unpaid = DB::table('bill_items')->where('program_id', $program)->where('paid', false)->exists();
            if ($meetings !== $p->meeting_count || $delivered !== $p->meeting_count * 2 || $unpaid || (int) DB::table('cash_entries')->where('program_id', $program)->sum('amount') !== 0) {
                throw ValidationException::withMessages(['program' => 'Seluruh pertemuan, iuran, penyerahan, dan penyelesaian saldo program harus tuntas.']);
            }
            DB::table('arisan_programs')->where('id', $program)->update(['status' => 'Selesai']);
            Ledger::audit($r->user()->id, 'Selesaikan putaran arisan #'.$program);
        });

        return back()->with('success', 'Putaran selesai. Program baru dapat dibuat untuk peserta putaran berikutnya.');
    }
}
