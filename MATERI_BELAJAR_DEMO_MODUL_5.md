# 📘 Materi Belajar & Bedah Sistem: Demo Modul 5 FlipPlay API

Dokumen ini disusun khusus sebagai **panduan belajar sebelum demo** bersama asisten laboratorium. Isinya merangkum seluruh **alur sistem dari awal sampai akhir**, **penjelasan setiap tahap & file yang Anda kerjakan**, serta **simulasi tanya-jawab lisan** (bobot **Pemahaman = 30%** dari total nilai!).

---

## 🧠 1. Gambaran Besar Sistem (Pahami dalam 1 Menit)

Di **Modul 4**, API FlipPlay baru sebatas CRUD `Media` dan relasi koleksi `users <-> media` yang semuanya masih terbuka untuk siapa saja.

Di **Modul 5**, kita menaikkan level API FlipPlay menjadi sistem yang **aman dan siap produksi** dengan 4 pilar utama:
1. **Autentikasi JWT** — Memastikan *"siapa pengguna yang mengirim request ini?"* melalui token bertanda tangan digital (`register`, `login`, `me`, `logout`).
2. **Middleware & Proteksi Route** — Memisahkan endpoint **Public** (boleh diakses tanpa login) dan **Protected** (wajib membawa Bearer Token valid melalui `auth:api`).
3. **Otorisasi RBAC (`user` vs `creator`)** — Memastikan *"apa yang boleh dilakukan pengguna ini?"* menggunakan middleware kustom `CheckRole` (`role:creator`).
4. **Creator Studio + File Upload** — Area pengelolaan konten (`/api/creator/media`) yang hanya boleh diakses oleh role `creator`, lengkap dengan unggah & ganti gambar `thumbnail` ke `public` storage yang bisa dibuka via URL browser.

---

## 🔄 2. Alur Perjalanan Request dari Awal sampai Akhir

Bayangkan setiap request dari Postman melewati beberapa **gerbang pemeriksaan** secara berurutan sebelum menyentuh database:

```mermaid
flowchart TD
    A["1. Client (Postman)<br/>Mengirim HTTP Request + Header Authorization: Bearer &lt;token&gt;"] --> B{"2. routes/api.php<br/>Cek Jenis Route"}

    B -->|"Public Route<br/>(register, login, GET /media)"| F["Controller langsung dijalankan"]

    B -->|"Protected Route<br/>(me, logout, collection, creator)"| C["3. Middleware 1: auth:api<br/>Cek Signature, Expired, & Blacklist (tabel cache)"]
    C -->|"Tidak ada token / Salah / Expired / Sudah Logout"| C_ERR["STOP! 401 Unauthorized (JSON)<br/>(Dijamin JSON oleh bootstrap/app.php)"]
    C -->|"Token Valid (User dikenali)"| D{"Apakah masuk grup<br/>Creator Studio?"}

    D -->|"Bukan (me, logout, collection)"| F
    D -->|"Ya (/api/creator/media/*)"| E["4. Middleware 2: role:creator<br/>(app/Http/Middleware/CheckRole.php)<br/>Cek kolom role user di DB"]
    E -->|"role != creator (misal: user)"| E_ERR["STOP! 403 Forbidden (JSON)"]
    E -->|"role == creator"| F

    F --> G["5. Form Request Validation<br/>(Register/Login/StoreMedia/UpdateMediaRequest)<br/>Cek aturan input & file gambar"]
    G -->|"Validasi Gagal"| G_ERR["STOP! 422 Unprocessable Content (JSON)"]
    G -->|"Validasi Lolos"| H["6. Controller Logic<br/>• Simpan/Baca MySQL lewat Model (Eloquent)<br/>• Simpan/Hapus file gambar di disk 'public'"]
    H --> I["7. API Resource<br/>(UserResource / MediaResource)<br/>Format JSON rapi + generate thumbnail_url"]
    I --> J["8. Response JSON ke Client<br/>(200 OK / 201 Created / 404 Not Found)"]
```

### Alur Siklus Hidup Token JWT (Sequence Diagram)

```mermaid
sequenceDiagram
    participant C as Client (Postman)
    participant API as Laravel API (auth:api)
    participant DB as MySQL (users & cache)

    C->>API: 1. POST /api/auth/login (email & password)
    API->>DB: Cek email & verifikasi hash password
    DB-->>API: Valid (User ID + role)
    API-->>C: 200 OK + JWT Token (Header.Payload.Signature)

    C->>API: 2. GET /api/creator/media (Header: Bearer <token>)
    API->>API: Cek signature & exp + cek tabel cache (blacklist)
    API->>API: Cek role via CheckRole (harus 'creator')
    API-->>C: 200 OK (jika creator) / 403 Forbidden (jika user)

    C->>API: 3. POST /api/auth/logout (Header: Bearer <token>)
    API->>DB: Simpan ID token (jti) ke tabel `cache` (Blacklist)
    API-->>C: 200 OK ("Successfully logged out")

    C->>API: 4. GET /api/auth/me (Pakai token lama yang sama)
    API->>DB: Cek blacklist -> Token ditemukan di tabel `cache`!
    API-->>C: 401 Unauthorized ("Unauthenticated.")
```

---

## 🗺️ 3. Peta File Proyek (Cheat Sheet Saat Asisten Bilang: *"Tunjukkan Kodenya!"*)

Hafalkan tabel ini agar kalau asisten minta melihat bagian tertentu di VS Code, Anda langsung tahu file mana yang dibuka:

| Jika Asisten Menanyakan / Minta Lihat... | Buka File Ini | Inti yang Dijelaskan |
| :--- | :--- | :--- |
| Konfigurasi secret key JWT & URL publik | `.env` | `JWT_SECRET=...`, `APP_URL=http://127.0.0.1:8000`, `CACHE_STORE=database` |
| Konfigurasi masa berlaku/algoritma JWT | `config/jwt.php` | Hasil publish dari `php-open-source-saver/jwt-auth` |
| Konfigurasi guard API pakai JWT | `config/auth.php` | Guard `'api'` pakai `'driver' => 'jwt'` dan `'provider' => 'users'` |
| Model User & proteksi `$fillable` | `app/Models/User.php` | `implements JWTSubject`, `getJWTIdentifier()`, `getJWTCustomClaims()`, **`role` tidak di `$fillable`**, cast `'password' => 'hashed'` |
| Penambahan kolom `role` & `thumbnail_path` | `database/migrations/2026_12_05_*` | Migration `add_role_to_users_table` (default `'user'`) & `add_thumbnail_to_media_table` (nullable) |
| Cara pembuatan akun `creator` | `database/seeders/CreatorSeeder.php` & `DatabaseSeeder.php` | Akun creator dibuat lewat seeder, `$creator->role = 'creator'` di-assign langsung |
| Command reset cepat database & storage | `routes/console.php` | Custom command `php artisan demo:reset` (hapus folder thumbnails + `migrate:fresh --seed`) |
| Validasi register & login | `app/Http/Requests/RegisterRequest.php` & `LoginRequest.php` | Aturan validasi otomatis mengembalikan `422` jika gagal |
| Logika Register, Login, Me, Logout | `app/Http/Controllers/Api/AuthController.php` | `User::create`, `$user->refresh()`, `auth('api')->attempt()`, `auth('api')->user()`, `auth('api')->logout()` |
| Middleware pengecekan role (RBAC) | `app/Http/Middleware/CheckRole.php` | Cek `in_array($user->role, $roles, true)`, jika tidak cocok return `403 Forbidden` |
| Pendaftaran alias `role` & error selalu JSON | `bootstrap/app.php` | `$middleware->alias(['role' => CheckRole::class])` & `shouldRenderJsonWhen` |
| Pembagian Public, Protected, & Creator Studio | `routes/api.php` | `only(['index','show'])` untuk public, `auth:api` untuk protected, `auth:api` + `role:creator` + `prefix('creator')` untuk Creator Studio |
| Validasi file upload gambar | `app/Http/Requests/StoreMediaRequest.php` & `UpdateMediaRequest.php` | `'thumbnail' => 'nullable\|image\|mimes:jpg,jpeg,png,webp\|max:2048'` |
| Proses simpan, ganti, & hapus file gambar | `app/Http/Controllers/Api/MediaController.php` | `store('thumbnails', 'public')` & `Storage::disk('public')->delete(...)` |
| Format response URL publik gambar | `app/Http/Resources/MediaResource.php` | `'thumbnail_url' => $this->thumbnail_path ? asset('storage/' . $this->thumbnail_path) : null` |

