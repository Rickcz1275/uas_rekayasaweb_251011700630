<?php

namespace Database\Seeders;

use App\Models\Anggota;
use App\Models\Buku;
use App\Models\DetailPeminjaman;
use App\Models\Kategori;
use App\Models\Peminjaman;
use App\Models\Penerbit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Admin (Pustakawan)
        $admin = User::create([
            'name' => 'Ricko Zahran Saputra',
            'email' => 'admin@perpusku.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        User::create([
            'name' => 'Pustakawan Cadangan',
            'email' => 'pustakawan@perpusku.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        // 2. Kategori (5 data)
        $namaKategori = ['Teknologi Informasi', 'Sastra & Fiksi', 'Bisnis & Ekonomi', 'Sejarah', 'Sains Populer'];
        $kategoriList = collect($namaKategori)->map(fn ($nama) => Kategori::create([
            'nama_kategori' => $nama,
            'slug' => Str::slug($nama),
            'deskripsi' => 'Koleksi buku kategori ' . $nama,
        ]));

        // 3. Penerbit (5 data)
        $penerbitData = [
            ['nama_penerbit' => 'Gramedia Pustaka Utama', 'alamat' => 'Jakarta Pusat', 'telepon' => '02153650110', 'email' => 'info@gpu.test'],
            ['nama_penerbit' => 'Informatika Bandung', 'alamat' => 'Bandung', 'telepon' => '0222533500', 'email' => 'info@informatika.test'],
            ['nama_penerbit' => 'Erlangga', 'alamat' => 'Jakarta Timur', 'telepon' => '0218717006', 'email' => 'info@erlangga.test'],
            ['nama_penerbit' => 'Mizan', 'alamat' => 'Bandung', 'telepon' => '0227802288', 'email' => 'info@mizan.test'],
            ['nama_penerbit' => 'Bentang Pustaka', 'alamat' => 'Yogyakarta', 'telepon' => '02747370635', 'email' => 'info@bentang.test'],
        ];
        $penerbitList = collect($penerbitData)->map(fn ($item) => Penerbit::create($item));

        // 4. Buku (12 data)
        $bukuData = [
            ['BK-001', '9786020111011', 'Belajar Laravel Modern', 'Andi Pratama', 0, 1, 2025, 5],
            ['BK-002', '9786020111028', 'Rekayasa Perangkat Lunak', 'Budi Santoso', 0, 1, 2024, 4],
            ['BK-003', '9786020111035', 'Basis Data Relasional', 'Citra Dewi', 0, 2, 2023, 3],
            ['BK-004', '9786020111042', 'Clean Architecture Praktis', 'Dedi Kurniawan', 0, 1, 2025, 2],
            ['BK-005', '9786020111059', 'Jejak Senja di Jakarta', 'Eka Putri', 1, 0, 2022, 6],
            ['BK-006', '9786020111066', 'Laskar Kota Tua', 'Fajar Nugroho', 1, 4, 2021, 4],
            ['BK-007', '9786020111073', 'Manajemen Bisnis Digital', 'Gita Sari', 2, 2, 2024, 5],
            ['BK-008', '9786020111080', 'Ekonomi Mikro Terapan', 'Hendra Wijaya', 2, 2, 2023, 3],
            ['BK-009', '9786020111097', 'Sejarah Nusantara Modern', 'Indra Gunawan', 3, 3, 2020, 4],
            ['BK-010', '9786020111103', 'Arsip Peradaban Maritim', 'Joko Susilo', 3, 0, 2022, 2],
            ['BK-011', '9786020111110', 'Astronomi untuk Pemula', 'Kartika Sari', 4, 0, 2024, 5],
            ['BK-012', '9786020111127', 'Fisika Sehari-hari', 'Lukman Hakim', 4, 2, 2023, 1],
        ];
        $bukuList = collect($bukuData)->map(fn ($b) => Buku::create([
            'kode_buku' => $b[0],
            'isbn' => $b[1],
            'judul' => $b[2],
            'penulis' => $b[3],
            'kategori_id' => $kategoriList[$b[4]]->id,
            'penerbit_id' => $penerbitList[$b[5]]->id,
            'tahun_terbit' => $b[6],
            'stok' => $b[7],
            'deskripsi' => 'Buku koleksi perpustakaan PerpusKu berjudul ' . $b[2] . '.',
        ]));

        // 5. Anggota (10 data)
        $namaAnggota = [
            'Rina Lestari', 'Dimas Aditya', 'Siti Rahma', 'Bagus Prasetyo', 'Nadia Amelia',
            'Taufik Hidayat', 'Wulan Permata', 'Arif Rahman', 'Maya Puspita', 'Rizky Maulana',
        ];
        $anggotaList = collect($namaAnggota)->values()->map(function ($nama, $i) {
            $num = str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT);
            $user = User::create([
                'name' => $nama,
                'email' => 'anggota' . ($i + 1) . '@perpusku.test',
                'password' => Hash::make('password123'),
                'role' => 'anggota',
            ]);

            return Anggota::create([
                'user_id' => $user->id,
                'kode_anggota' => "AGT-{$num}",
                'nama_lengkap' => $nama,
                'telepon' => '081234567' . $num,
                'alamat' => 'Jakarta Selatan No. ' . ($i + 1),
                'tanggal_daftar' => Carbon::now()->subDays(30 - $i)->toDateString(),
                'status' => 'aktif',
            ]);
        });

        // 6. Contoh Peminjaman (2 aktif, 1 selesai terlambat dengan denda Rp3.000)
        $p1 = Peminjaman::create([
            'kode_peminjaman' => 'PJM-2026-0001',
            'anggota_id' => $anggotaList[0]->id,
            'petugas_id' => $admin->id,
            'tanggal_pinjam' => Carbon::now()->subDays(2)->toDateString(),
            'tanggal_jatuh_tempo' => Carbon::now()->addDays(5)->toDateString(),
            'status' => 'dipinjam',
            'total_denda' => 0,
        ]);
        DetailPeminjaman::create(['peminjaman_id' => $p1->id, 'buku_id' => $bukuList[0]->id, 'jumlah' => 1, 'status_item' => 'dipinjam']);
        DetailPeminjaman::create(['peminjaman_id' => $p1->id, 'buku_id' => $bukuList[1]->id, 'jumlah' => 1, 'status_item' => 'dipinjam']);

        $p2 = Peminjaman::create([
            'kode_peminjaman' => 'PJM-2026-0002',
            'anggota_id' => $anggotaList[1]->id,
            'petugas_id' => $admin->id,
            'tanggal_pinjam' => Carbon::now()->subDays(10)->toDateString(),
            'tanggal_jatuh_tempo' => Carbon::now()->subDays(3)->toDateString(),
            'status' => 'terlambat',
            'total_denda' => 0,
        ]);
        DetailPeminjaman::create(['peminjaman_id' => $p2->id, 'buku_id' => $bukuList[2]->id, 'jumlah' => 1, 'status_item' => 'dipinjam']);

        $p3 = Peminjaman::create([
            'kode_peminjaman' => 'PJM-2026-0003',
            'anggota_id' => $anggotaList[2]->id,
            'petugas_id' => $admin->id,
            'tanggal_pinjam' => Carbon::now()->subDays(15)->toDateString(),
            'tanggal_jatuh_tempo' => Carbon::now()->subDays(8)->toDateString(),
            'tanggal_kembali' => Carbon::now()->subDays(5)->toDateString(),
            'status' => 'kembali',
            'total_denda' => 3000,
            'catatan' => 'Terlambat 3 hari x Rp1.000/hari.',
        ]);
        DetailPeminjaman::create([
            'peminjaman_id' => $p3->id,
            'buku_id' => $bukuList[4]->id,
            'jumlah' => 1,
            'tanggal_kembali_item' => Carbon::now()->subDays(5)->toDateString(),
            'denda_item' => 3000,
            'status_item' => 'kembali',
        ]);
    }
}