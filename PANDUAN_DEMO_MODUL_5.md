# Panduan Lengkap Pengerjaan Demo Modul 5: FlipPlay API (JWT, RBAC, Creator Studio & File Upload)

Dokumen ini adalah panduan langkah demi langkah (*step-by-step guide*) untuk melanjutkan proyek **FlipPlay REST API (Modul 4)** menjadi **Demo Modul 5 Praktikum Pemrograman Web (Laravel 12)**.

Panduan ini disusun khusus mengikuti struktur file proyek `flipplay-api` Anda saat ini, dilengkapi dengan **sistem Reset & Re-Seeder otomatis** (`php artisan demo:reset`) sehingga Anda dapat berlatih pengujian Postman berkali-kali tanpa takut database kotor atau gagal saat demo hari Senin.

---

## 📋 1. Pemetaan Ketentuan & Rubrik Penilaian Demo Modul 5

Berdasarkan Modul 5 (Halaman 44–45), berikut target implementasi agar meraih nilai maksimal:

| Aspek Penilaian | Bobot | Ketentuan & Target Implementasi di FlipPlay |
| :--- | :---: | :--- |
| **Autentikasi JWT** | **10%** | Package `php-open-source-saver/jwt-auth`, guard `api` berdriver `jwt`, endpoint `/api/auth/register`, `/api/auth/login`, `/api/auth/me`, `/api/auth/logout`. Token yang sudah logout masuk blacklist dan tidak bisa dipakai lagi (`401`). |
| **Middleware & Proteksi Route** | **10%** | Pemisahan tegas **Public Route** vs **Protected Route** menggunakan route group `auth:api`. Request tanpa token ke protected route wajib ditolak (`401 Unauthorized`) dalam format JSON. |
| **Otorisasi Berbasis Role (RBAC)** | **10%** | Minimal dua role: `user` (default) dan `creator`. Kolom `role` **tidak** dimasukkan ke `$fillable` (tidak bisa diisi lewat register). Akun `creator` dibuat melalui Seeder. Middleware `CheckRole` (`role:creator`) menolak role yang tidak berhak (`403 Forbidden`). |
| **Creator Studio** | **10%** | Fitur CRUD konten (`/api/creator/media`: `GET`, `POST`, `PUT/PATCH`, `DELETE`) yang **seluruh endpoint-nya** hanya bisa diakses oleh role `creator`. Role `user` wajib ditolak (`403 Forbidden`). |
| **File Upload** | **5%** | Upload gambar `thumbnail` pada konten `Media` (saat create maupun update). Validasi tipe file (`jpg,jpeg,png,webp`) & ukuran maksimal, disimpan pada disk `public`, symlink `storage:link`, dan respons mengembalikan `thumbnail_url` yang bisa dibuka di browser. |
| **Pengujian Postman** | **5%** | Pengujian menyeluruh untuk semua endpoint mencakup **Happy Path** (sukses) dan **Failure Path** (tanpa token `401`, salah role `403`, validasi gagal `422`, token logout `401`, data tidak ditemukan `404`). |
| **Pemahaman** | **30%** | Kesiapan menjawab pertanyaan konsep JWT, Middleware, RBAC, File Storage, dan CORS *(lihat bank soal di bagian akhir panduan ini)*. |

---

## 🏛️ 2. Arsitektur Upgrade: Modul 4 ➔ Modul 5

```mermaid
flowchart LR
    Client[Client: Postman / Browser] --> Routes{routes/api.php}

    Routes -->|Public| PubAuth["POST /api/auth/register<br/>POST /api/auth/login"]
    Routes -->|Public| PubMedia["GET /api/media<br/>GET /api/media/{id}"]

    Routes -->|Protected| AuthMW["Middleware: auth:api<br/>(Validasi Signature, Exp, Blacklist)"]
    AuthMW -->|Gagal| E401["401 Unauthorized (JSON)"]
    AuthMW -->|Lolos| AuthOnly["GET /api/auth/me<br/>POST /api/auth/logout<br/>/api/users/{user}/collection"]

    AuthMW -->|Masuk Creator Studio| RoleMW["Middleware: role:creator<br/>(CheckRole)"]
    RoleMW -->|Role = user| E403["403 Forbidden (JSON)"]
    RoleMW -->|Role = creator| Studio["Creator Studio CRUD<br/>/api/creator/media"]

    Studio <--> DB[(MySQL: flipplay_db)]
    Studio <--> Storage["Public Storage<br/>storage/app/public/thumbnails<br/>(via public/storage symlink)"]
```

---

## 🔐 3. Peta Hak Akses Endpoint (RBAC Matrix)

| Endpoint | Method | Public (Tanpa Token) | Role `user` | Role `creator` | Keterangan |
| :--- | :---: | :---: | :---: | :---: | :--- |
| `/api/auth/register` | `POST` | ✔ | ✔ | ✔ | Daftar akun baru (role otomatis `user`) |
| `/api/auth/login` | `POST` | ✔ | ✔ | ✔ | Login & dapatkan JWT Bearer Token |
| `/api/media` | `GET` | ✔ | ✔ | ✔ | Katalog publik FlipPlay (lihat semua) |
| `/api/media/{id}` | `GET` | ✔ | ✔ | ✔ | Detail konten publik |
| `/api/auth/me` | `GET` | ✖ (`401`) | ✔ | ✔ | Profil pengguna yang sedang login |
| `/api/auth/logout` | `POST` | ✖ (`401`) | ✔ | ✔ | Logout & blacklist token JWT |
| `/api/users/{user}/collection` | `GET`, `POST` | ✖ (`401`) | ✔ | ✔ | Lihat & tambah koleksi pribadi |
| `/api/users/{user}/collection/{media}` | `DELETE` | ✖ (`401`) | ✔ | ✔ | Hapus media dari koleksi |
| `/api/creator/media` | `GET` | ✖ (`401`) | ✖ (`403`) | ✔ | **Creator Studio**: Daftar konten |
| `/api/creator/media/{id}` | `GET` | ✖ (`401`) | ✖ (`403`) | ✔ | **Creator Studio**: Detail konten |
| `/api/creator/media` | `POST` | ✖ (`401`) | ✖ (`403`) | ✔ | **Creator Studio**: Tambah konten + Upload Thumbnail |
| `/api/creator/media/{id}` | `PUT`/`PATCH` | ✖ (`401`) | ✖ (`403`) | ✔ | **Creator Studio**: Edit konten + Ganti Thumbnail |
| `/api/creator/media/{id}` | `DELETE` | ✖ (`401`) | ✖ (`403`) | ✔ | **Creator Studio**: Hapus konten + Hapus Thumbnail |