---

## 📚 4. Penjelasan Tahap demi Tahap dari Awal Sampai Akhir

### TAHAP 1: Instalasi & Konfigurasi JWT
**Apa yang dilakukan:**
1. Mengaktifkan ekstensi PHP `sodium` (`extension=sodium`) di `php.ini` Laragon karena library kriptografi `lcobucci/jwt` (dependensi `jwt-auth`) membutuhkannya.
2. Menginstall package `php-open-source-saver/jwt-auth` via Composer.
3. Mem-publish `config/jwt.php` dan menjalankan `php artisan jwt:secret` untuk membuat `JWT_SECRET` di `.env`.
4. Mengubah `APP_URL=http://127.0.0.1:8000` di `.env`.
5. Menambahkan guard `'api'` dengan driver `'jwt'` di `config/auth.php`.
6. Mengimplementasikan `JWTSubject` pada `app/Models/User.php`.

**Penjelasan untuk dipahami:**
* **Kenapa perlu guard `api`?** Secara default, Laravel hanya punya guard `web` yang memakai driver `session` (cookie). REST API bersifat *stateless* (client seperti Postman/mobile tidak pakai cookie session), jadi kita buat guard `api` dengan driver `jwt` agar Laravel membaca token dari header `Authorization: Bearer <token>`.
* **Apa fungsi `JWT_SECRET`?** Kunci rahasia milik server untuk membuat dan memverifikasi **Signature** token. Jika ada orang yang mengedit isi payload token (misal mengubah `role` dari `user` ke `creator` di `jwt.io`), signature-nya tidak akan cocok lagi dengan `JWT_SECRET` dan server langsung menolak dengan `401 Unauthorized`.
* **Apa fungsi 2 method di `User.php`?**
  * `getJWTIdentifier()` → Mengembalikan primary key (`id` user) yang ditaruh di klaim `sub` (*subject*) pada payload JWT agar server tahu token ini milik user ID berapa.
  * `getJWTCustomClaims()` → Menambahkan informasi ekstra di payload JWT (di proyek ini kita sertakan `'role' => $this->role`).

---

### TAHAP 2: Migration Database & Seeder Re-usable
**Apa yang dilakukan:**
1. Membuat migration `add_role_to_users_table` yang menambah kolom `role` bertipe `string` dengan `default('user')`.
2. Membuat migration `add_thumbnail_to_media_table` yang menambah kolom `thumbnail_path` bertipe `string` dan `nullable()`.
3. Membuat `CreatorSeeder` untuk membuat akun `creator@flipplay.com` dengan role `'creator'`.
4. Memperbarui `DatabaseSeeder` untuk membuat 2 akun `user` (`Naufal` ID 1, `OtakuUser` ID 2), memanggil `CreatorSeeder` (`Creator FlipPlay` ID 3), membuat 4 data `Media` awal (ID 1–4), dan memasang koleksi awal user 1.
5. Menambahkan command `php artisan demo:reset` di `routes/console.php`.

**Penjelasan untuk dipahami:**
* **Kenapa `role` TIDAK dimasukkan ke `$fillable` di `User.php`?**
  Ini untuk mencegah serangan **Mass Assignment / Privilege Escalation**. Kalau `role` ada di `$fillable` dan kita pakai `User::create($request->all())`, hacker bisa daftar lewat `/api/auth/register` sambil mengirim `"role": "creator"` dan langsung dapat akses Creator Studio!
  Karena tidak ada di `$fillable`, maka saat register kolom `role` selalu otomatis diisi nilai default MySQL yaitu `'user'`.
* **Lalu bagaimana `CreatorSeeder` bisa mengisi kolom `role` jika tidak ada di `$fillable`?**
  Di `CreatorSeeder.php`, kita tidak pakai `User::create(['role' => 'creator'])`, melainkan **mengisi properti secara eksplisit satu per satu**:
  ```php
  $creator = User::firstOrNew(['email' => 'creator@flipplay.com']);
  $creator->name = 'Creator FlipPlay';
  $creator->password = 'password123';
  $creator->role = 'creator'; // Assignment langsung diperbolehkan oleh Eloquent!
  $creator->save();
  ```
  Pemakaian `firstOrNew` juga membuat `CreatorSeeder` bersifat **idempotent** (aman dijalankan berulang-ulang tanpa error duplicate email).
* **Kenapa password tidak perlu `Hash::make()`?**
  Karena di `app/Models/User.php`, method `casts()` sudah memiliki `'password' => 'hashed'`. Laravel otomatis mengenkripsi (bcrypt) setiap string password sebelum disimpan ke database.
* **Apa yang dilakukan `php artisan demo:reset`?**
  1. Menghapus folder gambar latihan di `storage/app/public/thumbnails`.
  2. Menjalankan `php artisan migrate:fresh --seed` yang menghapus semua tabel (termasuk mereset `AUTO_INCREMENT` kembali ke `1` dan membersihkan tabel `cache` JWT blacklist), lalu membuat ulang tabel dan menjalankan `DatabaseSeeder` + `CreatorSeeder`.

---

### TAHAP 3: Endpoint Autentikasi JWT (`AuthController`)
**Apa yang dilakukan:**
Membuat `RegisterRequest`, `LoginRequest`, memperbarui `UserResource` (menampilkan `role`), dan membuat `app/Http/Controllers/Api/AuthController.php` dengan 4 method:

1. **`register(RegisterRequest $request)` — `POST /api/auth/register` (Public)**
   * Input divalidasi dulu oleh `RegisterRequest` (nama wajib, email unik & format valid, password minimal 6 karakter). Jika gagal → otomatis `422`.
   * Menyimpan user baru dengan `User::create(...)` (hanya mengambil `name`, `email`, `password` — mengabaikan `role` jika ada yang mencoba menyuntikkan).
   * Memanggil `$user->refresh()` agar nilai default kolom `role` (`'user'`) yang diisi oleh MySQL ikut terbaca ke dalam objek `$user` sebelum dikirim di response `201 Created`.
2. **`login(LoginRequest $request)` — `POST /api/auth/login` (Public)**
   * Mengambil `$credentials = $request->only('email', 'password')`.
   * Memanggil `$token = auth('api')->attempt($credentials)`: Laravel mencari user berdasarkan email dan mencocokkan hash password.
   * Jika gagal (`!$token`) → return `401 Unauthorized` (`Invalid email or password`).
   * Jika cocok → return `200 OK` beserta data `user`, `token` JWT, dan `token_type: "bearer"`.
