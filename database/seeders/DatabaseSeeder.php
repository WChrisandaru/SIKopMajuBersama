<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['bendahara' => 'Bendahara Demo', 'ketua' => 'Ketua Demo'] as $role => $name) {
            DB::table('users')->updateOrInsert(['email' => $role.'@koperasi.test'], ['name' => $name, 'password' => Hash::make('KoperasiDemo2026!'), 'role' => $role, 'created_at' => now(), 'updated_at' => now()]);
        }
        if (DB::table('members')->exists()) {
            $this->command?->warn('Database sudah berisi anggota. Seeder demo dilewati agar data tidak tercampur. Gunakan migrate:fresh --seed hanya untuk database demo yang boleh direset.');

            return;
        }
        $uid = DB::table('users')->where('role', 'bendahara')->value('id');
        foreach (['Anindya Putri', 'Bima Pratama', 'Citra Lestari', 'Damar Wicaksono', 'Elisa Kartika', 'Farhan Nugraha', 'Gita Maharani', 'Hendra Saputra', 'Intan Permata', 'Joko Santoso', 'Kirana Dewi', 'Laras Wulandari'] as $i => $name) {
            $id = DB::table('members')->insertGetId(['number' => sprintf('MB-%03d', $i + 1), 'name' => $name, 'contact' => '080000'.sprintf('%04d', $i + 1), 'address' => 'Alamat contoh, Blok '.chr(65 + $i), 'status' => 'Aktif']);
            $components = [
                ['Simpanan Wajib', 15000],
                ['Arisan', 100000],
                ['Arisan Emas', 15000],
                ['Sosial', 10000],
            ];
            $billId = DB::table('bills')->insertGetId(['member_id' => $id, 'period' => '2026-12', 'amount' => array_sum(array_column($components, 1)), 'status' => 'Final']);
            foreach ($components as [$category, $amount]) {
                DB::table('bill_items')->insert(['bill_id' => $billId, 'category' => $category, 'amount' => $amount, 'due_date' => '2026-12-15']);
            }
            DB::table('savings')->insert(['member_id' => $id, 'type' => 'Pokok', 'date' => '2026-01-01', 'amount' => 500000]);
            DB::table('savings')->insert(['member_id' => $id, 'type' => 'Sukarela', 'date' => '2026-10-01', 'amount' => ($i + 1) * 250000]);
            if ($i < 5) {
                DB::table('loans')->insert(['member_id' => $id, 'type' => $i % 2 ? 'Sebrakan' : 'Reguler', 'principal' => 5000000, 'balance' => 3000000, 'due' => $i < 2 ? '2026-10-25' : '2026-12-25', 'status' => 'Aktif']);
            }
        }
        DB::table('member_number_sequences')->where('id', 1)->update(['last_number' => 12]);
        DB::table('cash_entries')->insert(['date' => '2026-10-01', 'category' => 'Saldo awal demo', 'description' => 'Saldo awal ilustratif; bukan data koperasi', 'amount' => 25000000, 'user_id' => $uid]);
        $program = DB::table('arisan_programs')->insertGetId([
            'name' => 'Arisan Uang Demo Periode 2026',
            'type' => 'Uang',
            'status' => 'Aktif',
            'contribution' => 100000,
            'entitlement' => 600000,
            'meeting_count' => 6,
            'started_on' => '2026-01-01',
            'created_at' => now(),
        ]);
        foreach (range(1, 12) as $memberNumber) {
            DB::table('arisan_participants')->insert(['program_id' => $program, 'member_id' => DB::table('members')->where('number', sprintf('MB-%03d', $memberNumber))->value('id')]);
        }
        foreach (range(1, 2) as $meetingNumber) {
            $meeting = DB::table('arisan_meetings')->insertGetId(['program_id' => $program, 'sequence' => $meetingNumber, 'date' => sprintf('2026-%02d-15', $meetingNumber)]);
            foreach (range(($meetingNumber - 1) * 2 + 1, $meetingNumber * 2) as $recipientNumber) {
                DB::table('arisan_recipients')->insert(['program_id' => $program, 'meeting_id' => $meeting, 'member_id' => DB::table('members')->where('number', sprintf('MB-%03d', $recipientNumber))->value('id'), 'status' => 'Diterima', 'delivered_on' => sprintf('2026-%02d-15', $meetingNumber)]);
            }
        }
        // Pinjaman demo lengkap (tarif, jadwal, pencairan, pembayaran). Dilewati saat pengujian
        // karena test memakai data dasar di atas (pinjaman data lama).
        if (! app()->runningUnitTests()) {
            $demoSeeder = 'Database\\Seeders\\DemoPinjamanSeeder';
            if (class_exists($demoSeeder)) {
                $this->call($demoSeeder);
            }
        }
    }
}
