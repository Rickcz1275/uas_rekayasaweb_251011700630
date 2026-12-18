<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Kategori;
use App\Models\Penerbit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PerpusKuTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(): User
    {
        return User::create([
            'name' => 'Admin Test',
            'email' => 'admin.test@perpusku.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);
    }

    private function buatAnggota(string $email = 'anggota.test@perpusku.test', string $kode = 'AGT-T01'): array
    {
        $user = User::create([
            'name' => 'Anggota Test',
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => 'anggota',
        ]);

        $anggota = Anggota::create([
            'user_id' => $user->id,
            'kode_anggota' => $kode,
            'nama_lengkap' => 'Anggota Test',
            'telepon' => '081234567890',
            'alamat' => 'Jakarta Barat',
            'tanggal_daftar' => today()->toDateString(),
            'status' => 'aktif',
        ]);

        return [$user, $anggota];
    }

    private function buatBuku(string $kode = 'BK-T01', int $stok = 5): Buku
    {
        $kategori = Kategori::firstOrCreate(
            ['slug' => 'teknologi'],
            ['nama_kategori' => 'Teknologi', 'deskripsi' => 'Kategori uji']
        );

        $penerbit = Penerbit::firstOrCreate(
            ['nama_penerbit' => 'Penerbit Uji'],
            ['alamat' => 'Jakarta', 'telepon' => '021000000', 'email' => 'uji@penerbit.test']
        );

        return Buku::create([
            'kode_buku' => $kode,
            'judul' => 'Buku Uji ' . $kode,
            'penulis' => 'Penulis Uji',
            'kategori_id' => $kategori->id,
            'penerbit_id' => $penerbit->id,
            'tahun_terbit' => 2026,
            'stok' => $stok,
            'deskripsi' => 'Data pengujian otomatis.',
        ]);
    }

    public function test_admin_dan_anggota_dapat_login_sesuai_role(): void
    {
        $admin = $this->buatAdmin();
        [$anggotaUser] = $this->buatAnggota();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);

        $this->post('/logout')->assertRedirect(route('login'));

        $this->post('/login', [
            'email' => $anggotaUser->email,
            'password' => 'password123',
        ])->assertRedirect(route('anggota.dashboard'));

        $this->assertAuthenticatedAs($anggotaUser);
    }

    public function test_anggota_ditolak_403_saat_mengakses_route_admin(): void
    {
        [$anggotaUser] = $this->buatAnggota();

        $this->actingAs($anggotaUser)
            ->get(route('admin.dashboard'))
            ->assertStatus(403);

        $this->actingAs($anggotaUser)
            ->get(route('admin.buku.index'))
            ->assertStatus(403);
    }

    public function test_admin_dapat_melakukan_crud_buku(): void
    {
        $admin = $this->buatAdmin();
        $bukuAwal = $this->buatBuku('BK-AWAL', 3);

        $this->actingAs($admin)
            ->post(route('admin.buku.store'), [
                'kode_buku' => 'BK-CRUD-01',
                'judul' => 'Pengujian Laravel Lengkap',
                'penulis' => 'Ricko Zahran Saputra',
                'kategori_id' => $bukuAwal->kategori_id,
                'penerbit_id' => $bukuAwal->penerbit_id,
                'tahun_terbit' => 2026,
                'stok' => 7,
                'deskripsi' => 'CRUD create test',
            ])
            ->assertRedirect(route('admin.buku.index'));

        $this->assertDatabaseHas('buku', [
            'kode_buku' => 'BK-CRUD-01',
            'judul' => 'Pengujian Laravel Lengkap',
            'stok' => 7,
        ]);

        $buku = Buku::where('kode_buku', 'BK-CRUD-01')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.buku.index'))
            ->assertOk()
            ->assertSee('Pengujian Laravel Lengkap');

        $this->actingAs($admin)
            ->put(route('admin.buku.update', $buku), [
                'kode_buku' => 'BK-CRUD-01',
                'judul' => 'Pengujian Laravel Edisi Revisi',
                'penulis' => 'Ricko Zahran Saputra',
                'kategori_id' => $bukuAwal->kategori_id,
                'penerbit_id' => $bukuAwal->penerbit_id,
                'tahun_terbit' => 2026,
                'stok' => 9,
            ])
            ->assertRedirect(route('admin.buku.index'));

        $this->assertDatabaseHas('buku', [
            'id' => $buku->id,
            'judul' => 'Pengujian Laravel Edisi Revisi',
            'stok' => 9,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.buku.destroy', $buku))
            ->assertRedirect(route('admin.buku.index'));

        $this->assertDatabaseMissing('buku', ['id' => $buku->id]);
    }

    public function test_api_buku_menegakkan_autentikasi_sanctum_dan_crud_admin(): void
    {
        $admin = $this->buatAdmin();
        $bukuAwal = $this->buatBuku('BK-API-00', 4);

        $this->getJson('/api/v1/buku')
            ->assertStatus(401)
            ->assertJson(['success' => false]);

        $tokenAdmin = $admin->createToken('test-admin')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $tokenAdmin)
            ->getJson('/api/v1/buku?q=BK-API-00')
            ->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonPath('meta.total', 1);

        $this->withHeader('Authorization', 'Bearer ' . $tokenAdmin)
            ->postJson('/api/v1/buku', [])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->withHeader('Authorization', 'Bearer ' . $tokenAdmin)
            ->getJson('/api/v1/buku/99999')
            ->assertStatus(404)
            ->assertJson(['success' => false]);

        $create = $this->withHeader('Authorization', 'Bearer ' . $tokenAdmin)
            ->postJson('/api/v1/buku', [
                'kode_buku' => 'BK-API-NEW',
                'judul' => 'RESTful API Sanctum',
                'penulis' => 'Admin Test',
                'kategori_id' => $bukuAwal->kategori_id,
                'penerbit_id' => $bukuAwal->penerbit_id,
                'tahun_terbit' => 2026,
                'stok' => 5,
            ])
            ->assertStatus(201)
            ->assertJson(['success' => true]);

        $bukuBaruId = $create->json('data.id');

        $this->withHeader('Authorization', 'Bearer ' . $tokenAdmin)
            ->putJson("/api/v1/buku/{$bukuBaruId}", [
                'kode_buku' => 'BK-API-NEW',
                'judul' => 'RESTful API Sanctum v2',
                'penulis' => 'Admin Test',
                'kategori_id' => $bukuAwal->kategori_id,
                'penerbit_id' => $bukuAwal->penerbit_id,
                'tahun_terbit' => 2026,
                'stok' => 8,
            ])
            ->assertOk()
            ->assertJsonPath('data.judul', 'RESTful API Sanctum v2');

        $this->withHeader('Authorization', 'Bearer ' . $tokenAdmin)
            ->deleteJson("/api/v1/buku/{$bukuBaruId}")
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_api_buku_menolak_role_anggota_dengan_status_403(): void
    {
        [$anggotaUser] = $this->buatAnggota('anggota.api@perpusku.test', 'AGT-T02');
        $buku = $this->buatBuku('BK-API-403', 2);
        $tokenAnggota = $anggotaUser->createToken('test-anggota')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $tokenAnggota)
            ->postJson('/api/v1/buku', [
                'kode_buku' => 'BK-DITOLAK',
                'judul' => 'Tidak Boleh Tambah',
                'penulis' => 'Anggota',
                'kategori_id' => $buku->kategori_id,
                'penerbit_id' => $buku->penerbit_id,
                'tahun_terbit' => 2026,
                'stok' => 1,
            ])
            ->assertStatus(403)
            ->assertJson(['success' => false]);
    }

    public function test_aturan_bisnis_maksimal_tiga_buku_aktif_dan_stok_berkurang(): void
    {
        $admin = $this->buatAdmin();
        [, $anggota] = $this->buatAnggota('kuota@perpusku.test', 'AGT-T03');
        $b1 = $this->buatBuku('BK-Q1', 3);
        $b2 = $this->buatBuku('BK-Q2', 3);
        $b3 = $this->buatBuku('BK-Q3', 3);
        $b4 = $this->buatBuku('BK-Q4', 3);

        $this->actingAs($admin)
            ->post(route('admin.peminjaman.store'), [
                'anggota_id' => $anggota->id,
                'tanggal_pinjam' => today()->toDateString(),
                'tanggal_jatuh_tempo' => today()->addDays(7)->toDateString(),
                'buku_ids' => [$b1->id, $b2->id],
            ])
            ->assertSessionHasNoErrors();

        $this->assertEquals(2, $b1->fresh()->stok);
        $this->assertEquals(2, $b2->fresh()->stok);

        $this->actingAs($admin)
            ->post(route('admin.peminjaman.store'), [
                'anggota_id' => $anggota->id,
                'tanggal_pinjam' => today()->toDateString(),
                'tanggal_jatuh_tempo' => today()->addDays(7)->toDateString(),
                'buku_ids' => [$b3->id, $b4->id],
            ])
            ->assertSessionHasErrors('buku_ids');

        $this->assertEquals(3, $b3->fresh()->stok);
        $this->assertEquals(3, $b4->fresh()->stok);

        $this->actingAs($admin)
            ->post(route('admin.peminjaman.store'), [
                'anggota_id' => $anggota->id,
                'tanggal_pinjam' => today()->toDateString(),
                'tanggal_jatuh_tempo' => today()->addDays(7)->toDateString(),
                'buku_ids' => [$b3->id],
            ])
            ->assertSessionHasNoErrors();

        $this->assertEquals(2, $b3->fresh()->stok);
        $this->assertEquals(3, $anggota->fresh()->jumlahBukuAktif());
    }

    public function test_aturan_bisnis_pengembalian_terlambat_menghitung_denda_dan_menambah_stok(): void
    {
        $admin = $this->buatAdmin();
        [, $anggota] = $this->buatAnggota('denda@perpusku.test', 'AGT-T04');
        $buku = $this->buatBuku('BK-DENDA', 2);

        $this->actingAs($admin)
            ->post(route('admin.peminjaman.store'), [
                'anggota_id' => $anggota->id,
                'tanggal_pinjam' => today()->subDays(10)->toDateString(),
                'tanggal_jatuh_tempo' => today()->subDays(3)->toDateString(),
                'buku_ids' => [$buku->id],
            ])
            ->assertSessionHasNoErrors();

        $this->assertEquals(1, $buku->fresh()->stok);

        $peminjaman = $anggota->peminjaman()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.peminjaman.kembalikan', $peminjaman), [
                'tanggal_kembali' => today()->toDateString(),
            ])
            ->assertRedirect(route('admin.peminjaman.show', $peminjaman));

        $peminjaman->refresh();

        $this->assertEquals('kembali', $peminjaman->status);
        $this->assertEquals(3000, $peminjaman->total_denda);
        $this->assertEquals(2, $buku->fresh()->stok);
    }
}