3. **`me()` — `GET /api/auth/me` (Protected: `auth:api`)**
   * Karena sudah lolos middleware `auth:api`, kita cukup memanggil `auth('api')->user()` untuk mengambil profil user yang sedang login, lalu mengembalikannya via `UserResource` (`200 OK`).
4. **`logout()` — `POST /api/auth/logout` (Protected: `auth:api`)**
   * Memanggil `auth('api')->logout()`. Library `jwt-auth` akan mencatat identitas unik token (`jti`) ke Laravel Cache (`CACHE_STORE=database` → tabel `cache`) sebagai **blacklist**.
   * Jika client mencoba memakai token itu lagi untuk request berikutnya, middleware `auth:api` akan melihat token ada di blacklist dan langsung menolaknya dengan `401 Unauthorized`.

---

### TAHAP 4: Middleware, Proteksi Route, & RBAC
**Apa yang dilakukan:**
1. Membuat middleware `app/Http/Middleware/CheckRole.php`.
2. Mendaftarkan alias `'role'` dan `shouldRenderJsonWhen` di `bootstrap/app.php`.
3. Mengelompokkan route di `routes/api.php` menjadi 3 zona akses.

**Penjelasan untuk dipahami:**
* **Cara kerja `CheckRole.php`:**
  ```php
  public function handle(Request $request, Closure $next, string ...$roles): Response
  {
      $user = auth('api')->user();

      if (!$user || !in_array($user->role, $roles, true)) {
          return response()->json([
              'success' => false,
              'message' => 'Forbidden. Anda tidak memiliki hak akses untuk endpoint ini.',
          ], 403);
      }

      return $next($request);
  }
  ```
  * Parameter variadic `string ...$roles` membuat middleware fleksibel: `role:creator` berarti hanya `creator`, sedangkan `role:creator,admin` berarti boleh salah satu dari keduanya.
  * `in_array($user->role, $roles, true)` mengecek secara ketat (*strict comparison*) apakah role user termasuk yang diizinkan. Jika tidak, request dihentikan langsung di middleware dan mengembalikan **`403 Forbidden`**. Jika cocok, `$next($request)` meneruskan request ke Controller.
* **Kenapa perlu `shouldRenderJsonWhen` di `bootstrap/app.php`?**
  Secara default, ketika middleware `auth` menolak request tanpa header `Accept: application/json`, Laravel mencoba me-redirect browser ke halaman HTML `/login` (yang tidak ada di REST API sehingga menimbulkan error `Route [login] not defined`). Dengan `shouldRenderJsonWhen`, semua request ke `api/*` dijamin selalu membalas error (`401`, `404`, `422`) dalam format **JSON**.
* **Struktur 3 Zona di `routes/api.php`:**
  1. **Public:** `POST /api/auth/register`, `POST /api/auth/login`, serta `GET /api/media` dan `GET /api/media/{medium}` (`only(['index', 'show'])`) — katalog tetap bisa dilihat pengunjung umum tanpa login.
  2. **Protected (`auth:api`):** `GET /api/auth/me`, `POST /api/auth/logout`, dan koleksi pribadi `/api/users/{user}/collection` — boleh diakses semua user yang sudah login (`user` maupun `creator`), tapi ditolak `401` jika tanpa token.
  3. **Creator Studio (`auth:api` ➔ `role:creator`, prefix `creator`):** `Route::apiResource('media', MediaController::class)->names('creator.media')` — menghasilkan CRUD lengkap (`/api/creator/media`: `GET`, `POST`, `GET/{id}`, `PUT/PATCH/{id}`, `DELETE/{id}`).
     * **Kenapa urutan middleware WAJIB `auth:api` dulu baru `role:creator`?** Karena middleware dieksekusi berurutan. `auth:api` harus memverifikasi token dan mengisi `auth('api')->user()` terlebih dahulu. Jika `role:creator` dipasang duluan, `auth('api')->user()` masih bernilai `null`!
     * **Kenapa pakai `->names('creator.media')`?** Karena `MediaController` sudah didaftarkan sebagai `apiResource('media', ...)` di public route (yang otomatis memberi nama `media.index` dan `media.show`). Tanpa `->names('creator.media')`, nama route akan bentrok!

---

### TAHAP 5: File Storage & File Upload Thumbnail
**Apa yang dilakukan:**
1. Menjalankan `php artisan storage:link`.
2. Menambahkan `'thumbnail_path'` ke `$fillable` di `app/Models/Media.php`.
3. Menambahkan aturan validasi `thumbnail` di `StoreMediaRequest` dan `UpdateMediaRequest`.
4. Mengelola upload, penggantian, dan penghapusan file di `MediaController`.
5. Menampilkan `thumbnail_path` dan `thumbnail_url` di `MediaResource`.

**Penjelasan untuk dipahami:**
* **Kenapa file tidak disimpan langsung ke database (BLOB)?**
  Menyimpan file binary langsung ke database membuat ukuran database membengkak dan query menjadi lambat. Praktik terbaiknya: **file fisiknya disimpan di filesystem (storage)**, sedangkan **database hanya menyimpan path teks-nya** (misal: `thumbnails/abc123.jpg`).
* **Perbedaan Disk `local` vs `public` di Laravel 11/12:**
  * Disk **`local`** (`storage/app/private`) = penyimpanan default Laravel, bersifat privat/internal, tidak bisa diakses dari URL browser.
  * Disk **`public`** (`storage/app/public`) = khusus untuk file yang memang ingin bisa dilihat publik lewat browser (seperti thumbnail konten). Harus disebut eksplisit: `->store('thumbnails', 'public')`.
* **Fungsi `php artisan storage:link`:**
  Web server hanya melayani file dari folder `public/`. Perintah ini membuat **symbolic link (shortcut)** dari `public/storage` menuju `storage/app/public`. File tidak dipindahkan; file tetap di `storage/app/public/thumbnails/namafile.jpg`, tetapi kini bisa dibuka di browser lewat `http://127.0.0.1:8000/storage/thumbnails/namafile.jpg`.
* **Aturan Validasi di `StoreMediaRequest` & `UpdateMediaRequest`:**
  `'thumbnail' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048'`
  * `nullable`: boleh tidak mengunggah gambar.
  * `image`: memastikan file benar-benar gambar.
  * `mimes:jpg,jpeg,png,webp`: memeriksa **isi/MIME type asli file** (bukan cuma nama ekstensinya) agar file berbahaya seperti `.php` yang di-rename jadi `.jpg` tetap ditolak.
  * `max:2048`: ukuran maksimal dalam Kilobyte (2048 KB = 2 MB).
* **Kenapa ada `unset($data['thumbnail'])` di `MediaController`?**
  Karena nama field input dari Postman adalah `thumbnail` (berisi objek file), sedangkan nama kolom di tabel `media` adalah `thumbnail_path` (berisi string lokasi file). Setelah file disimpan ke disk `public`, path hasil `->store(...)` kita masukkan ke `$data['thumbnail_path']`.
* **Pembersihan file lama (Best Practice!):**
  Saat `update()` mengganti gambar baru, atau saat `destroy()` menghapus konten, kita cek dulu `Storage::disk('public')->exists($media->thumbnail_path)` lalu hapus dengan `Storage::disk('public')->delete(...)` supaya tidak ada file yatim (*orphan files*) yang menumpuk di server.
* **Kenapa di Postman update gambar pakai `POST` + `_method=PATCH`?**
  Ini keterbatasan bawaan PHP: PHP hanya mem-parsing body `multipart/form-data` (yang membawa file) pada method `POST`, bukan `PUT`/`PATCH` murni. Laravel menyediakan fitur **Method Spoofing**: kita kirim lewat `POST` dengan field `_method = PATCH`, maka Laravel akan mengarahkannya ke route `PATCH /api/creator/media/{id}` sambil tetap bisa membaca file upload!

