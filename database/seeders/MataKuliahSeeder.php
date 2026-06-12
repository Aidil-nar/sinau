<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MataKuliah;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MataKuliahSeeder extends Seeder
{
    public function run(): void
    {
        // ── 1. Buat Dosen (jika belum ada) ──
        $dosen1 = User::firstOrCreate(
            ['email' => 'dosen1@sinaubareng.id'],
            ['username' => 'Dr. Budi Santoso', 'password' => bcrypt('password'), 'role' => 'dosen']
        );

        $dosen2 = User::firstOrCreate(
            ['email' => 'dosen2@sinaubareng.id'],
            ['username' => 'Prof. Siti Rahayu', 'password' => bcrypt('password'), 'role' => 'dosen']
        );

        $dosen3 = User::firstOrCreate(
            ['email' => 'dosen3@sinaubareng.id'],
            ['username' => 'Dr. Ahmad Wijaya', 'password' => bcrypt('password'), 'role' => 'dosen']
        );

        // ── 2. Buat Mata Kuliah ──
        $mataKuliahs = [
            'Algoritma dan Pemrograman',
            'Basis Data',
            'Struktur Data',
            'Pemrograman Web',
            'Jaringan Komputer',
            'Sistem Operasi',
            'Kecerdasan Buatan',
            'Rekayasa Perangkat Lunak',
            'Matematika Diskrit',
            'Statistika',
            'Pemrograman Berorientasi Objek',
            'Keamanan Informasi',
            'Cloud Computing',
            'Mobile Programming',
            'Machine Learning',
        ];

        foreach ($mataKuliahs as $nama) {
            MataKuliah::firstOrCreate(['nama_mk' => $nama]);
        }

        // ── 3. Hubungkan Dosen ke Mata Kuliah ──
        $allMk = MataKuliah::all();

        // Dosen 1: mengampu 5 MK pertama
        foreach ($allMk->slice(0, 5) as $mk) {
            DB::table('dosen_mata_kuliah')->updateOrInsert(
                ['dosen_id' => $dosen1->id, 'mata_kuliah_id' => $mk->id],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }

        // Dosen 2: mengampu MK 4-10
        foreach ($allMk->slice(3, 7) as $mk) {
            DB::table('dosen_mata_kuliah')->updateOrInsert(
                ['dosen_id' => $dosen2->id, 'mata_kuliah_id' => $mk->id],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }

        // Dosen 3: mengampu MK 8-15
        foreach ($allMk->slice(7) as $mk) {
            DB::table('dosen_mata_kuliah')->updateOrInsert(
                ['dosen_id' => $dosen3->id, 'mata_kuliah_id' => $mk->id],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}