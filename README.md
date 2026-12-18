# PerpusKu — Sistem Perpustakaan Digital

Proyek Ujian Akhir Semester (UAS) mata kuliah **Rekayasa Web** (Semester Gasal 2026/2027), Program Studi Sistem Informasi S-1, Universitas Pamulang.

## Identitas Mahasiswa
- **Nama:** Ricko Zahran Saputra
- **NIM:** 251011700630 *(digit terakhir `0` → Tema: PerpusKu - Sistem Perpustakaan Digital)*
- **Kelas:** 03SIFE005
- **Dosen Pengampu:** Samso Supriyatna, S.Kom., M.Kom.
- **Nama Proyek:** `uas_rekayasaweb_251011700630`
- **Stack:** PHP 8.2.12, Laravel 12, MySQL/MariaDB (XAMPP), Laravel Sanctum, Bootstrap 5, PHPUnit

## Deskripsi & Fitur Utama
Aplikasi pengelolaan perpustakaan digital berbasis multi-role (**Admin/Pustakawan** dan **Anggota**) yang dibangun dengan Laravel 12.

### Hak Akses & Modul
- **Autentikasi & Otorisasi Multi-Role:** Login, registrasi anggota baru, logout, redirect dashboard sesuai role, `RoleMiddleware` (respons HTTP `403`), dan `Gate` (`is-admin`, `is-anggota`).
- **Master Data & Katalog (Admin):** CRUD lengkap **Kategori** dan **Buku** dengan pagination, pencarian, filter kategori, Form Request berbahasa Indonesia, `old()`, serta upload sampul buku (`JPG/JPEG/PNG`, maks. `2 MB`, nama unik UUID, dan penghapusan otomatis berkas lama saat diperbarui/dihapus).
- **Katalog Buku (Anggota):** Pencarian dan filter buku beserta detail stok.
- **Transaksi Peminjaman & Pengembalian (`DB::transaction` + `lockForUpdate`):**
  1. Batas maksimal **3 buku aktif** per anggota.
  2. Stok buku **berkurang otomatis saat dipinjam** dan **bertambah otomatis saat dikembalikan**.
  3. Denda keterlambatan **Rp1.000/hari/buku** dihitung otomatis di server saat pengembalian terlambat.
- **RESTful API (`/api/v1`):** Autentikasi token Bearer via **Laravel Sanctum**, API Resource berformat konsisten (`success`, `message`, `data`), status HTTP tepat (`200`, `201`, `401`, `403`, `404`, `422`), integrasi **dashboard Blade menggunakan `fetch()`** lengkap dengan indikator *loading* dan penanganan galat, serta koleksi Postman di `docs/PerpusKu_API.postman_collection.json` (12 request).

## Struktur Basis Data (ERD)
Diagram ERD tersimpan di **`docs/erd.png`** dan mencakup 7 tabel utama:
`users`, `kategori`, `penerbit`, `buku`, `anggota`, `peminjaman`, `detail_peminjaman` (ditambah tabel bawaan Laravel dan `personal_access_tokens` Sanctum).

## Instalasi Lokal
1. Clone repositori dan masuk ke folder proyek:
   ```bash
   git clone <url-repositori-anda> uas_rekayasaweb_251011700630
   cd uas_rekayasaweb_251011700630
   ```
2. Pasang dependensi Composer:
   ```bash
   composer install
   ```
3. Salin `.env.example` menjadi `.env`, buat kunci aplikasi, lalu sesuaikan koneksi MySQL:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   ```env
   APP_NAME=PerpusKu
   APP_URL=[http://127.0.0.1:8000](http://127.0.0.1:8000)
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=uas_rekayasaweb_251011700630
   DB_USERNAME=root
   DB_PASSWORD=
   SESSION_DRIVER=file
   SESSION_DOMAIN=null
   SESSION_SECURE_COOKIE=false
   SESSION_SAME_SITE=lax
   ```
4. Buat database kosong `uas_rekayasaweb_251011700630` di MySQL/phpMyAdmin, lalu jalankan migrasi, seeder, dan symbolic link storage:
   ```bash
   php artisan migrate:fresh --seed
   php artisan storage:link
   ```
5. Jalankan server lokal:
   ```bash
   php artisan serve
   ```
   Akses di `http://127.0.0.1:8000`.

## Akun Uji (Hasil Seeder)
| Role | Email | Password |
| :--- | :--- | :--- |
| **Admin (Pustakawan)** | `admin@perpusku.test` | `password123` |
| **Admin Cadangan** | `pustakawan@perpusku.test` | `password123` |
| **Anggota 1** | `anggota1@perpusku.test` | `password123` |
| **Anggota 2–10** | `anggota2@perpusku.test` s/d `anggota10@perpusku.test` | `password123` |