---

### TAHAP 6: Teori CORS & Integrasi Frontend (Materi Bab 5 Modul)
Walaupun demo fokus di Postman, teori ini sering keluar di sesi tanya-jawab pemahaman:
* **Apa itu Origin?** Gabungan 3 komponen: **scheme** (`http`) + **host** (`localhost`) + **port** (`8000`). Jika salah satu berbeda (misal React di `http://localhost:5173` memanggil Laravel di `http://localhost:8000`), maka disebut **Cross-Origin**.
* **Apa itu CORS (Cross-Origin Resource Sharing)?** Mekanisme keamanan **pada browser** (Postman tidak terkena CORS) yang mengecek apakah server backend mengizinkan origin frontend tertentu mengakses API-nya (`allowed_origins`, `allowed_methods`, `allowed_headers`).
* **Kenapa `supports_credentials` cukup `false` pada JWT?** Karena `supports_credentials = true` hanya diperlukan jika browser mengirim kredensial otomatis seperti cookie pada autentikasi session. Pada JWT, token dikirim secara eksplisit oleh kode JavaScript frontend lewat header `Authorization: Bearer <token>`.
* **Perbedaan Blade vs React/Vue:**
  * **Blade** berjalan di server Laravel (*Server-Side Rendering*), satu origin (tidak butuh CORS), mengambil data lewat `routes/web.php` dan mengembalikan **HTML**.
  * **React/Vue** berjalan di browser (*Client-Side Rendering*), berbeda origin (butuh CORS), mengambil data lewat `fetch()` / `Axios` ke `routes/api.php` dan menerima **JSON**.

---

## 🎤 5. Simulasi Tanya-Jawab Asisten Lab (20 Pertanyaan Populer + Jawaban Siap Pakai)

### Bagian A: Autentikasi & JWT
1. **Apa bedanya Autentikasi dan Otorisasi?**
   > **Jawaban:** Autentikasi itu memverifikasi *"siapa pengguna ini"* (lewat email & password saat login, lalu verifikasi token JWT oleh middleware `auth:api`). Sedangkan otorisasi itu menentukan *"apa saja yang boleh dilakukan pengguna tersebut"* (lewat pengecekan role `user` vs `creator` di middleware `CheckRole`).

2. **Apa bedanya Session-based Authentication dengan Token-based (JWT)?**
   > **Jawaban:** Session-based bersifat *stateful*—server menyimpan data sesi dan mengirim Session ID lewat cookie, cocok untuk web Blade. Token-based/JWT bersifat *stateless*—setelah login, server memberi token ke client, lalu client melampirkannya di header `Authorization: Bearer <token>` pada setiap request. Ini cocok untuk REST API karena bisa dipakai lintas platform (web, mobile, Postman).

3. **Sebutkan 3 bagian struktur JWT dan fungsinya!**
   > **Jawaban:** Dipisahkan titik (`Header.Payload.Signature`):
   > 1. **Header**: berisi tipe token (`JWT`) dan algoritma hashing (misal `HS256`).
   > 2. **Payload**: berisi klaim/informasi token seperti `sub` (ID user), `role`, `iat` (waktu dibuat), dan `exp` (waktu kedaluwarsa).
   > 3. **Signature**: tanda tangan digital yang dibuat memakai `JWT_SECRET` di server untuk memastikan isi Header dan Payload tidak diubah-ubah pihak luar.

4. **Bagaimana cara kerja `auth:api` memvalidasi sebuah token JWT yang masuk?**
   > **Jawaban:** Ada 3 pemeriksaan: (1) apakah **signature-nya valid** (tidak dimodifikasi), (2) apakah token **belum kedaluwarsa (`exp`)**, dan (3) apakah token **tidak ada di daftar blacklist** (belum di-logout). Jika salah satu gagal, langsung ditolak dengan **`401 Unauthorized`**.

5. **Katanya JWT itu stateless, kok token yang sudah di-logout bisa ditolak?**
   > **Jawaban:** Karena `php-open-source-saver/jwt-auth` punya mekanisme **Token Blacklist**. Saat `auth('api')->logout()` dipanggil, ID token (`jti`) disimpan ke Laravel Cache—di proyek saya pakai `CACHE_STORE=database` sehingga tersimpan di tabel `cache`. Saat token itu dipakai lagi, middleware `auth:api` mengecek ke blacklist dan langsung menolaknya dengan `401 Unauthorized`.

6. **Kenapa di `AuthController::register()` tidak pakai `Hash::make($request->password)`?**
   > **Jawaban:** Karena di `app/Models/User.php` method `casts()` sudah ada `'password' => 'hashed'`. Jadi Laravel otomatis melakukan hashing password sebelum menyimpannya ke database. Password asli tidak pernah tersimpan dalam bentuk plain text.

---

### Bagian B: Middleware, Proteksi Route & RBAC
7. **Apa perbedaan HTTP status `401 Unauthorized` dan `403 Forbidden`?**
   > **Jawaban:** **`401 Unauthorized`** berarti pengguna **belum terautentikasi** (tidak kirim token, token salah, expired, atau sudah di-logout) — ditolak oleh middleware `auth:api`. Sedangkan **`403 Forbidden`** berarti pengguna **sudah login dan tokennya valid**, tetapi **role-nya tidak punya izin** mengakses endpoint tersebut (misal role `user` mencoba akses `/api/creator/media`) — ditolak oleh middleware `role:creator`.

8. **[PERTANYAAN JEBAKAN] Bagaimana kalau ada user nakal yang daftar lewat `/api/auth/register` lalu mengirim `"role": "creator"` di body JSON?**
   > **Jawaban:** Tetap aman, role-nya akan tetap jadi **`user`**. Karena di proyek saya ada 3 lapisan pengaman: (1) kolom `role` sengaja **tidak dimasukkan ke `$fillable`** di `User.php`, (2) `AuthController::register()` hanya membaca `name`, `email`, dan `password`, dan (3) di database kolom `role` memiliki nilai default `'user'`. Akun `creator` hanya bisa dibuat lewat `CreatorSeeder`.

9. **[PERTANYAAN JEBAKAN] Apa yang terjadi kalau di `routes/api.php` saya balik urutan middleware-nya jadi `role:creator` dulu baru `auth:api`?**
   > **Jawaban:** Akan gagal / error, karena middleware dijalankan berurutan. `auth:api` harus jalan lebih dulu untuk memverifikasi token JWT dan mengenali siapa user yang login (`auth('api')->user()`). Kalau `role:creator` dijalankan duluan, `auth('api')->user()` masih bernilai `null`, sehingga pengecekan role selalu gagal.

10. **Kenapa endpoint `GET /api/media` ditaruh di Public, sedangkan `GET /api/creator/media` ditaruh di Creator Studio?**
    > **Jawaban:** Karena `GET /api/media` dan `GET /api/media/{id}` adalah katalog publik FlipPlay agar pengunjung umum bisa melihat daftar konten tanpa harus login. Sedangkan `/api/creator/media` adalah area **Creator Studio** yang seluruh operasi CRUD-nya (`GET`, `POST`, `PUT/PATCH`, `DELETE`) diproteksi ketat oleh `auth:api` dan `role:creator` sehingga role `user` pasti ditolak `403 Forbidden`.

