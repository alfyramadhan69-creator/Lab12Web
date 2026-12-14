# Lab12Web — PHP OOP, Autentikasi, dan REST API

Aplikasi **Data Barang** berbasis PHP OOP dan MySQL dengan struktur modular (front controller, routing whitelist, template bersama) yang dilengkapi **registrasi, login, logout, session, pembatasan akses berdasarkan role**, serta **REST API JSON** yang dikonsumsi lewat **Fetch (AJAX)**.

| | |
|---|---|
| **Nama** | Alfy Ramadhan |
| **NIM** | 312510298 |
| **Kelas** | I251C |
| **Program Studi** | Teknik Informatika, Universitas Pelita Bangsa |
| **Mata Kuliah** | Pemrograman Web |
| **Praktikum** | 10 - PHP OOP dan Framework Modular · 11 - Autentikasi dan Manajemen Sesi PHP · 12 - Integrasi API dan Web Dinamis |
| | |
> Praktikum 11 dan 12 **melanjutkan project yang sama** (folder `lab10_php_oop`, repository `Lab11Web`). Tidak ada project atau folder aplikasi baru; yang bertambah hanyalah class `Auth`, modul `auth`, `dashboard`, `admin`, dan perubahan pada `Database`, `index.php`, serta `sidebar.php`.

## Daftar Isi