## Keamanan Aplikasi & Analisis Ancaman
| Aspek Keamanan | Ancaman | Mitigasi & Letak Kode |
| :--- | :--- | :--- |
| **Proteksi CSRF** | Penyerang memicu aksi POST/PUT/DELETE dari situs lain menggunakan sesi korban. | Seluruh form memakai `@csrf` (`login.blade.php`, `register.blade.php`, `layouts/app.blade.php`, `kategori/*.blade.php`, `buku/*.blade.php`, `peminjaman/*.blade.php`), tag `<meta name="csrf-token">`, dan `$middleware->statefulApi()` di `bootstrap/app.php`. |
| **Mitigasi XSS** | Eksekusi skrip berbahaya dari input judul buku/catatan/nama di browser pengguna. | Seluruh output Blade memakai sintaks ter-escape `{{ }}` (bukan `{!! !!}`). Pada `fetch()` di `dashboard/admin.blade.php` dan `anggota.blade.php`, data API dirender memakai `textContent` sehingga aman dari DOM XSS. |
| **Mitigasi SQL Injection** | Manipulasi query database melalui kolom pencarian atau parameter URL/body. | Seluruh query memakai Eloquent ORM dan Query Builder berparameter (`BukuController.php`, `KategoriController.php`, `PeminjamanController.php`, `Api/*.php`) tanpa interpolasi SQL mentah. |
| **Hash Password** | Kebocoran password plaintext jika database diakses pihak tak berwenang. | Password di-hash dengan `Hash::make()` (`AuthController.php`, `DatabaseSeeder.php`) dan diverifikasi dengan `Hash::check()` / `Auth::attempt()`. |
| **Proteksi Mass Assignment** | Eskalasi hak akses (misal mengirim `role=admin` saat registrasi). | Setiap model mendefinisikan `$fillable` secara eksplisit (`app/Models/*.php`), input memakai `$request->validated()`, dan `AuthController::register()` memaksa `'role' => 'anggota'` di sisi server. |
| **Rate Limiting (Brute Force)** | Tebakan password berulang otomatis pada endpoint login. | Middleware `throttle:5,1` (maks. 5 percobaan/menit) pada `POST /login` (`routes/web.php`) dan `POST /api/v1/auth/login` (`routes/api.php`). |

## Dokumentasi RESTful API & Postman
Koleksi Postman (12 request lengkap dengan contoh respons): **`docs/PerpusKu_API.postman_collection.json`**.

| Method | Endpoint | Hak Akses | Keterangan |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/v1/auth/login` | Publik (throttle 5/mnt) | Login API & penerbitan token Sanctum |
| `GET` | `/api/v1/auth/me` | Sanctum | Profil pengguna aktif |
| `POST` | `/api/v1/auth/logout` | Sanctum | Mencabut token aktif |
| `GET` | `/api/v1/dashboard/ringkasan` | Sanctum | Ringkasan dashboard sesuai role |
| `GET` | `/api/v1/buku` | Sanctum | Daftar buku (filter `q`, `kategori_id`, `stok_tersedia`, `per_page`) |
| `GET` | `/api/v1/buku/{buku}` | Sanctum | Detail buku |
| `POST` | `/api/v1/buku` | Admin | Tambah buku baru (`201`) |
| `PUT/PATCH` | `/api/v1/buku/{buku}` | Admin | Perbarui buku (`200`) |
| `DELETE` | `/api/v1/buku/{buku}` | Admin | Hapus buku (`200`, atau `422` bila tercatat transaksi) |
| `GET` | `/api/v1/peminjaman` | Admin | Daftar transaksi peminjaman |
| `POST` | `/api/v1/peminjaman` | Admin | Aturan bisnis pinjam (`DB::transaction`, maks. 3 buku aktif) |
| `POST` | `/api/v1/peminjaman/{peminjaman}/kembalikan` | Admin | Aturan bisnis pengembalian & denda otomatis |

## Pengujian Otomatis (PHPUnit)
Jalankan seluruh automated test (memakai SQLite `:memory:` sesuai `phpunit.xml` agar database MySQL utama tetap aman):
```bash
php artisan test
```
Total **9 test lulus** (1 Unit + 8 Feature):
- `tests/Unit/ExampleTest.php`: sanity check unit test bawaan.
- `tests/Feature/ExampleTest.php`: redirect halaman utama `/` bagi tamu ke `/login`.
- `tests/Feature/PerpusKuTest.php` (7 test):
  1. Login Admin & Anggota beserta redirect sesuai role.
  2. Pembatasan akses role (`403`) pada route Admin.
  3. CRUD lengkap entitas Buku oleh Admin.
  4. Autentikasi Sanctum & CRUD RESTful API `/api/v1/buku` (`401`, `200`, `422`, `404`, `201`).
  5. Penolakan hak akses role Anggota (`403`) pada endpoint tulis API buku.
  6. Aturan bisnis batas maksimal 3 buku aktif dan pengurangan stok otomatis.
  7. Aturan bisnis pengembalian terlambat (denda Rp1.000/hari/buku) dan penambahan stok kembali.

## Dokumentasi Debugging (Gejala — Penyebab — Perbaikan)
1. **Error 500 `View [auth.login] not found`**
   - **Gejala:** Halaman `http://127.0.0.1:8000/login` gagal dimuat dengan pesan `InvalidArgumentException: View [auth.login] not found`.
   - **Penyebab:** Folder `auth` (`login.blade.php` dan `register.blade.php`) berada di dalam `resources/views/dashboard/auth/`, sedangkan `AuthController` memanggil `view('auth.login')`.
   - **Perbaikan:** Memindahkan folder ke `resources/views/auth/` sejajar dengan `dashboard`, lalu melakukan *hard refresh* browser.