11. **Kenapa perlu menambahkan `shouldRenderJsonWhen` di `bootstrap/app.php`?**
    > **Jawaban:** Agar setiap error pada endpoint `/api/*` (seperti `401` saat belum login atau `422` saat validasi gagal) selalu mengembalikan respons berbentuk **JSON**, bukan HTML redirect ke halaman login web yang memang tidak ada di REST API.

12. **Apa fungsi tanda `...$roles` pada method `handle()` di `CheckRole.php`?**
    > **Jawaban:** Itu *variadic parameter* di PHP agar satu middleware bisa menerima satu atau banyak role sekaligus. Contohnya `role:creator` hanya mengizinkan `creator`, tapi jika nanti ada `role:creator,admin` maka kedua role tersebut otomatis ditampung dalam array `$roles`.

---

### Bagian C: File Storage & File Upload
13. **Di mana file gambar disimpan, dan apa yang disimpan di tabel `media` di database?**
    > **Jawaban:** File gambar fisiknya disimpan di folder `storage/app/public/thumbnails/` (disk `public`), sedangkan di database MySQL kolom `thumbnail_path` hanya menyimpan **path lokasinya** (contoh: `thumbnails/namaacak.jpg`).

14. **Apa bedanya disk `local` dan disk `public` di Laravel 12?**
    > **Jawaban:** Disk `local` (default) menyimpan file di `storage/app/private` dan bersifat internal sehingga tidak bisa diakses melalui URL browser. Disk `public` menyimpan file di `storage/app/public` untuk file publik seperti thumbnail konten.

15. **[PERTANYAAN JEBAKAN] Apa yang terjadi jika lupa menjalankan `php artisan storage:link`?**
    > **Jawaban:** Proses upload tetap sukses menyimpan file ke `storage/app/public/thumbnails/`, tapi ketika `thumbnail_url` (`http://127.0.0.1:8000/storage/thumbnails/...`) dibuka di browser akan muncul error **404 Not Found**, karena belum ada symbolic link dari `public/storage` menuju `storage/app/public`.

16. **Kenapa file upload harus divalidasi dengan `image`, `mimes:jpg,jpeg,png,webp`, dan `max:2048`?**
    > **Jawaban:** Untuk keamanan dan performa. Tanpa pembatasan tipe MIME, orang bisa mengunggah file berbahaya seperti skrip `.php` ke folder publik yang bisa diakses URL. Pembatasan `max:2048` (2 MB) juga mencegah server kehabisan penyimpanan akibat upload file raksasa.

17. **[PERTANYAAN JEBAKAN] Kenapa di Postman saat mengupdate konten beserta ganti gambar memakai method `POST` + `_method=PATCH`, bukan langsung `PATCH`?**
    > **Jawaban:** Karena secara native PHP tidak mem-parsing request body `multipart/form-data` pada method `PUT` atau `PATCH`. Jadi kita memanfaatkan fitur **Method Spoofing** milik Laravel: kirim sebagai `POST` dengan field `_method=PATCH`, maka Laravel tetap mengarahkannya ke route `PATCH` sambil bisa membaca file `thumbnail` yang diunggah.

18. **Bagaimana cara kerja aplikasi Anda supaya file gambar lama tidak menumpuk saat thumbnail diganti atau konten dihapus?**
    > **Jawaban:** Di `MediaController::update()` dan `destroy()`, sebelum mengganti gambar atau menghapus data, saya mengecek dulu dengan `Storage::disk('public')->exists($media->thumbnail_path)`, lalu menghapus file fisiknya menggunakan `Storage::disk('public')->delete($media->thumbnail_path)`.

---

### Bagian D: Tambahan (CORS & Reset Seeder)
19. **Jika nanti API FlipPlay ini dihubungkan ke frontend React di `http://localhost:5173`, apakah langsung jalan di browser?**
    > **Jawaban:** Browser akan memblokir jika CORS belum mengizinkan origin `http://localhost:5173`, karena origin-nya beda port dengan Laravel (`http://127.0.0.1:8000`). Solusinya atur `allowed_origins` di `config/cors.php` (hasil `php artisan config:publish cors`), dan `supports_credentials` cukup `false` karena kita pakai JWT di header `Authorization`, bukan cookie session.

20. **Apa fungsi custom command `php artisan demo:reset` yang ada di `routes/console.php`?**
    > **Jawaban:** Command itu saya buat untuk mempermudah pengujian ulang agar deterministik: ia otomatis menghapus file gambar bekas latihan di `storage/app/public/thumbnails`, lalu menjalankan `php artisan migrate:fresh --seed` sehingga semua tabel, ID `AUTO_INCREMENT`, tabel `cache` JWT blacklist, akun `creator`, akun `user`, dan data `media` awal kembali bersih seperti semula.

---

## ✅ 6. Checklist 5 Menit Sebelum Maju Demo Hari Senin

- [ ] Nyalakan **MySQL** di Laragon.
- [ ] Jalankan **`php artisan demo:reset`** agar database, ID, blacklist cache, dan folder `thumbnails` bersih 100%.
- [ ] Pastikan symbolic link `public/storage` ada (cek dengan `php artisan storage:link` jika ragu).
- [ ] Jalankan **`php artisan serve`** dan pastikan tetap aktif di `http://127.0.0.1:8000`.
- [ ] Siapkan 3 file uji di folder yang gampang dicari:
  1. `gambar1.jpg` (< 2 MB) untuk **Create + Upload Thumbnail** (`#24`).
  2. `gambar2.png` (< 2 MB) untuk **Update + Ganti Thumbnail** (`#27`).
  3. `dokumen.pdf` / `test.txt` untuk **Failure Path Upload Bukan Gambar** (`#25b`).
- [ ] Buka Postman (`FlipPlay REST API - Demo Modul 5`) dan jalankan berurutan dari Folder 1 → Folder 5.
- [ ] Saat `#24` sukses, langsung **klik / buka `thumbnail_url` di browser** di depan asisten untuk membuktikan file tersimpan di `public` storage dan dapat diakses lewat URL publik!

---

## 🎯 7. Tips Jitu Menghafal Folder & File + Strategi Anti-Panik Saat Demo Besok

Kesalahan paling sering saat demo adalah **menghafal path folder satu per satu** (*"app garis miring Http garis miring..."*). Saat ditanya asisten, otak malah blank dan panik mencari folder di sidebar.

Gunakan **4 trik ini** supaya besok Anda bisa membuka file dalam **1 detik** dan menjelaskan dengan lancar:

---

### Trik 1: Pahami "Rumah 5 Folder Laravel" (Sekali Paham, Langsung Ingat!)
Jangan hafal path panjang—cukup ingat **tugas tiap folder utama**:

| Folder Utama | Analogi Gampangnya | Isi yang Penting di Modul 5 |
| :--- | :--- | :--- |
| **`.env` & `config/`** | **Kunci & Pengaturan** | `.env` (`JWT_SECRET`, `APP_URL`), `config/auth.php` (guard `api`), `config/jwt.php` |
| **`routes/`** | **Peta Pintu Masuk** | `routes/api.php` (pembagian Public, Protected, Creator Studio) |
| **`bootstrap/`** | **Papan Pendaftaran Global** | `bootstrap/app.php` (daftar alias `role` & error selalu JSON) |
| **`database/`** | **Denah Tabel & Isi Awal** | `migrations/` (tambah kolom `role` & `thumbnail_path`), `seeders/` (`CreatorSeeder`, `DatabaseSeeder`) |
| **`app/`** | **Otak & Pekerja Aplikasi** | • `Models/` → wakil tabel (`User.php`, `Media.php`)<br>• `Http/` → **urutan kerja request**: `Middleware/` ➔ `Requests/` ➔ `Controllers/Api/` ➔ `Resources/` |