> [!NOTE]
> Endpoint CRUD lama (`POST/PUT/PATCH/DELETE /api/media`) sengaja ditutup dengan membatasi public resource menjadi `only(['index', 'show'])`. Seluruh pengelolaan konten sekarang terpusat dan terlindungi penuh di **Creator Studio (`/api/creator/media`)**.

---

## TAHAP 1: Instalasi & Konfigurasi JWT (Nilai: 10%)

Pastikan terminal Anda berada di root proyek:
```powershell
cd "c:\Pelajaran-Kuliah-UMM\Pemrograman Web\Praktikum\Demo_Modul5\flipplay-api"
```

### 1.1 Install Package `jwt-auth`
Jalankan perintah berikut untuk memasang library JWT resmi sesuai modul:
```powershell
composer require php-open-source-saver/jwt-auth
```

### 1.2 Publish Konfigurasi & Generate Secret Key
Publish file `config/jwt.php`:
```powershell
php artisan vendor:publish --provider="PHPOpenSourceSaver\JWTAuth\Providers\LaravelServiceProvider"
```

Generate `JWT_SECRET` secara otomatis ke dalam file `.env`:
```powershell
php artisan jwt:secret
```

### 1.3 Perbarui `APP_URL` di File `.env`
Buka file `.env`, pastikan variabel `JWT_SECRET` sudah muncul di bagian bawah, **dan ubah `APP_URL`** agar menyertakan port `8000` (penting agar link gambar hasil upload nanti langsung bisa dibuka di browser):

```env
APP_URL=http://127.0.0.1:8000
```

Pastikan juga konfigurasi database & cache Anda tetap seperti ini:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=flipplay_db
DB_USERNAME=root
DB_PASSWORD=

CACHE_STORE=database
```
> [!TIP]
> `CACHE_STORE=database` membuat fitur **JWT Blacklist** (saat logout) langsung bekerja menggunakan tabel `cache` di MySQL tanpa perlu install Redis.

### 1.4 Tambahkan Guard `api` di `config/auth.php`
Buka file `config/auth.php`, cari bagian `'guards'`, lalu tambahkan guard `'api'` dengan driver `'jwt'` tepat di bawah `'web'`:

```php
    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],

        'api' => [
            'driver' => 'jwt',
            'provider' => 'users',
        ],
    ],
```

### 1.5 Modifikasi Model `User` (`app/Models/User.php`)
Model `User` harus mengimplementasikan interface `JWTSubject` beserta dua method wajibnya: `getJWTIdentifier()` dan `getJWTCustomClaims()`.

> [!IMPORTANT]
> Perhatikan bahwa kolom **`role` sengaja TIDAK ditambahkan ke `$fillable`**. Tujuannya untuk mencegah *Mass Assignment / Privilege Escalation* agar pengguna tidak bisa mendaftar dengan mengirim `"role": "creator"` melalui endpoint register.

Ubah isi `app/Models/User.php` menjadi:

```php
<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Atribut yang boleh diisi lewat mass assignment.
     * 'role' SENGAJA tidak dimasukkan agar tidak bisa disuntik dari request register.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Relasi Many-to-Many ke Media (koleksi user)
     */
    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'media_user')->withTimestamps();
    }

    /**
     * Identifier yang disimpan di dalam klaim 'sub' pada token JWT.
     */
    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    /**
     * Klaim tambahan (custom claims) pada payload JWT.
     */
    public function getJWTCustomClaims(): array
    {
        return [
            'role' => $this->role,
        ];
    }
}
```

---

## TAHAP 2: Migration Baru & Sistem Seeder Re-usable (Solusi Reset Demo!)

Pada tahap ini kita menambahkan dua kolom baru (`role` pada tabel `users` dan `thumbnail_path` pada tabel `media`), membuat `CreatorSeeder`, memperbarui `DatabaseSeeder`, dan menyiapkan command **`php artisan demo:reset`** agar Anda bisa mengulang pengujian Postman berkali-kali dari kondisi awal yang bersih.

### 2.1 Migration: Tambah Kolom `role` pada Tabel `users`
Jalankan perintah:
```powershell
php artisan make:migration add_role_to_users_table --table=users
```

Buka file migration baru di `database/migrations/xxxx_xx_xx_xxxxxx_add_role_to_users_table.php` dan isi:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('user')->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
```

### 2.2 Migration: Tambah Kolom `thumbnail_path` pada Tabel `media`
Jalankan perintah:
```powershell
php artisan make:migration add_thumbnail_to_media_table --table=media
```

