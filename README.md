<div align="center">

# ▶ FlipPlay REST API

**Backend REST API untuk Platform Katalog Media Digital & Creator Studio**

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![JWT](https://img.shields.io/badge/Auth-JWT%20Bearer-E85D26?style=flat-square&logo=jsonwebtokens&logoColor=white)
![Database](https://img.shields.io/badge/Database-MySQL%20%2F%20PostgreSQL-4479A1?style=flat-square&logo=postgresql&logoColor=white)
![Docker](https://img.shields.io/badge/Deploy-Skalo%20Docker-2496ED?style=flat-square&logo=docker&logoColor=white)
![Status](https://img.shields.io/badge/Live-Online-22C55E?style=flat-square)

*Dibangun dengan Laravel 12 — dilengkapi Autentikasi JWT + Token Blacklist, Otorisasi Berbasis Role (RBAC), Creator Studio CRUD, Koleksi Pengguna, File Upload Thumbnail, dan Konfigurasi CORS.*

**[🌐 Live API Endpoint](https://flipplay-api.cgk.apps.skalo.cloud/api/media)** • **[▶ Live Web App](https://front.studenthub.my.id)** • **[💻 Frontend Repository](https://github.com/NaufalArkaan/flipplay-frontend)**

</div>

---

## Live Deployment

| Layanan | Platform | URL |
| :--- | :--- | :--- |
| **Backend REST API** | Skalo Cloud (Docker + PostgreSQL, Region Jakarta) | `https://flipplay-api.cgk.apps.skalo.cloud/api` |
| **Sample Public Endpoint** | `GET /api/media` | [https://flipplay-api.cgk.apps.skalo.cloud/api/media](https://flipplay-api.cgk.apps.skalo.cloud/api/media) |
| **Frontend Web App** | Vercel (Custom Domain) | [https://front.studenthub.my.id](https://front.studenthub.my.id) |

---

## Ringkasan Proyek

**FlipPlay API** merupakan layanan backend untuk aplikasi **FlipPlay** yang memisahkan secara tegas antara **Public Routes**, **Protected Routes (`auth:api`)**, dan **Creator Studio (`auth:api` + `role:creator`)**.

### Fitur Utama

- **Autentikasi Stateless JWT** (`register`, `login`, `me`, `logout`) menggunakan `php-open-source-saver/jwt-auth` dengan mekanisme **Token Blacklist** berbasis cache database saat logout.
- **Role-Based Access Control (RBAC)** dengan dua role (`user` & `creator`), proteksi *mass-assignment* (kolom `role` tidak dimasukkan ke `$fillable`), serta middleware kustom `CheckRole` yang mengembalikan `403 Forbidden`.
- **Creator Studio CRUD & File Upload** — endpoint khusus `creator` untuk membuat, memperbarui (mendukung *method spoofing* `_method=PATCH`), dan menghapus konten media beserta gambar cover (`jpg`, `jpeg`, `png`, `webp`, maks. 2 MB) pada disk `public`.
- **Katalog & Koleksi Pengguna** — pencarian media berbasis judul (`?title=`), *eager loading* relasi kolektor, dan manajemen koleksi pribadi (*Many-to-Many*).
- **Standar Response JSON & Validasi 422** — seluruh error validasi Form Request, autentikasi `401`, otorisasi `403`, dan `404` selalu dikembalikan dalam format JSON yang konsisten.

---

## Arsitektur Request

```mermaid
flowchart LR
    Client["Client (Frontend / Postman)"] --> CORS["CORS Middleware<br/>config/cors.php"]
    CORS --> Routes{"routes/api.php"}

    Routes -->|Public| Pub["POST /auth/register & /auth/login<br/>GET /media & /media/{id}"]
    Routes -->|Protected| Auth["Middleware: auth:api<br/>Validasi JWT & Blacklist"]

    Auth -->|Gagal| E401["401 Unauthorized"]
    Auth -->|Lolos| UserEP["GET /auth/me • POST /auth/logout<br/>/users/{user}/collection"]
    Auth -->|Creator Studio| Role["Middleware: role:creator<br/>CheckRole"]

    Role -->|Role != creator| E403["403 Forbidden"]
    Role -->|Role == creator| Studio["CRUD /creator/media<br/>+ Upload Thumbnail"]

    Studio <--> DB[("Database")]
    Studio <--> Disk["Public Storage<br/>public/storage/thumbnails"]
```

---

## Teknologi yang Digunakan

| Komponen | Teknologi / Package |
| :--- | :--- |
| **Framework** | Laravel 12 (PHP 8.2+) |
| **Autentikasi** | `php-open-source-saver/jwt-auth` (HS256 + Blacklist via `CACHE_STORE=database`) |
| **Database** | MySQL (Lokal) / PostgreSQL (Cloud) |
| **File Storage** | Laravel Public Disk (`storage/app/public/thumbnails` via `public/storage` symlink) |
| **API Security** | CORS (`config/cors.php`), FormRequest Validation, Eloquent Mass-Assignment Guard |
| **Pengujian** | Postman Collection (`FlipPlay_API_Modul5.postman_collection.json`) |

---

## Struktur Folder

```text
flipplay-api/
├── app/
│   ├── Http/
│   │   ├── Controllers/Api/
│   │   │   ├── AuthController.php             # Register, Login, Me, Logout
│   │   │   ├── MediaController.php            # Katalog publik & Creator Studio CRUD + Upload
│   │   │   └── UserCollectionController.php   # Kelola koleksi media per pengguna
│   │   ├── Middleware/
│   │   │   └── CheckRole.php                  # Middleware RBAC (role:creator)
│   │   ├── Requests/                          # Validasi 422 (Register, Login, Store/UpdateMedia)
│   │   └── Resources/                         # MediaResource (thumbnail_url) & UserResource
│   └── Models/                                # User (JWTSubject) & Media (BelongsToMany)
├── bootstrap/app.php                          # Registrasi alias middleware 'role' & JSON exception
├── config/
│   ├── auth.php                               # Guard 'api' dengan driver 'jwt'
│   ├── cors.php                               # Allowed origins untuk frontend
│   └── jwt.php                                # Konfigurasi TTL & blacklist JWT
├── database/
│   ├── migrations/                            # Skema users, media, media_user, role, thumbnail_path
│   └── seeders/                               # DatabaseSeeder & CreatorSeeder
├── routes/
│   ├── api.php                                # Definisi 14 endpoint REST API
│   └── console.php                            # Custom command: php artisan demo:reset
├── Dockerfile                                 # Image PHP 8.3 + Apache + pdo_pgsql + pdo_mysql + gd
├── docker-entrypoint.sh                       # Auto-migrate, conditional seeder, & storage:link
├── .dockerignore                              # Pengecualian file sensitif & cache saat build Docker
├── .env.example                               # Template variabel environment (tanpa kredensial)
└── FlipPlay_API_Modul5.postman_collection.json
```

---

## Instalasi & Menjalankan Lokal

### Prasyarat
- PHP `>= 8.2`, Composer, dan MySQL (`flipplay_db`)

### Langkah Instalasi

```powershell
# 1. Masuk ke folder backend
cd flipplay-api

# 2. Install seluruh dependency PHP
composer install

# 3. Salin template environment & sesuaikan konfigurasi database di .env
copy .env.example .env

# 4. Generate application key & JWT secret key
php artisan key:generate
php artisan jwt:secret

# 5. Jalankan migrasi & seeder akun + media awal
php artisan migrate --seed

# 6. Buat symbolic link agar file thumbnail dapat diakses lewat URL publik
php artisan storage:link

# 7. Bersihkan cache config & jalankan server development
php artisan config:clear
php artisan serve
```

Server berjalan di **`http://127.0.0.1:8000`** dengan Base URL API **`http://127.0.0.1:8000/api`**.

> **Reset Cepat untuk Latihan / Demo:**
> Project ini dilengkapi perintah custom untuk membersihkan file thumbnail bekas latihan, mereset tabel database + cache blacklist JWT, dan menjalankan seeder ulang sekaligus:
> ```powershell
> php artisan demo:reset
> ```

---

## Akun Demo (Hasil Seeder)

| Role | Nama | Email | Password | Akses |
| :--- | :--- | :--- | :--- | :--- |
| **`user`** | Naufal | `naufal@example.com` | `password123` | Katalog publik, profil (`/auth/me`), kelola Koleksi Saya |
| **`user`** | OtakuUser | `otaku@example.com` | `password123` | Katalog publik, profil (`/auth/me`), kelola Koleksi Saya |
| **`creator`** | Creator FlipPlay | `creator@flipplay.com` | `password123` | Semua akses `user` + **Creator Studio** (CRUD Media & Upload Cover) |

---

## Dokumentasi Endpoint API

**Base URL Lokal:** `http://127.0.0.1:8000/api`  
**Base URL Production:** `https://flipplay-api.cgk.apps.skalo.cloud/api`  
**Header Default:** `Accept: application/json`  
**Header Protected:** `Authorization: Bearer <token>`

### 1. Autentikasi (`/api/auth`)

| Method | Endpoint | Auth | Role | Deskripsi |
| :--- | :--- | :---: | :---: | :--- |
| `POST` | `/api/auth/register` | Tidak | Public | Mendaftarkan akun baru (role otomatis `user`) |
| `POST` | `/api/auth/login` | Tidak | Public | Verifikasi kredensial & mengembalikan JWT Bearer token |
| `GET` | `/api/auth/me` | Ya (Bearer) | `user`, `creator` | Mengambil profil pengguna yang sedang aktif |
| `POST` | `/api/auth/logout` | Ya (Bearer) | `user`, `creator` | Mengakhiri sesi & memasukkan token ke blacklist |

### 2. Katalog Publik (`/api/media`)

| Method | Endpoint | Auth | Role | Deskripsi |
| :--- | :--- | :---: | :---: | :--- |
| `GET` | `/api/media` | Tidak | Public | Menampilkan daftar media (mendukung pencarian `?title=...`) |
| `GET` | `/api/media/{id}` | Tidak | Public | Menampilkan detail media beserta daftar pengguna kolektor |

### 3. Koleksi Pengguna (`/api/users/{user}/collection`)

| Method | Endpoint | Auth | Role | Deskripsi |
| :--- | :--- | :---: | :---: | :--- |
| `GET` | `/api/users/{user}/collection` | Ya (Bearer) | `user`, `creator` | Menampilkan daftar koleksi media milik pengguna |
| `POST` | `/api/users/{user}/collection` | Ya (Bearer) | `user`, `creator` | Menambahkan media (`media_id`) ke koleksi pengguna |
| `DELETE` | `/api/users/{user}/collection/{media}` | Ya (Bearer) | `user`, `creator` | Menghapus media dari koleksi pengguna |

### 4. Creator Studio (`/api/creator/media`)

| Method | Endpoint | Auth | Role | Deskripsi |
| :--- | :--- | :---: | :---: | :--- |
| `GET` | `/api/creator/media` | Ya (Bearer) | `creator` | Menampilkan daftar konten untuk dashboard Creator Studio |
| `GET` | `/api/creator/media/{id}` | Ya (Bearer) | `creator` | Menampilkan detail satu konten di Creator Studio |
| `POST` | `/api/creator/media` | Ya (Bearer) | `creator` | Menambah konten baru + upload `thumbnail` (`multipart/form-data`) |
| `PATCH` | `/api/creator/media/{id}` | Ya (Bearer) | `creator` | Mengubah data/cover media *(kirim via `POST` + `_method=PATCH` jika disertai file)* |
| `DELETE` | `/api/creator/media/{id}` | Ya (Bearer) | `creator` | Menghapus konten beserta file thumbnail di storage |

<details>
<summary><strong>Lihat Contoh Request & Response JSON</strong></summary>

#### `POST /api/auth/login` (`200 OK`)
```json
{
  "success": true,
  "message": "Login successfully",
  "user": {
    "id": 3,
    "name": "Creator FlipPlay",
    "email": "creator@flipplay.com",
    "role": "creator",
    "created_at": "2026-12-19T08:00:00.000000Z"
  },
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
  "token_type": "bearer"
}
```

#### `POST /api/creator/media` (`201 Created` — `multipart/form-data`)
Field: `title`, `type`, `genre`, `status` (`Ongoing` | `Finished`), `episodes` (`>= 1`), `score` (`0`–`10`), `thumbnail` *(opsional: `jpg,jpeg,png,webp`, maks. 2 MB)*.
```json
{
  "success": true,
  "message": "Media berhasil ditambahkan ke library.",
  "data": {
    "id": 5,
    "title": "Solo Leveling",
    "type": "Anime",
    "genre": "Action, Fantasy",
    "status": "Ongoing",
    "episodes": 12,
    "score": 8.9,
    "thumbnail_path": "thumbnails/abc123.jpg",
    "thumbnail_url": "http://127.0.0.1:8000/storage/thumbnails/abc123.jpg"
  }
}
```

#### Contoh Error Validasi (`422 Unprocessable Content`)
```json
{
  "message": "Judul media wajib diisi.",
  "errors": {
    "title": ["Judul media wajib diisi."],
    "score": ["Skor harus berada pada rentang 0.0 sampai 10.0."]
  }
}
```

</details>

---

## Konfigurasi Penting

- **CORS (`config/cors.php`):** Mengizinkan origin frontend lokal (`http://127.0.0.1:5500`, `http://localhost:5500`, `http://localhost:5173`, dll.) dengan `supports_credentials => false` (sesuai pola JWT Bearer).
- **Environment (`.env.example`):** Gunakan `.env.example` sebagai acuan variabel wajib (`DB_*`, `APP_URL`, `CACHE_STORE=database`, `JWT_SECRET`, `JWT_ALGO`). Pastikan `.env` tidak pernah diunggah ke repository publik.
- **Postman Collection:** Import file [`FlipPlay_API_Modul5.postman_collection.json`](./FlipPlay_API_Modul5.postman_collection.json) ke Postman untuk pengujian otomatis *Happy Path* & *Failure Path* (`401`, `403`, `404`, `422`, dan blacklist logout).