> **Hafalkan urutan di dalam `app/Http/` dengan jembatan keledai `M - R - C - R`:**
> 1. **`M`iddleware** (`CheckRole.php`) → Satpam cek izin
> 2. **`R`equests** (`RegisterRequest`, `LoginRequest`, `StoreMediaRequest`, `UpdateMediaRequest`) → Cek validasi input
> 3. **`C`ontrollers/Api** (`AuthController`, `MediaController`) → Proses logika & simpan DB/file
> 4. **`R`esources** (`UserResource`, `MediaResource`) → Bungkus hasil jadi JSON rapi

---

### Trik 2: Jangan Cari di Sidebar — Pakai Shortcut `Ctrl + P` di VS Code!
Saat asisten bilang *"Coba buka file middleware role kamu"*, jangan klik-klik folder di kiri!
Cukup tekan **`Ctrl + P`** di VS Code, lalu ketik 3–5 huruf nama filenya, tekan **Enter**:
* Cari `routes/api.php` ➔ `Ctrl + P` ketik **`api.p`**
* Cari `bootstrap/app.php` ➔ `Ctrl + P` ketik **`boot/app`**
* Cari `CheckRole.php` ➔ `Ctrl + P` ketik **`check`**
* Cari `AuthController.php` ➔ `Ctrl + P` ketik **`authcon`**
* Cari `MediaController.php` ➔ `Ctrl + P` ketik **`mediacon`**
* Cari `MediaResource.php` ➔ `Ctrl + P` ketik **`mediares`**
* Cari `CreatorSeeder.php` ➔ `Ctrl + P` ketik **`creator`**

*(Selain cepat, memakai `Ctrl + P` juga membuat Anda terlihat sangat menguasai proyek di mata asisten!)*

---

### Trik 3: Peta Hafalan 5 Aspek Demo (File + Cara Jelasin 10 Detik)

Hafalkan **5 paket ini** — setiap kali asisten menanyakan salah satu dari 5 poin rubrik, langsung tahu file mana yang dibuka dan kalimat pembukanya:

#### 1️⃣ Autentikasi JWT → *"Ingat 4 File: `.env` ➔ `auth.php` ➔ `User.php` ➔ `AuthController.php`"*
* **Urutan buka file:**
  1. `.env` (`JWT_SECRET`) & `config/auth.php` (guard `'api' => ['driver' => 'jwt']`)
  2. `app/Models/User.php` (`implements JWTSubject`, `getJWTIdentifier`, `getJWTCustomClaims`)
  3. `app/Http/Requests/RegisterRequest.php` & `LoginRequest.php` (validasi input)
  4. `app/Http/Controllers/Api/AuthController.php` (`register`, `login`, `me`, `logout`)
* **Kalimat penjelasan andalan:**
  > *"Untuk JWT, pertama saya pasang guard `api` berdriver `jwt` di `config/auth.php` dan `JWT_SECRET` di `.env`. Lalu model `User` mengimplementasikan `JWTSubject`. Endpoint `register`, `login`, `me`, dan `logout` saya atur di `AuthController`, dengan validasi terpisah di `RegisterRequest` dan `LoginRequest`. Saat `logout`, `auth('api')->logout()` memasukkan token ke blacklist di tabel `cache` sehingga token lama langsung ditolak 401."*

#### 2️⃣ Middleware & Proteksi Route → *"Ingat 2 File: `bootstrap/app.php` ➔ `routes/api.php`"*
* **Urutan buka file:**
  1. `bootstrap/app.php` (`shouldRenderJsonWhen` agar error `401`/`422` selalu JSON, bukan redirect HTML)
  2. `routes/api.php` (pemisahan tegas **Public Route** vs **Protected Route** dengan `Route::middleware('auth:api')`)
* **Kalimat penjelasan andalan:**
  > *"Proteksi route saya atur di `routes/api.php` dengan memisahkan route public (`register`, `login`, dan `GET /api/media`) dari route protected yang dibungkus group `middleware('auth:api')` (`me`, `logout`, `collection`, dan Creator Studio). Di `bootstrap/app.php`, saya tambahkan `shouldRenderJsonWhen` agar jika ada request tanpa token ke protected route, respon penolakannya selalu JSON `401 Unauthorized`."*

#### 3️⃣ Otorisasi Berbasis Role (RBAC) → *"Ingat 5 File: Migration ➔ `User.php` ➔ `CreatorSeeder` ➔ `CheckRole` ➔ `bootstrap/app.php`"*
* **Urutan buka file:**
  1. `database/migrations/...add_role_to_users_table.php` (kolom `role` default `'user'`)
  2. `app/Models/User.php` (`role` **tidak** dimasukkan ke `$fillable`!)
  3. `database/seeders/CreatorSeeder.php` (membuat akun `creator@flipplay.com` dengan `$creator->role = 'creator'`)
  4. `app/Http/Middleware/CheckRole.php` (cek `in_array($user->role, $roles, true)`, tolak `403 Forbidden`)
  5. `bootstrap/app.php` (daftarkan alias `'role' => CheckRole::class`)
* **Kalimat penjelasan andalan:**
  > *"RBAC saya bangun dengan menambah kolom `role` default `'user'` lewat migration, dan sengaja tidak saya masukkan ke `$fillable` di `User.php` supaya user tidak bisa menyuntikkan role creator saat register. Akun creator hanya dibuat lewat `CreatorSeeder`. Untuk pengecekan hak aksesnya, saya buat middleware `CheckRole` yang didaftarkan dengan alias `'role'` di `bootstrap/app.php`; jika role tidak cocok, langsung ditolak `403 Forbidden`."*

#### 4️⃣ Creator Studio → *"Ingat 2 File: `routes/api.php` ➔ `MediaController.php`"*
* **Urutan buka file:**
  1. `routes/api.php` (bagian `Route::middleware('role:creator')->prefix('creator')` di dalam `auth:api`)
  2. `app/Http/Controllers/Api/MediaController.php` (CRUD lengkap: `index`, `store`, `show`, `update`, `destroy`)
* **Kalimat penjelasan andalan:**
  > *"Creator Studio saya tempatkan di `routes/api.php` dengan prefix `/api/creator/media` menggunakan `apiResource` ke `MediaController`, dan dilindungi dua middleware berurutan: `auth:api` dulu baru `role:creator`. Jadi seluruh operasi CRUD di Creator Studio hanya bisa diakses role `creator`, sementara role `user` pasti ditolak `403`, sedangkan pengunjung umum tetap hanya bisa melihat katalog read-only lewat public route `GET /api/media`."*

#### 5️⃣ File Upload → *"Ingat 5 File: Migration ➔ `Media.php` ➔ `Store/UpdateMediaRequest` ➔ `MediaController` ➔ `MediaResource`"*
* **Urutan buka file:**
  1. `database/migrations/...add_thumbnail_to_media_table.php` (kolom `thumbnail_path`)
  2. `app/Models/Media.php` (`thumbnail_path` di `$fillable`)
  3. `app/Http/Requests/StoreMediaRequest.php` & `UpdateMediaRequest.php` (validasi `image|mimes:jpg,jpeg,png,webp|max:2048`)
  4. `app/Http/Controllers/Api/MediaController.php` (`store('thumbnails', 'public')` & hapus file lama dengan `Storage::disk('public')->delete(...)`)
  5. `app/Http/Resources/MediaResource.php` (`thumbnail_url` via `asset('storage/' . $this->thumbnail_path)`)
  *(+ sebutkan perintah `php artisan storage:link` dan `APP_URL=http://127.0.0.1:8000` di `.env`)*