Buka file migration baru di `database/migrations/xxxx_xx_xx_xxxxxx_add_thumbnail_to_media_table.php` dan isi:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->string('thumbnail_path')->nullable()->after('score');
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropColumn('thumbnail_path');
        });
    }
};
```

### 2.3 Buat `CreatorSeeder` (Khusus Akun Role `creator`)
Sesuai ketentuan demo, akun `creator` wajib dibuat lewat seeder. Jalankan:
```powershell
php artisan make:seeder CreatorSeeder
```

Buka `database/seeders/CreatorSeeder.php` dan isi dengan kode berikut (dibuat **idempotent**, jadi aman dijalankan sendiri pakai `php artisan db:seed --class=CreatorSeeder` tanpa error duplikat email):

```php
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class CreatorSeeder extends Seeder
{
    public function run(): void
    {
        $creator = User::firstOrNew(['email' => 'creator@flipplay.com']);
        $creator->name = 'Creator FlipPlay';
        $creator->password = 'password123'; // Otomatis di-hash oleh cast 'hashed' di Model User
        $creator->role = 'creator'; // Di-assign langsung karena 'role' tidak ada di $fillable
        $creator->save();
    }
}
```

### 2.4 Perbarui `DatabaseSeeder.php` (Data Awal Lengkap & Konsisten)
Buka `database/seeders/DatabaseSeeder.php` dan ubah isinya agar membuat:
* `User ID 1`: `Naufal` (`naufal@example.com` / `password123`, role: `user`) — *ID tetap 1 seperti Modul 4!*
* `User ID 2`: `OtakuUser` (`otaku@example.com` / `password123`, role: `user`)
* `User ID 3`: `Creator FlipPlay` (`creator@flipplay.com` / `password123`, role: `creator`) — dipanggil melalui `CreatorSeeder`
* `Media ID 1–4`: Frieren, Attack on Titan, Jujutsu Kaisen, Steins;Gate
* Relasi awal: `Naufal` mengoleksi Media ID 1 & 2 (sehingga Media ID 3 bebas dipakai untuk tes `POST /api/users/1/collection`).

```php
<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat User Biasa (role otomatis default = 'user')
        $user1 = User::create([
            'name' => 'Naufal',
            'email' => 'naufal@example.com',
            'password' => 'password123',
        ]);

        $user2 = User::create([
            'name' => 'OtakuUser',
            'email' => 'otaku@example.com',
            'password' => 'password123',
        ]);

        // 2. Panggil CreatorSeeder untuk membuat akun role 'creator' (User ID 3)
        $this->call([
            CreatorSeeder::class,
        ]);

        // 3. Data Media Awal (ID 1 - 4)
        $m1 = Media::create([
            'title' => 'Frieren: Beyond Journey\'s End',
            'type' => 'Anime',
            'genre' => 'Adventure, Fantasy',
            'status' => 'Finished',
            'episodes' => 28,
            'score' => 9.3,
        ]);

        $m2 = Media::create([
            'title' => 'Attack on Titan',
            'type' => 'Anime',
            'genre' => 'Action, Drama',
            'status' => 'Finished',
            'episodes' => 89,
            'score' => 9.0,
        ]);

        $m3 = Media::create([
            'title' => 'Jujutsu Kaisen',
            'type' => 'Anime',
            'genre' => 'Action, Supernatural',
            'status' => 'Ongoing',
            'episodes' => 47,
            'score' => 8.6,
        ]);

        $m4 = Media::create([
            'title' => 'Steins;Gate',
            'type' => 'Anime',
            'genre' => 'Sci-Fi, Thriller',
            'status' => 'Finished',
            'episodes' => 24,
            'score' => 9.1,
        ]);

        // 4. Relasi koleksi awal untuk User ID 1 (Naufal)
        $user1->media()->attach([$m1->id, $m2->id]);
    }
}
```

### 2.5 Buat Command Pintas `php artisan demo:reset` (Agar Bebas Ulang Tes Postman!)
Buka `routes/console.php` dan tambahkan command `demo:reset` di bawah command `inspire`:

```php
<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('demo:reset', function () {
    $this->info('1/3 Membersihkan file thumbnail bekas latihan...');
    Storage::disk('public')->deleteDirectory('thumbnails');

    $this->info('2/3 Mereset seluruh tabel database (termasuk cache JWT blacklist) & menjalankan seeder...');
    $this->call('migrate:fresh', ['--seed' => true]);

    $this->info('3/3 Selesai! Database (ID reset ke 1) & storage siap untuk pengujian Postman dari awal.');
})->purpose('Reset database, seeder, JWT blacklist cache, dan file upload untuk latihan/demo Postman');
```

> [!TIP]
> **Cara Kerja Fitur Reset Ini:**
> Setiap kali Anda selesai latihan Postman — atau tepat 5 menit sebelum maju demo di hari Senin — cukup jalankan satu perintah ini di terminal:
> ```powershell
> php artisan demo:reset
> ```
> Perintah ini otomatis melakukan 3 hal sekaligus:
> 1. Menghapus file gambar bekas latihan di `storage/app/public/thumbnails`.
> 2. Menjalankan `php artisan migrate:fresh --seed` (drop semua tabel, buat ulang dengan `AUTO_INCREMENT` kembali ke `1`, membersihkan tabel `cache` JWT blacklist, lalu mengisi ulang data `users`, `creator`, `media`, dan `media_user`).
> 3. Siap dites ulang di Postman dari skenario #1 sampai akhir tanpa ada error duplikat judul, email sudah terdaftar, atau ID yang terhapus!

### 2.6 Jalankan Migrasi & Seeder Pertama Kali
Jalankan perintah berikut sekarang (pastikan MySQL di XAMPP/Laragon sudah menyala):
```powershell
php artisan demo:reset
```
Cek di phpMyAdmin / DBeaver / TablePlus pada database `flipplay_db`:
* Tabel `users` sekarang memiliki kolom `role` dengan 3 akun: `naufal@example.com` (`user`), `otaku@example.com` (`user`), dan `creator@flipplay.com` (`creator`).
* Tabel `media` sekarang memiliki kolom `thumbnail_path` (bernilai `NULL` untuk data awal).

---

## TAHAP 3: Endpoint Autentikasi JWT (Nilai: 10%)

Kita akan membuat Form Request terpisah (`RegisterRequest` & `LoginRequest`), memperbarui `UserResource`, lalu membuat `Api/AuthController`.

### 3.1 Buat `RegisterRequest` dan `LoginRequest`
Jalankan:
```powershell
php artisan make:request RegisterRequest
php artisan make:request LoginRequest
```

Buka `app/Http/Requests/RegisterRequest.php` dan isi:
```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:6',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
        ];
    }
}
```

Buka `app/Http/Requests/LoginRequest.php` dan isi:
```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => 'required|string|email',
            'password' => 'required|string',
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ];
    }
}
```

### 3.2 Perbarui `UserResource` (`app/Http/Resources/UserResource.php`)
Tambahkan field `'role'` agar data user di respon autentikasi selalu menampilkan perannya dengan jelas:

```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'media_collection' => MediaResource::collection($this->whenLoaded('media')),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
```

### 3.3 Buat `Api/AuthController`
Jalankan perintah:
```powershell
php artisan make:controller Api/AuthController
```

Buka `app/Http/Controllers/Api/AuthController.php` dan isi dengan 4 method wajib (`register`, `login`, `me`, `logout`):

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    /**
     * POST /api/auth/register
     * Mendaftarkan pengguna baru (role selalu default 'user', tidak membaca role dari request).
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password, // Otomatis di-hash oleh cast 'hashed' di Model User
        ]);

        // Refresh agar nilai default kolom 'role' ('user') dari database ikut terbaca
        $user->refresh();

        return response()->json([
            'success' => true,
            'message' => 'User registered successfully',
            'user' => new UserResource($user),
        ], 201);
    }

    /**
     * POST /api/auth/login
     * Memverifikasi kredensial dan mengembalikan token JWT.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->only('email', 'password');

        $token = auth('api')->attempt($credentials);

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password',
            ], 401);
        }

        return response()->json([
            'success' => true,
            'message' => 'Login successfully',
            'user' => new UserResource(auth('api')->user()),
            'token' => $token,
            'token_type' => 'bearer',
        ], 200);
    }

    /**
     * GET /api/auth/me
     * Menampilkan profil pengguna yang sedang terautentikasi.
     */
    public function me(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'user' => new UserResource(auth('api')->user()),
        ], 200);
    }

    /**
     * POST /api/auth/logout
     * Mengakhiri sesi dan memasukkan token JWT ke blacklist agar tidak bisa dipakai lagi.
     */
    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return response()->json([
            'success' => true,
            'message' => 'Successfully logged out',
        ], 200);
    }
}
```