2. **Error `419 Page Expired` saat Login & Logout**
   - **Gejala:** Pengiriman form POST login/logout gagal dengan status HTTP `419`; di `storage/framework/sessions/` terlihat dua file session terbentuk berselang 1–2 detik.
   - **Penyebab:** Ketidakcocokan penanganan cookie session pada browser Chrome dengan konfigurasi session lokal setelah restart otomatis server.
   - **Perbaikan:** Mengubah `.env` lokal ke `SESSION_DRIVER=file`, `SESSION_DOMAIN=null`, `SESSION_SECURE_COOKIE=false`, `SESSION_SAME_SITE=lax`, menjalankan `php artisan optimize:clear`, serta memverifikasi header `Set-Cookie` dan redirect `302 Found` melalui `curl.exe` dan Microsoft Edge.
3. **Peringatan `Undefined method 'check'/'user'/'isAdmin'` pada `routes/web.php`**
   - **Gejala:** Intelephense di VS Code menandai `auth()->check()` dan `auth()->user()->isAdmin()` sebagai *undefined method*.
   - **Penyebab:** Static analyzer tidak mengenali tipe model dari helper global `auth()` secara langsung.
   - **Perbaikan:** Mengganti helper dengan facade `Auth::user()` dan pengecekan `$user instanceof User` sebelum memanggil `$user->isAdmin()`.
4. **Kegagalan Asersi pada `tests/Feature/ExampleTest.php` Bawaan**
   - **Gejala:** Test bawaan mengharapkan route `/` mengembalikan HTTP `200`, namun menerima `302`.
   - **Penyebab:** Route `/` memang mengalihkan tamu yang belum login ke `/login`.
   - **Perbaikan:** Memperbarui `ExampleTest` memakai `$response->assertRedirect(route('login'))`.
5. **Pencegahan *N+1 Query* pada Halaman Daftar & Ringkasan API**
   - **Gejala:** Potensi lonjakan query relasi saat menampilkan daftar buku (kategori/penerbit) dan peminjaman (anggota/detail/buku).
   - **Penyebab:** *Lazy loading* relasi Eloquent di dalam perulangan Blade maupun API Resource.
   - **Perbaikan:** Menerapkan *eager loading* (`with(['kategori', 'penerbit'])`, `with(['anggota', 'petugas', 'detailPeminjaman.buku'])`, dan `withCount('buku')`).

## Konfigurasi & Simulasi Deployment Produksi
Konfigurasi lingkungan produksi (file `.env` **tidak** di-commit ke Git):
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=[https://domain-anda.example](https://domain-anda.example)
LOG_LEVEL=error
SESSION_SECURE_COOKIE=true
```
Perintah optimasi & rilis produksi:
```bash
composer install --optimize-autoloader --no-dev
php artisan storage:link
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
Simulasi produksi di lokal telah diverifikasi dengan mengaktifkan `APP_ENV=production` dan `APP_DEBUG=false` lalu menjalankan `config:cache`, `route:cache`, dan `view:cache` tanpa error. Untuk pengembangan/demo lokal berikutnya, kembalikan `APP_ENV=local`, `APP_DEBUG=true`, lalu jalankan `php artisan optimize:clear`.