* **Kalimat penjelasan andalan:**
  > *"File upload saya pasang pada resource `Media` untuk thumbnail. Pertama saya buat symlink dengan `php artisan storage:link` dan tambah kolom `thumbnail_path`. Validasi tipe dan ukuran gambar ada di `StoreMediaRequest` dan `UpdateMediaRequest`. Di `MediaController`, file disimpan ke disk `public` folder `thumbnails`, dan file lama otomatis dihapus saat update atau delete. Lalu di `MediaResource`, path diubah jadi `thumbnail_url` publik agar bisa langsung dibuka di browser."*

---

### Trik 4: Setup Tab VS Code Sebelum Giliran Demo (Anti-Panik!)
5 menit sebelum nama Anda dipanggil, **tutup tab yang tidak perlu**, lalu buka **7 tab utama ini berurutan dari kiri ke kanan** di VS Code:

1. `routes/api.php` *(Peta utama semua endpoint)*
2. `bootstrap/app.php` *(Alias `role` & JSON error)*
3. `AuthController.php` *(JWT Auth)*
4. `CheckRole.php` *(Middleware RBAC)*
5. `User.php` *(`JWTSubject` & proteksi `$fillable`)*
6. `MediaController.php` *(CRUD Creator Studio + File Upload)*
7. `MediaResource.php` *(Format JSON + `thumbnail_url`)*

*(Tab tambahan bila ditanya: `CreatorSeeder.php`, `StoreMediaRequest.php`, `config/auth.php` — tinggal panggil pakai `Ctrl + P`!)*

---

### 💡 Rumus Menjawab Pertanyaan Lisan (Metode `A - B - C`)
Kalau asisten mengajukan pertanyaan konsep atau pertanyaan kode, jangan langsung gugup—jawab dengan pola 3 kalimat pendek:
* **A — Apa (Definisi singkat 1 kalimat):** *"Itu adalah proses..."*
* **B — Di Mana (Sebutkan file di proyek Anda):** *"Di proyek saya, ini saya implementasikan di file `...`"*
* **C — Kenapa (Alasan keamanan/teknis):** *"Tujuannya supaya..."*

**Contoh langsung:**
> *Asisten:* "Kenapa kolom `role` tidak kamu masukkan ke `$fillable`?"
> *Anda (A-B-C):* "**(A)** Itu untuk mencegah Mass Assignment atau Privilege Escalation. **(B)** Di `app/Models/User.php`, `$fillable` hanya berisi `name`, `email`, dan `password`, sedangkan akun creator dibuat lewat `CreatorSeeder.php`. **(C)** Tujuannya supaya tidak ada user yang bisa mendaftar dengan mengirim `"role": "creator"` lewat endpoint register."

---

## 📂 8. Bedah Lengkap Struktur Folder & File Proyek `flipplay-api` (+ Tips Cepat Memahaminya)

Jika Anda melihat sidebar VS Code dan merasa *"Kok folder Laravel banyak banget sih?"*, tenang — dari puluhan folder dan file di proyek ini, yang benar-benar kita pakai untuk Demo Modul 5 sebenarnya hanya **16 file inti**. Sisanya adalah bawaan framework yang **tidak perlu disentuh**.

---

### 8.1 Peta Pohon Folder & File Proyek Anda (Lengkap dengan Label)

Keterangan label:
* 🆕 **`[M5 BARU]`** = File baru yang dibuat di Modul 5
* ✏️ **`[M5 EDIT]`** = File Modul 4 / bawaan yang kita modifikasi di Modul 5
* 🟦 **`[M4]`** = File dari Modul 4 (tetap dipakai)
* ⚪ **`[BAWAAN]`** = Bawaan Laravel (cukup tahu fungsinya, tidak perlu dihafal isinya)

```text
flipplay-api/
│
├── .env                                            ✏️ [M5 EDIT]  -> Kunci rahasia (JWT_SECRET), APP_URL=:8000, DB MySQL, CACHE_STORE=database
├── composer.json                                   ✏️ [M5 EDIT]  -> Daftar package terpasang (ada php-open-source-saver/jwt-auth)
│
├── app/                                            👉 OTAK APLIKASI (Tempat semua kode logika kita)
│   ├── Http/                                       👉 Semua urusan Request masuk & Response keluar
│   │   ├── Controllers/Api/                        👉 "Koki/Eksekutor" yang memproses data
│   │   │   ├── AuthController.php                  🆕 [M5 BARU]  -> (1. JWT) register, login, me, logout
│   │   │   ├── MediaController.php                 ✏️ [M5 EDIT]  -> (4. Creator Studio & 5. File Upload) CRUD Media + simpan/ganti/hapus thumbnail
│   │   │   └── UserCollectionController.php        🟦 [M4]       -> Custom action koleksi user (attach/detach), kini dilindungi auth:api
│   │   │
│   │   ├── Middleware/                             👉 "Satpam" pengecek izin sebelum masuk Controller
│   │   │   └── CheckRole.php                       🆕 [M5 BARU]  -> (3. RBAC) Cek apakah role user sesuai (creator), jika tidak -> 403 Forbidden
│   │   │
│   │   ├── Requests/                               👉 "Resepsionis Validasi" (otomatis tolak 422 jika input/file salah)
│   │   │   ├── RegisterRequest.php                 🆕 [M5 BARU]  -> (1. JWT) Validasi nama, email unik, password min 6
│   │   │   ├── LoginRequest.php                    🆕 [M5 BARU]  -> (1. JWT) Validasi email & password wajib diisi
│   │   │   ├── StoreMediaRequest.php               ✏️ [M5 EDIT]  -> (5. File Upload) Tambah aturan validasi thumbnail (image, mimes, max:2048)
│   │   │   └── UpdateMediaRequest.php              ✏️ [M5 EDIT]  -> (5. File Upload) Tambah aturan validasi thumbnail saat edit
│   │   │
│   │   └── Resources/                              👉 "Tukang Packing JSON" (merapikan output respons API)
│   │       ├── UserResource.php                    ✏️ [M5 EDIT]  -> (1. JWT & 3. RBAC) Menampilkan id, name, email, role
│   │       └── MediaResource.php                   ✏️ [M5 EDIT]  -> (5. File Upload) Menambahkan thumbnail_path & thumbnail_url publik
│   │
│   └── Models/                                     👉 "Wakil Tabel Database" (Eloquent ORM)
│       ├── User.php                                ✏️ [M5 EDIT]  -> (1. JWT & 3. RBAC) implements JWTSubject + 'role' TIDAK di $fillable
│       └── Media.php                               ✏️ [M5 EDIT]  -> (5. File Upload) Tambah 'thumbnail_path' ke $fillable
│
├── bootstrap/
│   └── app.php                                     ✏️ [M5 EDIT]  -> (2. Middleware & 3. RBAC) Daftar alias 'role' + paksa error API selalu JSON
│
├── config/                                         👉 PENGATURAN APLIKASI
│   ├── auth.php                                    ✏️ [M5 EDIT]  -> (1. JWT) Tambah guard 'api' dengan driver 'jwt'
│   ├── jwt.php                                     🆕 [M5 BARU]  -> (1. JWT) Config hasil publish jwt-auth (masa berlaku TTL, blacklist, algoritma)
│   └── filesystems.php                             ⚪ [BAWAAN]   -> Mengatur lokasi disk 'local' (private) dan 'public' (storage/app/public)
│
├── database/                                       👉 STRUKTUR TABEL & DATA AWAL
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table    ⚪ [BAWAAN]   -> Tabel users
│   │   ├── 0001_01_01_000001_create_cache_table    ⚪ [BAWAAN]   -> Tabel cache (dipakai otomatis untuk JWT Blacklist!)
│   │   ├── 2026_11_20_071351_create_media_table    🟦 [M4]       -> Tabel media
│   │   ├── 2026_11_20_071511_create_media_user     🟦 [M4]       -> Tabel pivot koleksi user <-> media
│   │   ├── 2026_12_05_100423_add_role_to_users     🆕 [M5 BARU]  -> (3. RBAC) Tambah kolom 'role' default 'user'
│   │   └── 2026_12_05_100455_add_thumbnail_to_media🆕 [M5 BARU]  -> (5. File Upload) Tambah kolom 'thumbnail_path' nullable
│   └── seeders/
│       ├── CreatorSeeder.php                       🆕 [M5 BARU]  -> (3. RBAC) Khusus membuat akun role 'creator'
│       └── DatabaseSeeder.php                      ✏️ [M5 EDIT]  -> Isi ulang user, panggil CreatorSeeder, 4 media awal, & koleksi awal
│
├── public/
│   └── storage/                                    🔗 [SYMLINK]  -> (5. File Upload) Shortcut hasil `php artisan storage:link` ke storage/app/public
│
├── routes/                                         👉 PETA ALAMAT URL & COMMAND
│   ├── api.php                                     ✏️ [M5 EDIT]  -> (2. Route & 4. Creator Studio) Peta semua endpoint Public, Protected, & Creator
│   ├── console.php                                 ✏️ [M5 EDIT]  -> Custom command `php artisan demo:reset` untuk reset DB & gambar latihan
│   └── web.php                                     ⚪ [BAWAAN]   -> Route halaman HTML (Blade), tidak dipakai di API ini
│
└── storage/
    └── app/
        ├── private/                                ⚪ [BAWAAN]   -> Disk 'local' (file internal, TIDAK bisa dibuka browser)
        └── public/
            └── thumbnails/                         🆕 [UPLOAD]   -> (5. File Upload) Lokasi asli file gambar yang diupload dari Postman!
```