1. [Fitur](#fitur)
2. [Kebutuhan Perangkat](#kebutuhan-perangkat)
3. [Instalasi dan Cara Menjalankan](#instalasi-dan-cara-menjalankan)
4. [Konfigurasi dan Skema Database](#konfigurasi-dan-skema-database)
5. [Struktur Direktori](#struktur-direktori)
6. [Daftar Route](#daftar-route)
7. [REST API Artikel (Praktikum 12)](#rest-api-artikel-praktikum-12)
8. [Alur Autentikasi](#alur-autentikasi)
9. [Fitur Keamanan](#fitur-keamanan)
10. [Akun Uji](#akun-uji)
11. [Skenario Pengujian](#skenario-pengujian)
12. [Hasil Pengujian (Screenshot)](#hasil-pengujian-screenshot)
13. [Pemecahan Masalah](#pemecahan-masalah)
14. [Catatan Keterbatasan](#catatan-keterbatasan)

## Fitur

**Praktikum 10 — OOP dan Framework Modular**

- Class library `Form` (text, textarea, select, radio, checkbox, password, date, file), `Database` (prepared statement, whitelist skema), dan `Helper` (escape, CSRF, validasi, upload, redirect).
- Front controller `index.php` dengan routing whitelist, halaman 404 (status HTTP benar), dan URL rewrite `.htaccess`.
- CRUD Data Barang dengan upload gambar dan penghapusan hanya lewat POST + token CSRF.

**Praktikum 11 — Autentikasi dan Manajemen Sesi**

- Registrasi dengan validasi server-side, email unik, dan password di-hash (`password_hash()`).
- Login dengan `password_verify()`, `session_regenerate_id(true)`, dan pesan gagal yang umum.
- Logout yang menghapus data session dan cookie session (lewat form POST + CSRF).
- Dashboard dan halaman profil yang hanya dapat dibuka setelah login.
- Rute tambah, ubah, dan hapus (barang dan artikel) dilindungi di sisi server oleh router.
- Pembatasan role: route `admin/kelola` hanya untuk `admin`, role lain ditolak dengan 403.
- Sidebar dinamis sesuai status login dan role.

**Praktikum 12 — Integrasi API dan Web Dinamis**

- Endpoint REST API `api/artikel.php` yang selalu mengirim JSON murni (`Content-Type: application/json`) dengan status HTTP yang sesuai.
- `GET` membaca daftar artikel; `POST` menambah artikel (wajib login, token CSRF, dan validasi server).
- Method lain ditolak dengan `405`, kegagalan server dibalas `500` dengan pesan umum.
- Halaman demo `artikel/api-demo` memakai **Fetch API** (`assets/js/artikel-api.js`) untuk memuat daftar dan mengirim form **tanpa reload**, lengkap dengan keadaan loading, kosong, dan error.

## Kebutuhan Perangkat

- XAMPP (Apache + MariaDB/MySQL) atau Laragon
- PHP 8.1 atau lebih baru (dikembangkan dengan PHP 8.4); ekstensi `mysqli` (mysqlnd) dan `fileinfo` aktif
- Apache dengan `mod_rewrite` aktif dan `AllowOverride All`
- Browser (Chrome), phpMyAdmin, Visual Studio Code, dan Git

## Instalasi dan Cara Menjalankan

1. Salin folder project ke `htdocs`, sehingga path-nya `C:\xampp\htdocs\lab10_php_oop`.
2. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Siapkan database (pilih salah satu):
   - **Instalasi baru:** jalankan isi `database/latihan_oop.sql` di tab **SQL** phpMyAdmin. File ini membuat database `latihan_oop`, tabel `users` (sudah dengan `password_hash` dan `role`), tabel `data_barang`, tabel `artikel`, tiga data barang awal, dan dua artikel contoh.
   - **Database yang sudah ada:** jalankan `database/praktikum11_migrasi.sql` (kolom `password_hash` dan `role`) dan `database/praktikum12_artikel.sql` (tabel `artikel`).
4. Sesuaikan kredensial di `config.php` bila perlu (bawaan: host `localhost`, user `root`, tanpa password, database `latihan_oop`).
5. Buka `http://localhost/lab10_php_oop/`, lalu daftar akun lewat `/auth/register`.

> Nama folder harus `lab10_php_oop`. Bila berbeda, ubah `RewriteBase` di `.htaccess` dan konstanta `BASE_URL` di `index.php`.

## Konfigurasi dan Skema Database

Koneksi dikonfigurasi di `config.php` (dipisahkan dari class `Database`):

```php
$config = [
    "host"     => "localhost",
    "username" => "root",
    "password" => "",
    "db_name"  => "latihan_oop"
];
```

**Tabel `users`** (perubahan Praktikum 11: kolom `password_hash` dan `role`)

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | INT, AUTO_INCREMENT | Primary key |
| `nama` | VARCHAR(100) | Nama pengguna |
| `email` | VARCHAR(120), **UNIQUE** | Dipakai untuk login |
| `password_hash` | VARCHAR(255) | Hasil `password_hash()`, bukan password asli |
| `role` | VARCHAR(20), default `'user'` | `user` atau `admin` |

```sql
ALTER TABLE users
    ADD COLUMN password_hash VARCHAR(255) NULL AFTER email,
    ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'user';
-- isi/hapus akun lama yang belum punya hash, lalu:
ALTER TABLE users MODIFY password_hash VARCHAR(255) NOT NULL;
```

**Tabel `artikel`** (Praktikum 12)

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | INT, AUTO_INCREMENT | Primary key |
| `judul` | VARCHAR(150) | Judul artikel (maks. 150 karakter) |
| `isi` | TEXT | Isi artikel (maks. 5000 karakter divalidasi di API) |

**Tabel `data_barang`** (Praktikum 10): `id_barang` (PK), `kategori`, `nama`, `gambar`, `harga_beli`, `harga_jual`, `stok`.

> Role `admin` tidak dapat dipilih saat registrasi. Atur lewat phpMyAdmin:
> `UPDATE users SET role = 'admin' WHERE email = 'admin@example.com';`

## Struktur Direktori

```
lab10_php_oop/
├── .htaccess                  # URL rewrite ke index.php
├── config.php                 # konfigurasi koneksi database
├── index.php                  # front controller: session, router, proteksi route
├── class/
│   ├── Auth.php               # [P11] check, user, requireLogin, requireRole
│   ├── Database.php           # [P11] + findUserByEmail, registerUser, getUsersWithRole; [P12] + getAllArticles, insertArticle
│   ├── Form.php               # pembuat form dinamis
│   └── Helper.php             # escape, CSRF, validasi, upload, redirect
├── api/                       # [P12] endpoint JSON
│   └── artikel.php            # GET dan POST artikel
├── module/
│   ├── artikel/               # contoh modul; [P12] api-demo.php (halaman pemanggil API)
│   ├── barang/                # CRUD Data Barang (tambah/ubah/hapus dilindungi login)
│   ├── auth/                  # [P11] register.php, login.php, logout.php
│   ├── dashboard/             # [P11] index.php, profil.php
│   └── admin/                 # [P11] kelola.php (khusus role admin)
├── template/
│   ├── header.php
│   ├── sidebar.php            # [P11] menu dinamis sesuai login/role
│   └── footer.php
├── assets/
│   ├── js/artikel-api.js      # [P12] Fetch GET dan POST
│   ├── css/style.css
│   └── img/                   # gambar barang
├── database/
│   ├── latihan_oop.sql        # instalasi baru
│   ├── praktikum11_migrasi.sql# migrasi tabel users (P11)
│   └── praktikum12_artikel.sql# tabel artikel (P12)
├── latihan/                   # latihan Praktikum 10
└── screenshots/
    ├── 01 … 32 *.png          # bukti Praktikum 10
    ├── praktikum11/           # bukti Praktikum 11
    └── praktikum12/           # bukti Praktikum 12
```

## Daftar Route

Semua route didaftarkan pada whitelist di `index.php`. URL yang tidak terdaftar atau memiliki lebih dari dua segmen menghasilkan **404**.

| Route | File | Akses |
|---|---|---|
| `/artikel/index` | `module/artikel/index.php` | Publik (route default) |
| `/artikel/tambah` | `module/artikel/tambah.php` | Login |
| `/artikel/ubah` | `module/artikel/ubah.php` | Login |
| `/artikel/api-demo` | `module/artikel/api-demo.php` | Publik (melihat); mengirim artikel wajib login |
| `/barang/index` | `module/barang/index.php` | Publik |
| `/barang/tambah` | `module/barang/tambah.php` | Login |
| `/barang/ubah?id=N` | `module/barang/ubah.php` | Login |
| `/barang/hapus` | `module/barang/hapus.php` | Login, hanya POST + CSRF |
| `/auth/register` | `module/auth/register.php` | Publik |
| `/auth/login` | `module/auth/login.php` | Publik (tamu) |
| `/auth/logout` | `module/auth/logout.php` | Konfirmasi (GET), keluar (POST + CSRF) |
| `/dashboard/index` | `module/dashboard/index.php` | Login |
| `/dashboard/profil` | `module/dashboard/profil.php` | Login |
| `/admin/kelola` | `module/admin/kelola.php` | Login + role `admin` (selain itu 403) |

Contoh URL: `http://localhost/lab10_php_oop/dashboard/index`.

## REST API Artikel (Praktikum 12)

Endpoint berupa file PHP mandiri di `api/artikel.php` yang mengirim JSON murni, terpisah dari template HTML. Alamat lengkap: `http://localhost/lab10_php_oop/api/artikel.php`.

| Method | Tujuan | Autentikasi | Status sukses |
|---|---|---|---|
| `GET` | Membaca seluruh artikel (terbaru lebih dulu) | Tidak perlu | `200` |
| `POST` | Menambah artikel | **Wajib login** + header `X-CSRF-Token` | `201` |
| Method lain (`PUT`, `PATCH`, `DELETE`, dst.) | — | — | `405` (header `Allow`) |

**GET — contoh respons (200)**

```json
{
  "success": true,
  "data": [
    { "id": "2", "judul": "Mengenal JSON", "isi": "JSON adalah format pertukaran data berbentuk teks." },
    { "id": "1", "judul": "Belajar REST API", "isi": "REST API memakai HTTP method dan resource untuk bertukar data." }
  ]
}
```

Bila tabel kosong, `data` berupa array kosong: `{"success":true,"data":[]}`.

**POST — request**

```
POST /lab10_php_oop/api/artikel.php
Content-Type: application/json
X-CSRF-Token: <token dari halaman api-demo>
Cookie: PHPSESSID=<session login>

{ "judul": "Belajar Fetch API", "isi": "Fetch mengirim request HTTP dari JavaScript tanpa reload halaman." }
```

**POST — respons**

| Kondisi | Status | Contoh body |
|---|---|---|
| Berhasil | `201` | `{"success":true,"message":"Artikel berhasil ditambahkan","id":3}` |
| Belum login | `401` | `{"success":false,"message":"Silakan login terlebih dahulu"}` |
| Token CSRF salah/tidak ada | `403` | `{"success":false,"message":"Token keamanan tidak valid"}` |
| Body bukan JSON | `400` | `{"success":false,"message":"Body request harus berupa JSON"}` |
| Judul/isi kosong | `400` | `{"success":false,"message":"Judul dan isi wajib diisi"}` |
| Judul > 150 atau isi > 5000 karakter | `400` | `{"success":false,"message":"Judul maksimal 150 karakter dan isi maksimal 5000 karakter"}` |
| Gagal menyimpan / error server | `500` | `{"success":false,"message":"Terjadi kesalahan pada server"}` |

Detail exception tidak pernah dikirim ke client; hanya dicatat dengan `error_log()`.

**Uji cepat lewat terminal**

```
curl.exe -i http://localhost/lab10_php_oop/api/artikel.php
curl.exe -i -X POST -H "Content-Type: application/json" -d "{}" http://localhost/lab10_php_oop/api/artikel.php
curl.exe -i -X PUT http://localhost/lab10_php_oop/api/artikel.php
```

Perintah pertama menghasilkan `200` dan JSON artikel, kedua `401` (belum login), ketiga `405`.

**Sisi frontend:** halaman `/artikel/api-demo` memuat `assets/js/artikel-api.js`. `loadArtikel()` memanggil `fetch()` (GET), memeriksa `response.ok` dan `success`, lalu menampilkan data dengan `textContent` (aman dari HTML injection). `kirimArtikel()` mengirim POST dengan `JSON.stringify()` dan header CSRF, lalu memuat ulang daftar tanpa reload.

## Alur Autentikasi

```
Browser ── kredensial (POST /auth/login + token CSRF) ──▶ index.php
   index.php: session_start() → router → module/auth/login.php
   login.php: findUserByEmail() → password_verify()
        ├─ gagal  → pesan umum "Email atau password tidak sesuai."
        └─ benar  → session_regenerate_id(true) → $_SESSION['user'] = {id, nama, email, role}
                    → redirect /dashboard/index

Route terlindungi: router memeriksa $protectedRoutes → Auth::requireLogin()
   belum login → redirect /auth/login
Route khusus role: $roleRoutes → Auth::requireRole('admin')
   role tidak sesuai → 403

Logout: POST /auth/logout + CSRF → kosongkan $_SESSION, hapus cookie session, session_destroy()
```

## Fitur Keamanan

- **Password di-hash** dengan `password_hash(PASSWORD_DEFAULT)` dan diperiksa dengan `password_verify()`; password asli tidak pernah disimpan, dan hash tidak dimasukkan ke session.
- **Session aman:** `session_start()` paling awal di `index.php`, cookie `httponly` dan `SameSite=Lax`, `session_regenerate_id(true)` setelah login.
- **Pesan login umum** agar tidak membocorkan apakah suatu email terdaftar.
- **Pemeriksaan akses di server** pada router (`$protectedRoutes`, `$roleRoutes`); menyembunyikan menu di sidebar hanya untuk tampilan.
- **Role tidak bisa dipilih saat registrasi** (selalu `user`).
- **Validasi registrasi:** nama dan email valid, password 8–72 karakter, konfirmasi cocok, email unik (juga ditangani saat terjadi exception duplikat).
- **Token CSRF** pada form login, registrasi, logout, tambah/ubah, dan hapus; hapus hanya lewat POST.
- **Prepared statement** pada semua query berisi input, whitelist skema tabel/kolom, whitelist routing, dan escaping output dengan `Helper::e()`.
- Detail error hanya masuk `error_log`; pengguna hanya melihat pesan umum.
- **Keamanan API:** endpoint tulis wajib login (`401` berupa JSON, bukan redirect HTML), token CSRF lewat header `X-CSRF-Token` (`403` bila salah), validasi tipe dan panjang input di server, prepared statement, status HTTP yang tepat, `Content-Type: application/json; charset=utf-8`, dan data ditampilkan di frontend dengan `textContent`.

## Akun Uji

Password **tidak dicantumkan** di repository. Buat akun lewat `/auth/register`, lalu atur role di phpMyAdmin.

| Peran | Email (contoh) | Cara membuat |
|---|---|---|
| Pengguna biasa | `user@example.com` | Registrasi publik (role otomatis `user`) |
| Admin | `admin@example.com` | Registrasi, lalu `UPDATE users SET role = 'admin' WHERE email = 'admin@example.com';` |

## Skenario Pengujian

### Praktikum 11 — Autentikasi

| No | Skenario | Hasil yang diharapkan | Bukti (nomor screenshot) |
|---|---|---|---|
| 1 | Akses `/auth/register` | Form registrasi tampil | 02 |
| 2 | Registrasi dengan data kosong / email tidak valid | Validasi server menolak data | 03 |
| 3 | Password kurang dari 8 karakter | Registrasi ditolak | 04 |
| 4 | Email sudah digunakan | Pesan "Email sudah terdaftar." | 06 |
| 5 | Registrasi valid | Data tersimpan; kolom `password_hash` berisi hash | 05, 07 |
| 6 | Login dengan password salah | Ditolak dengan pesan umum | 09 |
| 7 | Login benar | Session dibuat, dashboard terbuka | 10 |
| 8 | Akses halaman terlindungi tanpa login | Dialihkan ke halaman login | 13, 15, 16 |
| 9 | Refresh dashboard | Status login tetap aktif | — |
| 10 | Logout lalu akses dashboard | Session berakhir, dialihkan ke login | 12, 13 |
| 11 | Akses route tidak terdaftar | Halaman 404 (status HTTP 404) | 22b, 22c, 22d |
| 12 | Role `user` membuka `/admin/kelola` | Ditolak dengan 403 | 20, 21 |

Pengujian status HTTP lewat terminal:

```
curl.exe -i http://localhost/lab10_php_oop/admin/rahasia
curl.exe -i http://localhost/lab10_php_oop/dashboard/index
```

Perintah pertama menghasilkan `404 Not Found`; perintah kedua `302 Found` dengan header `Location` ke `/auth/login`.

### Praktikum 12 — REST API dan Fetch

| No | Skenario | Hasil yang diharapkan | Bukti (nomor screenshot) |
|---|---|---|---|
| 1 | `GET` endpoint artikel | Status 200 dan JSON daftar artikel | 02, 04, 05, 06 |
| 2 | `GET` saat tabel kosong | `data` berupa array kosong; halaman menampilkan "Belum ada artikel." | 20, 21 |
| 3 | `POST` tanpa judul/isi | Status 400 dan pesan validasi | 10, 12 |
| 4 | `POST` tanpa login | Status 401 dan JSON, bukan redirect HTML | 09, 18 |
| 5 | `POST` valid setelah login | Status 201 dan artikel muncul di daftar | 11, 13, 14, 15 |
| 6 | Method tidak didukung | Status 405 | 03 |
| 7 | Database tidak tersedia | Status 500 dengan pesan umum | 07, 08 |
| 8 | Fetch gagal jaringan | Pesan error tampil di halaman | 19 |

## Hasil Pengujian (Screenshot)

### Praktikum 12 — REST API dan Fetch

Screenshot disimpan di `screenshots/praktikum12/`.

| Bukti | Screenshot |
|---|---|
| Tabel `artikel` di phpMyAdmin | ![](screenshots/praktikum12/01-tabel-artikel.png) |
| `GET /api/artikel.php` menghasilkan JSON | ![](screenshots/praktikum12/02-api-get-json.png) |
| Method tidak didukung ditolak (405) | ![](screenshots/praktikum12/03-api-put-405.png) |
| Halaman demo memuat daftar artikel dari API | ![](screenshots/praktikum12/04-demo-daftar-artikel.png) |
| DevTools Network: request GET (URL, method, status 200, Content-Type JSON) | ![](screenshots/praktikum12/05-network-get-headers.png) |
| DevTools Network: response JSON GET | ![](screenshots/praktikum12/06-network-get-response.png) |
| Halaman menampilkan pesan error saat server gagal (500) | ![](screenshots/praktikum12/07-demo-error.png) |
| Endpoint membalas 500 dengan pesan umum saat database mati | ![](screenshots/praktikum12/08-api-500-db-mati.png) |
| Kirim artikel tanpa login: pesan "Silakan login terlebih dahulu" | ![](screenshots/praktikum12/09-post-tanpa-login.png) |
| Kirim artikel kosong: pesan validasi | ![](screenshots/praktikum12/10-post-validasi.png) |
| Kirim artikel valid: "Artikel berhasil ditambahkan" | ![](screenshots/praktikum12/11-post-berhasil.png) |
| Network: POST dengan status 400 Bad Request | ![](screenshots/praktikum12/12-network-post-400.png) |
| Network: POST dengan status 201 Created (headers) | ![](screenshots/praktikum12/13-network-post-201-headers.png) |
| Network: request payload JSON | ![](screenshots/praktikum12/14-network-post-201-payload.png) |
| Network: response JSON POST | ![](screenshots/praktikum12/15-network-post-201-response.png) |
| `curl` POST tanpa login: 401 dalam bentuk JSON | ![](screenshots/praktikum12/18-post-401-curl.png) |
| Fetch gagal jaringan: "Failed to fetch" | ![](screenshots/praktikum12/19-fetch-gagal-jaringan.png) |
| `GET` saat tabel kosong: `data` berupa array kosong | ![](screenshots/praktikum12/20-get-kosong-json.png) |
| Halaman demo saat tabel kosong: "Belum ada artikel." | ![](screenshots/praktikum12/21-demo-kosong.png) |

### Praktikum 11 — Autentikasi

Screenshot disimpan di `screenshots/praktikum11/` (nama file sesuai tabel).

| Bagian | Bukti | Screenshot |
|---|---|---|
| Tabel `users` | Struktur tabel dengan `password_hash` dan `role` | ![](screenshots/praktikum11/01-users-struktur.png) |
| Registrasi | Form registrasi | ![](screenshots/praktikum11/02-register-form.png) |
| Registrasi | Email tidak valid ditolak server | ![](screenshots/praktikum11/03-register-email-invalid.png) |
| Registrasi | Password kurang dari 8 karakter ditolak (validasi browser `minlength`) | ![](screenshots/praktikum11/04-register-password-pendek.png) |
| Registrasi | Registrasi berhasil | ![](screenshots/praktikum11/05-register-berhasil.png) |
| Registrasi | Email sudah terdaftar | ![](screenshots/praktikum11/06-register-email-ganda.png) |
| Registrasi | Password tersimpan sebagai hash di database | ![](screenshots/praktikum11/07-hash-password.png) |
| Login | Form login | ![](screenshots/praktikum11/08-login-form.png) |
| Login | Login gagal (pesan umum) | ![](screenshots/praktikum11/09-login-gagal.png) |
| Dashboard | Login berhasil: dashboard menampilkan nama, email, dan role | ![](screenshots/praktikum11/10-login-dashboard.png) |
| Sidebar | Sidebar setelah login (menu bertambah, ada tombol Logout) | ![](screenshots/praktikum11/11-sidebar-login.png) |
| Logout | Logout berhasil, kembali ke halaman login | ![](screenshots/praktikum11/12-logout-berhasil.png) |
| Logout | Dashboard setelah logout dialihkan ke login | ![](screenshots/praktikum11/13-dashboard-setelah-logout.png) |
| Akses tamu | Data Barang untuk tamu (tanpa tombol tambah/ubah/hapus) | ![](screenshots/praktikum11/14-barang-tamu.png) |
| Proteksi | `/barang/tambah` tanpa login dialihkan ke login | ![](screenshots/praktikum11/15-barang-tambah-tanpa-login.png) |
| Proteksi | `/barang/hapus` tanpa login: `curl` menghasilkan 302 ke `/auth/login` | ![](screenshots/praktikum11/16-barang-hapus-tanpa-login.png) |
| Akses login | Data Barang setelah login (tombol Tambah, Ubah, Hapus muncul) | ![](screenshots/praktikum11/17-barang-login.png) |
| Akses login | Tambah barang setelah login berhasil | ![](screenshots/praktikum11/18-barang-tambah-login.png) |
| Dashboard | Dashboard dengan sidebar lengkap (role `user`) | ![](screenshots/praktikum11/19-profil.png) |
| Role | Role `user` membuka `/admin/kelola`: ditolak (403) | ![](screenshots/praktikum11/20-role-user-ditolak.png) |
| Role | Tabel `users` berisi akun `user` dan akun `admin` | ![](screenshots/praktikum11/21-role-admin-db.png) |
| Struktur | Struktur direktori project | ![](screenshots/praktikum11/22a-struktur-direktori.png) |
| 404 | Route tidak terdaftar | ![](screenshots/praktikum11/22b-404-route-tak-terdaftar.png) |
| 404 | Status HTTP 404 lewat `curl` | ![](screenshots/praktikum11/22c-404-status-curl.png) |
| 404 | URL dengan segmen berlebih (`/barang/index/x`) | ![](screenshots/praktikum11/22d-404-segmen-berlebih.png) |

### Praktikum 10 — OOP dan Framework Modular

<details>
<summary>Class, Form, dan Database</summary>

| Uji | Screenshot |
|---|---|
| Class `Mobil` | ![](screenshots/01-class-mobil.png) |
| Class `Mahasiswa` | ![](screenshots/02-class-mahasiswa.png) |
| Form tampil | ![](screenshots/03-form-tampil.png) |
| Form terisi | ![](screenshots/04-form-terisi.png) |
| Hasil penerimaan POST | ![](screenshots/05-form-hasil.png) |
| Struktur tabel `users` (P10) | ![](screenshots/06-db-latihan-oop.png) |
| Koneksi berhasil | ![](screenshots/07-database-koneksi.png) |
| Koneksi gagal | ![](screenshots/08-database-koneksi-gagal.png) |
| Insert user | ![](screenshots/09-database-tambah.png) |
| Insert dengan tanda kutip | ![](screenshots/10-database-kutip.png) |
| Insert email duplikat | ![](screenshots/11-database-gagal.png) |
| Hapus user | ![](screenshots/12-database-hapus.png) |
| Integrasi form: tampil | ![](screenshots/13-form-database-tampil.png) |
| Integrasi form: validasi | ![](screenshots/14-form-database-validasi.png) |
| Integrasi form: simpan | ![](screenshots/15-form-database-simpan.png) |
| Integrasi form: duplikat | ![](screenshots/16-form-database-duplikat.png) |

</details>

<details>
<summary>Routing dan CRUD Data Barang</summary>

| Uji | Screenshot |
|---|---|
| `/artikel/index` | ![](screenshots/17-routing-artikel-index.png) |
| `/artikel/tambah` | ![](screenshots/18-routing-artikel-tambah.png) |
| `/artikel/ubah` | ![](screenshots/19-routing-artikel-ubah.png) |
| 404 route tidak terdaftar | ![](screenshots/20-routing-404.png) |
| `.htaccess` dan status 404 | ![](screenshots/21-routing-404-status.png) |
| Tabel `data_barang` | ![](screenshots/22-crud-db-barang.png) |
| Daftar barang | ![](screenshots/23-crud-daftar.png) |
| Form tambah | ![](screenshots/24-crud-tambah-form.png) |
| Validasi tambah | ![](screenshots/25-crud-tambah-validasi.png) |
| Tambah terisi | ![](screenshots/26-crud-tambah-isi.png) |
| Hasil tambah | ![](screenshots/27-crud-tambah-hasil.png) |
| Form ubah | ![](screenshots/28-crud-ubah-form.png) |
| Mengubah stok | ![](screenshots/29-crud-ubah-hasil.png) |
| Setelah hapus | ![](screenshots/30-crud-hapus-hasil.png) |
| Hapus via GET ditolak (405) | ![](screenshots/31-crud-hapus-get-ditolak.png) |
| Hapus tanpa CSRF ditolak (403) | ![](screenshots/32-crud-hapus-csrf-ditolak.png) |

</details>

## Pemecahan Masalah

| Gejala | Kemungkinan penyebab | Pemeriksaan / perbaikan |
|---|---|---|
| `Headers already sent` | `session_start()`/`header()` dipanggil setelah output | `session_start()` harus paling awal di `index.php`; periksa spasi/BOM; project memakai `ob_start()` |
| Session tidak bertahan | Session tidak dimulai pada request | Semua request harus lewat `index.php` |
| `Class Auth not found` | File belum dimuat / path salah | Periksa `require_once` di `index.php` |
| Login selalu gagal | Kolom/hash tidak sesuai | Pastikan `password_hash` berisi hasil `password_hash()` |
| `Email sudah terdaftar` | Email sudah ada (indeks UNIQUE) | Gunakan email lain atau cek tabel `users` |
| Dashboard tetap terbuka setelah logout | Route tidak dilindungi / session belum dihapus | Periksa `$protectedRoutes` dan `logout.php` |
| 403 untuk semua akun | Role di database tidak sesuai | Periksa kolom `role` di tabel `users` |
| Endpoint API menampilkan HTML / redirect, bukan JSON | Endpoint memuat template atau memakai `Auth::requireLogin()` | `api/artikel.php` harus berdiri sendiri dan memeriksa `$_SESSION['user']` langsung (balas 401 JSON) |
| `Gagal memuat data: Failed to fetch` | Apache/MySQL mati atau URL API salah | Jalankan layanan, periksa `data-api` pada halaman demo dan tab Network |
| POST selalu 403 | Header `X-CSRF-Token` tidak terkirim / token kedaluwarsa | Muat ulang halaman demo agar token baru tertanam di `data-csrf`; pastikan sudah login |
| `Table 'artikel' doesn't exist` (500) | Tabel belum dibuat | Jalankan `database/praktikum12_artikel.sql` |
| 404 pada route auth | Route belum terdaftar / rewrite salah | Periksa whitelist, `RewriteBase`, `mod_rewrite`, `PATH_INFO` |
| Semua route selain `/` 404 bawaan Apache | `mod_rewrite` / `AllowOverride` belum aktif | Aktifkan di konfigurasi Apache |