---

## TAHAP 4: Middleware RBAC (`CheckRole`) & Konfigurasi JSON Error (Nilai: 10% + 10%)

### 4.1 Buat Middleware `CheckRole`
Jalankan perintah:
```powershell
php artisan make:middleware CheckRole
```

Buka `app/Http/Middleware/CheckRole.php` dan isi:

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Memastikan user yang terautentikasi memiliki salah satu role yang diizinkan.
     * Contoh pemakaian di route: ->middleware('role:creator') atau ->middleware('role:creator,admin')
     */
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
}
```

### 4.2 Daftarkan Alias Middleware & JSON Exception di `bootstrap/app.php`
Buka `bootstrap/app.php` dan ubah isinya menjadi seperti berikut. Langkah ini melakukan dua hal penting:
1. Mendaftarkan alias `'role'` sehingga bisa ditulis `->middleware('role:creator')`.
2. Mengatur `shouldRenderJsonWhen` agar setiap error pada endpoint `/api/*` (`401`, `403`, `404`, `422`) **selalu mengembalikan JSON**, bukan halaman HTML redirect.

```php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(function (Request $request, \Throwable $e) {
            return $request->is('api/*') || $request->expectsJson();
        });
    })->create();
```

---

## TAHAP 5: File Storage & File Upload Thumbnail (Nilai: 5%)

Kita akan menambahkan fitur upload gambar **thumbnail** pada resource `Media` (berfungsi saat `POST` buat konten maupun `PATCH` edit konten di Creator Studio).

### 5.1 Buat Symbolic Link Public Storage
Jalankan perintah berikut sekali saja di terminal:
```powershell
php artisan storage:link
```
Pastikan muncul pesan sukses:
`The [...\public\storage] link has been connected to [...\storage\app\public].`

### 5.2 Perbarui Model `Media` (`app/Models/Media.php`)
Tambahkan `'thumbnail_path'` ke array `$fillable`:

```php
    protected $fillable = [
        'title',
        'type',
        'genre',
        'status',
        'episodes',
        'score',
        'thumbnail_path',
    ];
```

### 5.3 Perbarui Validasi di `StoreMediaRequest` & `UpdateMediaRequest`
Kita gunakan batas ukuran `max:2048` (2 MB) agar mudah menguji skenario gagal ukuran file di Postman *(Anda juga boleh mengubahnya ke `max:10240` untuk 10 MB sesuai kebutuhan)*.

Ubah `app/Http/Requests/StoreMediaRequest.php`:
```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255|unique:media,title',
            'type' => 'nullable|string|max:50',
            'genre' => 'required|string|max:255',
            'status' => 'required|in:Ongoing,Finished',
            'episodes' => 'required|integer|min:1',
            'score' => 'required|numeric|between:0,10',
            'thumbnail' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul media wajib diisi.',
            'title.unique' => 'Judul media sudah ada di dalam sistem.',
            'status.in' => 'Status hanya boleh bernilai "Ongoing" atau "Finished".',
            'score.between' => 'Skor harus berada pada rentang 0.0 sampai 10.0.',
            'thumbnail.image' => 'File thumbnail harus berupa gambar.',
            'thumbnail.mimes' => 'Format thumbnail hanya boleh jpg, jpeg, png, atau webp.',
            'thumbnail.max' => 'Ukuran file thumbnail maksimal 2 MB (2048 KB).',
        ];
    }
}
```

Ubah `app/Http/Requests/UpdateMediaRequest.php`:
```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $mediaId = $this->route('medium') ?? $this->route('media');
        $id = is_object($mediaId) ? $mediaId->id : $mediaId;

        return [
            'title' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('media', 'title')->ignore($id),
            ],
            'type' => 'nullable|string|max:50',
            'genre' => 'sometimes|required|string|max:255',
            'status' => 'sometimes|required|in:Ongoing,Finished',
            'episodes' => 'sometimes|required|integer|min:1',
            'score' => 'sometimes|required|numeric|between:0,10',
            'thumbnail' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'title.unique' => 'Judul media sudah digunakan oleh data lain.',
            'status.in' => 'Status hanya boleh bernilai "Ongoing" atau "Finished".',
            'score.between' => 'Skor harus bernilai antara 0.0 sampai 10.0.',
            'thumbnail.image' => 'File thumbnail harus berupa gambar.',
            'thumbnail.mimes' => 'Format thumbnail hanya boleh jpg, jpeg, png, atau webp.',
            'thumbnail.max' => 'Ukuran file thumbnail maksimal 2 MB (2048 KB).',
        ];
    }
}
```

### 5.4 Perbarui `MediaResource` (`app/Http/Resources/MediaResource.php`)
Tambahkan `thumbnail_path` dan `thumbnail_url` agar respon JSON mengembalikan URL publik yang langsung bisa dibuka di browser:

```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->type,
            'genre' => $this->genre,
            'status' => $this->status,
            'episodes' => $this->episodes,
            'score' => (float) $this->score,
            'thumbnail_path' => $this->thumbnail_path,
            'thumbnail_url' => $this->thumbnail_path
                ? asset('storage/' . $this->thumbnail_path)
                : null,
            // Relasi ditampilkan secara dinamis jika di-load menggunakan eager loading
            'collected_by_users' => UserResource::collection($this->whenLoaded('users')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
```

### 5.5 Perbarui `MediaController` (`app/Http/Controllers/Api/MediaController.php`)
Tambahkan logika penyimpanan file pada `store()`, penggantian file lama pada `update()`, dan penghapusan file pada `destroy()` menggunakan `Storage::disk('public')`:

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    /**
     * GET /api/media (Public) & GET /api/creator/media (Creator Studio)
     * Menampilkan daftar seluruh media (mendukung filter pencarian ?title=...)
     */
    public function index(Request $request): JsonResponse
    {
        $query = Media::query();

        if ($request->has('title') && !empty($request->query('title'))) {
            $query->where('title', 'like', '%' . $request->query('title') . '%');
        }

        if ($request->boolean('include_users')) {
            $query->with('users');
        }

        $mediaList = $query->orderBy('id', 'desc')->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar media berhasil diambil.',
            'data' => MediaResource::collection($mediaList),
        ], 200);
    }

    /**
     * POST /api/creator/media
     * Menambahkan konten media baru beserta upload thumbnail (opsional)
     */
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $data = $request->validated();
        unset($data['thumbnail']);

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail_path'] = $request->file('thumbnail')->store('thumbnails', 'public');
        }

        $media = Media::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Media berhasil ditambahkan ke library.',
            'data' => new MediaResource($media),
        ], 201);
    }

    /**
     * GET /api/media/{id} (Public) & GET /api/creator/media/{id} (Creator Studio)
     * Menampilkan detail media beserta user yang mengoleksinya (Eager Loading)
     */
    public function show(int $id): JsonResponse
    {
        $media = Media::with('users')->find($id);

        if (!$media) {
            return response()->json([
                'success' => false,
                'message' => "Media dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail media berhasil ditemukan.',
            'data' => new MediaResource($media),
        ], 200);
    }

    /**
     * PUT/PATCH /api/creator/media/{id}
     * (Atau POST dengan _method=PATCH untuk upload file via multipart/form-data)
     */
    public function update(UpdateMediaRequest $request, int $id): JsonResponse
    {
        $media = Media::find($id);

        if (!$media) {
            return response()->json([
                'success' => false,
                'message' => "Media dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $data = $request->validated();
        unset($data['thumbnail']);

        if ($request->hasFile('thumbnail')) {
            // Hapus file thumbnail lama jika ada agar storage tidak menumpuk
            if ($media->thumbnail_path && Storage::disk('public')->exists($media->thumbnail_path)) {
                Storage::disk('public')->delete($media->thumbnail_path);
            }

            $data['thumbnail_path'] = $request->file('thumbnail')->store('thumbnails', 'public');
        }

        $media->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Data media berhasil diperbarui.',
            'data' => new MediaResource($media),
        ], 200);
    }

    /**
     * DELETE /api/creator/media/{id}
     * Menghapus media dari katalog beserta file thumbnail-nya di storage
     */
    public function destroy(int $id): JsonResponse
    {
        $media = Media::find($id);

        if (!$media) {
            return response()->json([
                'success' => false,
                'message' => "Media dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        if ($media->thumbnail_path && Storage::disk('public')->exists($media->thumbnail_path)) {
            Storage::disk('public')->delete($media->thumbnail_path);
        }

        $media->delete();

        return response()->json([
            'success' => true,
            'message' => "Media '{$media->title}' berhasil dihapus dari library.",
        ], 200);
    }
}
```

---

## TAHAP 6: Routing API — Public, Protected, & Creator Studio (Nilai: 10% + 10%)

### 6.1 Perbarui `routes/api.php`
Buka `routes/api.php` dan ganti seluruh isinya dengan struktur route group yang terpisah jelas antara **Public Routes**, **Protected Routes (`auth:api`)**, dan **Creator Studio (`auth:api` + `role:creator`)**:

```php
<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\UserCollectionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| FlipPlay REST API Routes - Modul 5
|--------------------------------------------------------------------------
*/

// =========================================================================
// 1. AUTENTIKASI (/api/auth/*)
// =========================================================================
Route::prefix('auth')->group(function () {
    // Public Auth Routes
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    // Protected Auth Routes (Wajib membawa JWT Bearer Token)
    Route::middleware('auth:api')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

// =========================================================================
// 2. PUBLIC ROUTES (Bisa diakses tanpa login)
// =========================================================================
Route::apiResource('media', MediaController::class)->only(['index', 'show']);

// =========================================================================
// 3. PROTECTED ROUTES (Wajib login: berlaku untuk role 'user' dan 'creator')
// =========================================================================
Route::middleware('auth:api')->group(function () {

    // 3a. Koleksi Pengguna (Custom Action dari Modul 4, kini terlindungi auth:api)
    Route::prefix('users/{user}/collection')->group(function () {
        Route::get('/', [UserCollectionController::class, 'index'])->name('users.collection.index');
        Route::post('/', [UserCollectionController::class, 'store'])->name('users.collection.store');
        Route::delete('/{media}', [UserCollectionController::class, 'destroy'])->name('users.collection.destroy');
    });

    // 3b. CREATOR STUDIO (Hanya untuk role 'creator' -> CRUD konten lengkap)
    // Urutan middleware WAJIB: auth:api terlebih dahulu, baru role:creator
    Route::middleware('role:creator')->prefix('creator')->group(function () {
        Route::apiResource('media', MediaController::class)->names('creator.media');
    });
});
```

### 6.2 (Opsional/Bonus) Publish Konfigurasi CORS
Sesuai materi Bab 5, Anda bisa mem-publish konfigurasi CORS agar siap jika suatu saat dihubungkan ke frontend (React/Vue):
```powershell
php artisan config:publish cors
```
File `config/cors.php` akan otomatis terbuat dengan setting default `paths => ['api/*']` dan `supports_credentials => false` (sudah cocok untuk JWT).

### 6.3 Verifikasi Route & Cache Konfigurasi
Jalankan dua perintah berikut untuk memastikan tidak ada cache lama dan seluruh route terdaftar dengan benar:

```powershell
php artisan config:clear
php artisan route:list --path=api
```

Pastikan output menampilkan 14 route berikut:
* `POST      api/auth/register`
* `POST      api/auth/login`
* `GET|HEAD  api/auth/me` *(middleware: `auth:api`)*
* `POST      api/auth/logout` *(middleware: `auth:api`)*
* `GET|HEAD  api/media` *(public)*
* `GET|HEAD  api/media/{medium}` *(public)*
* `GET|HEAD  api/users/{user}/collection` *(middleware: `auth:api`)*
* `POST      api/users/{user}/collection` *(middleware: `auth:api`)*
* `DELETE    api/users/{user}/collection/{media}` *(middleware: `auth:api`)*
* `GET|HEAD  api/creator/media` *(middleware: `auth:api`, `role:creator`)*
* `POST      api/creator/media` *(middleware: `auth:api`, `role:creator`)*
* `GET|HEAD  api/creator/media/{medium}` *(middleware: `auth:api`, `role:creator`)*
* `PUT|PATCH api/creator/media/{medium}` *(middleware: `auth:api`, `role:creator`)*
* `DELETE    api/creator/media/{medium}` *(middleware: `auth:api`, `role:creator`)*

---

## TAHAP 7: Pengujian Lengkap di Postman (Nilai: 5%)

### 7.1 Persiapan Sebelum Tes (Jalankan Setiap Kali Mau Mulai Ulang!)
1. Reset database, seeder, & file upload latihan:
   ```powershell
   php artisan demo:reset
   ```
2. Jalankan server Laravel (biarkan terminal ini tetap terbuka):
   ```powershell
   php artisan serve
   ```
   *(Base URL: `http://127.0.0.1:8000`)*
3. Siapkan **2 file contoh di komputer Anda** untuk tes file upload:
   * 1 file gambar valid (`.jpg` / `.png` / `.webp`, ukuran `< 2 MB`), misal `solo-leveling.jpg`
   * 1 file gambar kedua (`.jpg` / `.png`) untuk tes update ganti thumbnail, misal `solo-leveling-v2.png`
   * 1 file **bukan gambar** (misal `.pdf` / `.txt`) untuk menguji validasi gagal `422`

### 7.2 Struktur Folder Postman yang Disarankan (Rapi Saat Demo!)
Buat satu Collection bernama **`FlipPlay API - Modul 5`** dengan 4 Folder di dalamnya:
1. **`01. PUBLIC`** — Request yang tidak membutuhkan token (`No Auth`)
2. **`02. AUTH`** — Register, Login User, Login Creator, Me, Logout
3. **`03. USER (Protected & RBAC Test)`** — Set Authorization folder ke **Bearer Token** menggunakan `{{user_token}}` (lalu request di dalamnya set **Inherit auth from parent**)
4. **`04. CREATOR STUDIO`** — Set Authorization folder ke **Bearer Token** menggunakan `{{creator_token}}` (lalu request di dalamnya set **Inherit auth from parent**)

> [!TIP]
> **Trik Pro Auto-Save Token di Postman (Biar Tidak Capek Copy-Paste Setelah `demo:reset`!):**
> 1. Klik nama Collection **`FlipPlay API - Modul 5`** ➔ buka tab **Variables**, tambahkan 3 variabel:
>    * `base_url` = `http://127.0.0.1:8000`
>    * `user_token` = *(biarkan kosong)*
>    * `creator_token` = *(biarkan kosong)*
> 2. Di request **Login User** (`POST {{base_url}}/api/auth/login`), buka tab **Scripts** ➔ **Post-response**, lalu tempel 2 baris ini:
>    ```javascript
>    const res = pm.response.json();
>    if (res.token) pm.collectionVariables.set("user_token", res.token);
>    ```
> 3. Di request **Login Creator** (`POST {{base_url}}/api/auth/login`), buka tab **Scripts** ➔ **Post-response**, lalu tempel 2 baris ini:
>    ```javascript
>    const res = pm.response.json();
>    if (res.token) pm.collectionVariables.set("creator_token", res.token);
>    ```
> **Hasilnya:** Setiap kali Anda habis menjalankan `php artisan demo:reset`, cukup klik **Send** pada `Login User` dan `Login Creator` ➔ seluruh folder langsung otomatis menggunakan token baru!

---

### 7.3 Matriks Pengujian Lengkap (23 Skenario Terurut: Happy Path & Failure Path)

> [!IMPORTANT]
> **Catatan Penting Update File Upload (`PATCH`) di Postman (Skenario #19):**
> PHP secara bawaan **tidak mem-parsing file `multipart/form-data`** pada method `PUT` atau `PATCH` murni.
> Jadi untuk **mengupdate data + mengganti file gambar** di Postman:
> * Gunakan method **`POST`** ke `/api/creator/media/5`
> * Pilih Body ➔ **`form-data`**
> * Tambahkan key `_method` (Type: `Text`) dengan value `PATCH` *(Laravel Method Spoofing)*
> * Tambahkan field lain yang ingin diubah (misal `score` dan `thumbnail` bertipe `File`).
> * Jika hanya mengupdate teks tanpa file, boleh langsung pakai `PATCH` dengan Body `raw -> JSON`.

#### A. Pengujian Public Route & Autentikasi JWT

| No | Skenario | Method | URL | Auth | Body | Expected Status & Cek Hasil |
|:-:|:---|:---:|:---|:---:|:---|:---|
| 1 | Public: Get All Media | `GET` | `{{base_url}}/api/media` | No Auth | *(None)* | **200 OK** — Mengembalikan 4 media awal dari seeder |
| 2 | Public: Get Media Detail | `GET` | `{{base_url}}/api/media/1` | No Auth | *(None)* | **200 OK** — Detail Frieren beserta `collected_by_users` |
| 3 | Protected tanpa Token (`me`) | `GET` | `{{base_url}}/api/auth/me` | No Auth | *(None)* | **401 Unauthorized** — `{"message": "Unauthenticated."}` |
| 4 | Protected tanpa Token (`collection`) | `GET` | `{{base_url}}/api/users/1/collection` | No Auth | *(None)* | **401 Unauthorized** — Terbukti dilindungi `auth:api` |
| 5 | Protected tanpa Token (`creator`) | `GET` | `{{base_url}}/api/creator/media` | No Auth | *(None)* | **401 Unauthorized** — Ditolak di middleware `auth:api` |
| 6 | Register Sukses + Tes Suntik Role | `POST` | `{{base_url}}/api/auth/register` | No Auth | JSON: `{"name":"Budi","email":"budi@example.com","password":"password123","role":"creator"}` | **201 Created** — **Cek respons:** `"role"` wajib tetap **`"user"`** (bukan `"creator"`!) |
| 7 | Register Gagal (Email Duplikat / Validasi) | `POST` | `{{base_url}}/api/auth/register` | No Auth | JSON: `{"name":"","email":"budi@example.com","password":"123"}` | **422 Unprocessable Content** — Error validasi JSON |
| 8 | Login Gagal (Password Salah) | `POST` | `{{base_url}}/api/auth/login` | No Auth | JSON: `{"email":"naufal@example.com","password":"salah"}` | **401 Unauthorized** — `Invalid email or password` |
| 9 | Login Role `user` (Naufal) | `POST` | `{{base_url}}/api/auth/login` | No Auth | JSON: `{"email":"naufal@example.com","password":"password123"}` | **200 OK** — Dapat `token` (tersimpan di `{{user_token}}`), `user.role = "user"` |
| 10 | Get Profile (`me`) dengan Token User | `GET` | `{{base_url}}/api/auth/me` | Bearer `{{user_token}}` | *(None)* | **200 OK** — Menampilkan data user `Naufal` (`role: "user"`) |

#### B. Pengujian Protected Route & Penolakan RBAC (Role `user`)

| No | Skenario | Method | URL | Auth | Body | Expected Status & Cek Hasil |
|:-:|:---|:---:|:---|:---:|:---|:---|
| 11 | User: Get Collection | `GET` | `{{base_url}}/api/users/1/collection` | Bearer `{{user_token}}` | *(None)* | **200 OK** — Menampilkan 2 koleksi awal Naufal |
| 12 | User: Tambah Media ke Collection | `POST` | `{{base_url}}/api/users/1/collection` | Bearer `{{user_token}}` | JSON: `{"media_id": 3}` | **201 Created** — Jujutsu Kaisen masuk koleksi |
| 13 | User: Hapus Media dari Collection | `DELETE` | `{{base_url}}/api/users/1/collection/3` | Bearer `{{user_token}}` | *(None)* | **200 OK** — Jujutsu Kaisen dihapus dari koleksi |
| 14 | **RBAC Test:** User Akses `GET` Creator Studio | `GET` | `{{base_url}}/api/creator/media` | Bearer `{{user_token}}` | *(None)* | **403 Forbidden** — Ditolak middleware `CheckRole` |
| 15 | **RBAC Test:** User Akses `POST` Creator Studio | `POST` | `{{base_url}}/api/creator/media` | Bearer `{{user_token}}` | JSON: `{"title":"Test","genre":"Action","status":"Ongoing","episodes":12,"score":8.0}` | **403 Forbidden** — Role `user` dilarang membuat konten |
| 16 | **RBAC Test:** User Akses `DELETE` Creator Studio | `DELETE` | `{{base_url}}/api/creator/media/4` | Bearer `{{user_token}}` | *(None)* | **403 Forbidden** — Role `user` dilarang menghapus konten |

#### C. Pengujian Creator Studio (CRUD & File Upload dengan Role `creator`)

| No | Skenario | Method | URL | Auth | Body | Expected Status & Cek Hasil |
|:-:|:---|:---:|:---|:---:|:---|:---|
| 17 | Login Role `creator` | `POST` | `{{base_url}}/api/auth/login` | No Auth | JSON: `{"email":"creator@flipplay.com","password":"password123"}` | **200 OK** — Dapat `token` (tersimpan di `{{creator_token}}`), `user.role = "creator"` |
| 18 | Creator: Get All Media di Studio | `GET` | `{{base_url}}/api/creator/media` | Bearer `{{creator_token}}` | *(None)* | **200 OK** — Berhasil mengakses daftar konten studio |
| 19 | Creator: Create Media + **Upload Thumbnail** | `POST` | `{{base_url}}/api/creator/media` | Bearer `{{creator_token}}` | **form-data:**<br>• `title` (Text): `Solo Leveling`<br>• `type` (Text): `Anime`<br>• `genre` (Text): `Action, Fantasy`<br>• `status` (Text): `Ongoing`<br>• `episodes` (Text): `12`<br>• `score` (Text): `8.7`<br>• `thumbnail` (File): *pilih file `.jpg`/`.png`* | **201 Created** — Mengembalikan `id: 5`, `thumbnail_path`, dan `thumbnail_url`. **Klik / buka `thumbnail_url` di browser** untuk memastikan gambar tampil! |
| 20 | Creator: Upload Gagal (File Bukan Gambar) | `POST` | `{{base_url}}/api/creator/media` | Bearer `{{creator_token}}` | **form-data:** sama seperti #19 (ganti `title` jadi `Bleach`), tapi `thumbnail` diisi file `.pdf` / `.txt` | **422 Unprocessable Content** — Validasi `thumbnail.image` / `mimes` menolak file |
| 21 | Creator: Update Media + **Ganti Thumbnail** | `POST` | `{{base_url}}/api/creator/media/5` | Bearer `{{creator_token}}` | **form-data:**<br>• `_method` (Text): `PATCH`<br>• `score` (Text): `9.2`<br>• `status` (Text): `Finished`<br>• `thumbnail` (File): *pilih gambar kedua* | **200 OK** — Data terupdate, `thumbnail_url` berubah ke gambar baru, file lama otomatis terhapus di `storage/app/public/thumbnails/`! |
| 22 | Creator: Delete Media | `DELETE` | `{{base_url}}/api/creator/media/5` | Bearer `{{creator_token}}` | *(None)* | **200 OK** — Data ID 5 terhapus dari DB & file gambarnya ikut terhapus dari storage |

#### D. Pengujian Logout & JWT Blacklist

| No | Skenario | Method | URL | Auth | Body | Expected Status & Cek Hasil |
|:-:|:---|:---:|:---|:---:|:---|:---|
| 23 | Logout (`user`) | `POST` | `{{base_url}}/api/auth/logout` | Bearer `{{user_token}}` | *(None)* | **200 OK** — `{"success": true, "message": "Successfully logged out"}` |
| 24 | **Blacklist Test:** Pakai Ulang Token yang Sudah Logout | `GET` | `{{base_url}}/api/auth/me` | Bearer `{{user_token}}` *(token lama yang sama!)* | *(None)* | **401 Unauthorized** — Token sudah masuk blacklist dan ditolak! |

---

## 🔄 8. Prosedur Reset Cepat Sebelum Demo Hari Senin

Setiap selesai latihan atau tepat sebelum giliran demo Anda di hari Senin, jalankan urutan 3 langkah ini:

1. **Reset bersih database, seeder, JWT blacklist, & gambar latihan:**
   ```powershell
   php artisan demo:reset
   ```
   *(Atau versi manual standar Laravel: `php artisan migrate:fresh --seed`)*
2. **Pastikan symbolic link public storage aktif:**
   ```powershell
   php artisan storage:link
   ```
   *(Jika sudah pernah dibuat, Laravel akan memberi tahu bahwa link sudah ada — aman.)*
3. **Jalankan server:**
   ```powershell
   php artisan serve
   ```
4. **Siap demo di Postman** dari Skenario #1 sampai #24 dengan hasil 100% mulus!

---

## 🎯 9. Bank Soal & Jawaban Ideal Pemahaman Demo (Bobot: 30%)

Pelajari 10 pertanyaan yang paling sering ditanyakan asisten/dosen saat demo Modul 5:

1. **Apa perbedaan Autentikasi dan Otorisasi?**
   * **Autentikasi** menjawab *"Siapa pengguna ini?"* — proses memverifikasi identitas menggunakan kredensial (email & password) lalu menghasilkan token JWT.
   * **Otorisasi** menjawab *"Apa yang boleh dilakukan pengguna ini?"* — proses memeriksa hak akses (role `user` vs `creator`) terhadap suatu endpoint.

2. **Apa perbedaan Session-based vs Token-based (JWT) Authentication?**
   * **Session-based** bersifat *stateful*: server menyimpan data sesi di server/database dan client mengirim `Session ID` via cookie.
   * **JWT (Token-based)** bersifat *stateless*: setelah login, server mengeluarkan token bertanda tangan digital yang berisi 3 bagian (**Header**, **Payload**, **Signature**). Client mengirimkannya di header `Authorization: Bearer <token>` pada setiap request.

3. **Apa perbedaan HTTP Status `401 Unauthorized` dan `403 Forbidden`?**
   * **`401 Unauthorized`**: Ditolak oleh middleware `auth:api` karena belum login, token tidak dikirim, token tidak valid, kedaluwarsa, atau sudah di-logout (blacklist).
   * **`403 Forbidden`**: Sudah login (token valid), tetapi ditolak oleh middleware `role` (`CheckRole`) karena role pengguna tidak berhak mengakses endpoint tersebut (contoh: `user` mengakses `/api/creator/media`).

4. **Kenapa kolom `role` tidak boleh dimasukkan ke `$fillable` pada Model `User`?**
   * Untuk mencegah celah keamanan **Mass Assignment / Privilege Escalation**. Jika `role` ada di `$fillable` dan dibaca dari request register, siapa pun bisa mengirim `"role": "creator"` saat mendaftar dan langsung mendapat akses Creator Studio. Karena itu, register otomatis memakai default database `'user'`, sementara akun `creator` hanya dibuat oleh developer melalui `CreatorSeeder`.

5. **Kenapa urutan middleware di `routes/api.php` wajib `auth:api` dulu baru `role:creator`?**
   * Karena middleware dijalankan berurutan. `auth:api` bertugas memverifikasi token JWT dan mengenali identitas pengguna (`auth('api')->user()`). Jika `role:creator` dijalankan lebih dulu, `auth('api')->user()` belum dikenali (bernilai `null`), sehingga pengecekan role gagal/error.

6. **Bagaimana token JWT yang sudah di-logout bisa ditolak padahal JWT bersifat stateless?**
   * Melalui mekanisme **Token Blacklist** yang disediakan package `php-open-source-saver/jwt-auth`. Saat `auth('api')->logout()` dipanggil, ID token (`jti`) disimpan ke Laravel Cache (`CACHE_STORE=database` pada tabel `cache`). Setiap request berikutnya yang melewati `auth:api` akan dicek: validasi signature, masa berlaku (`exp`), dan apakah token ada di blacklist.

7. **Apa perbedaan disk `local` vs `public` di Laravel, dan apa fungsi `php artisan storage:link`?**
   * Disk **`local`** (`storage/app/private`) bersifat internal dan tidak bisa diakses lewat URL browser.
   * Disk **`public`** (`storage/app/public`) ditujukan untuk file yang boleh diakses publik (seperti thumbnail).
   * Perintah `php artisan storage:link` membuat **symbolic link (shortcut)** dari `public/storage` menuju `storage/app/public`, sehingga file di `storage/app/public/thumbnails/abc.jpg` dapat diakses di browser melalui `http://127.0.0.1:8000/storage/thumbnails/abc.jpg`.

8. **Mengapa file upload wajib divalidasi tipe (`image`, `mimes`) dan ukuran (`max`)?**
   * Untuk mencegah pengguna mengunggah file berbahaya (seperti skrip `.php`/malware) ke direktori publik yang bisa diakses via URL, serta mencegah server kehabisan kapasitas penyimpanan akibat file berukuran sangat besar.

9. **Kenapa saat update konten disertai upload gambar di Postman harus memakai `POST` + `_method=PATCH`?**
   * Karena keterbatasan bawaan PHP yang hanya mem-parsing body `multipart/form-data` pada request `POST`. Laravel menyediakan fitur **Method Spoofing** melalui field `_method=PATCH` agar request tetap diarahkan ke route `PATCH /api/creator/media/{id}` sambil tetap bisa membaca file upload.

10. **Apa itu CORS dan mengapa pada API berbasis JWT nilai `supports_credentials` cukup `false`?**
    * **CORS (Cross-Origin Resource Sharing)** adalah mekanisme keamanan browser yang mengatur apakah frontend dari origin berbeda (misal React di `http://localhost:5173`) boleh memanggil backend API (`http://127.0.0.1:8000`).
    * `supports_credentials` hanya dibutuhkan untuk kredensial otomatis browser seperti cookie session. Pada JWT, token dikirim secara eksplisit oleh kode frontend melalui header `Authorization: Bearer <token>`, sehingga `supports_credentials` cukup `false`.

---
*Selamat berlatih dan semoga sukses saat Demo Modul 5 hari Senin!*