---

### 8.2 Tips Membedakan Pasangan File/Folder yang Sering Tertukar!

Banyak mahasiswa bingung karena beberapa folder/file namanya mirip. Hafalkan **6 pasangan ini** biar tidak pernah tertukar saat ditanya asisten:

| Pasangan yang Sering Tertukar | Bedanya Apa? (Cara Gampang Ingatnya) |
| :--- | :--- |
| **`.env`** vs **`config/auth.php` & `config/jwt.php`** | **`.env`** = rahasia & setting khusus komputer lokal (`JWT_SECRET`, password DB, `APP_URL`). **`config/`** = setting struktur aplikasi yang membaca nilai dari `.env` (seperti guard `api` -> `jwt`). |
| **`routes/api.php`** vs **`bootstrap/app.php`** | **`bootstrap/app.php`** = tempat **mendaftarkan** nama panggilan middleware (`'role' => CheckRole::class`) dan aturan global error JSON. **`routes/api.php`** = tempat **memasang** middleware tersebut ke endpoint tertentu (`->middleware('role:creator')`). |
| **`database/migrations/`** vs **`app/Models/`** | **`migrations/`** = cetak biru pembuat **tabel & kolom di MySQL** (misal menambah kolom `role` dan `thumbnail_path`). **`Models/`** = perwakilan tabel di kode PHP (mengatur `$fillable`, `casts`, relasi, dan `JWTSubject`). |
| **`app/Http/Requests/`** vs **`app/Http/Resources/`** | **`Requests/`** = gerbang **MASUK** (memvalidasi data yang dikirim client; jika salah ➔ `422`). **`Resources/`** = gerbang **KELUAR** (merapikan format JSON yang dikirim balik ke client, misal menambah `thumbnail_url`). |
| **`storage/app/public/`** vs **`public/storage/`** | **`storage/app/public/`** = **gudang asli** tempat file gambar disimpan fisik. **`public/storage/`** = **pintu kaca / shortcut (symlink)** hasil `php artisan storage:link` supaya browser bisa melihat isi gudang lewat URL `http://127.0.0.1:8000/storage/...`. |
| **`CreatorSeeder.php`** vs **`DatabaseSeeder.php`** | **`CreatorSeeder.php`** = spesialis pembuat **akun role `creator`** saja. **`DatabaseSeeder.php`** = **induk/koordinator** yang membuat akun `user`, memanggil `CreatorSeeder`, dan mengisi 4 data `Media` awal saat `migrate:fresh --seed` / `demo:reset`. |

---

### 8.3 Tips Belajar 10 Menit Malam Ini (Langsung Hafal Tanpa Pusing!)

Daripada menghafal teks panjang, lakukan **latihan 3 langkah ini (cuma 10 menit)**:

1. **Latihan Tutup Mata — Sebutkan Alur "Kantor FlipPlay" (3 menit):**
   Bayangkan ada tamu (Postman) datang ke kantor FlipPlay:
   * Masuk lewat pintu mana? ➔ **`routes/api.php`**
   * Dicek KTP/token di gerbang oleh satpam 1? ➔ **`auth:api`** (pakai setting di **`config/auth.php`**, **`.env`**, **`User.php`**)
   * Mau masuk ruangan VIP Creator Studio, dicek kartu akses role oleh satpam 2? ➔ **`CheckRole.php`** (didaftarkan di **`bootstrap/app.php`**)
   * Formulir & lampiran fotonya diperiksa resepsionis? ➔ **`Requests/`** (`RegisterRequest`, `StoreMediaRequest`, dll.)
   * Dikerjakan oleh staf eksekutor? ➔ **`Controllers/Api/`** (`AuthController` / `MediaController`) → data disimpan via **`Models/`** ke MySQL, fotonya ditaruh di **`storage/app/public/thumbnails/`**
   * Hasilnya dibungkus kotak rapi untuk diserahkan ke tamu? ➔ **`Resources/`** (`UserResource` / `MediaResource`)
2. **Latihan Klik Cepat di VS Code (3 menit):**
   Tutup semua tab, lalu coba sendiri tekan **`Ctrl + P`** dan buka satu per satu:
   * *"Saya mau tunjukkan JWT"* → buka `auth.php`, `User.php`, `AuthController.php`.
   * *"Saya mau tunjukkan Proteksi Route & Creator Studio"* → buka `bootstrap/app.php`, `routes/api.php`.
   * *"Saya mau tunjukkan RBAC"* → buka `add_role_to_users_table`, `CreatorSeeder.php`, `CheckRole.php`.
   * *"Saya mau tunjukkan File Upload"* → buka `StoreMediaRequest.php`, `MediaController.php`, `MediaResource.php`.
3. **Latihan 1 Kali Dry-Run Postman (4 menit):**
   Jalankan `php artisan demo:reset`, jalankan `php artisan serve`, lalu klik **Send** dari `#01` sampai `#32` sambil membatin dalam hati *"Request ini sekarang lagi lewat file mana ya?"*. Begitu Anda mencobanya 1 kali sambil mengingat alur di atas, besok di depan asisten dijamin langsung mengalir lancar!

---
*Semangat demo hari Senin! Pahami polanya, siapkan 7 tab di VS Code, jalankan `php artisan demo:reset`, dan jawab dengan tenang.* 🚀
