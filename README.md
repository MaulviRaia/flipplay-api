<div align="center">

# ▶️ FlipPlay Backend REST API

### Layanan Backend Katalog Media Digital, Koleksi Pribadi & Creator Studio berbasis Laravel + JWT

![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=flat-square&logo=php&logoColor=white)
![Auth](https://img.shields.io/badge/Auth-JWT%20Bearer%20Token-000000?style=flat-square&logo=jsonwebtokens&logoColor=white)
![Database](https://img.shields.io/badge/Database-MySQL-4479A1?style=flat-square&logo=mysql&logoColor=white)
![API](https://img.shields.io/badge/API-RESTful%20JSON-0096D6?style=flat-square)
![CORS](https://img.shields.io/badge/CORS-Enabled-22C55E?style=flat-square)
![Testing](https://img.shields.io/badge/Testing-Postman%20v2.1-FF6C37?style=flat-square&logo=postman&logoColor=white)

<br>

**Maulvinazir Achmad Indraraia** (`202410370110254`)  
Praktikum Pemrograman Web, Universitas Muhammadiyah Malang  
Frontend: [https://github.com/MaulviRaia/Flipplay-Frondend](https://github.com/MaulviRaia/Flipplay-Frondend)

<br>

[Arsitektur](#arsitektur) • [Roadmap](#roadmap) • [Fitur](#fitur) • [Codebase](#codebase) • [ERD](#erd) • [API Docs](#api-docs) • [Instalasi](#instalasi) • [Postman](#postman)

</div>

---

## Arsitektur

Backend FlipPlay dibangun sebagai layanan RESTful JSON API menggunakan **Laravel 12** yang terpisah dari sisi frontend ([Flipplay-Frondend](https://github.com/MaulviRaia/Flipplay-Frondend)). Autentikasi menggunakan **JWT Bearer Token** (`php-open-source-saver/jwt-auth`) pada guard `api`, dilengkapi middleware otorisasi berbasis role (`role:creator`) dan dukungan CORS untuk komunikasi lintas origin.

```mermaid
flowchart LR
    FE["Frontend\nFlipplay-Frondend"] -->|HTTP JSON / Multipart| CORS["CORS Middleware\nconfig/cors.php"]
    CORS --> ROUTES["API Routes\nroutes/api.php"]
    ROUTES -->|Publik| MEDIA_PUB["MediaController\nindex & show"]
    ROUTES -->|auth:api| JWT["JWT Guard\nBearer Token"]
    JWT --> AUTH["AuthController\nlogout & me"]
    JWT --> USER["UserController\nusers & collection"]
    JWT -->|role:creator| STUDIO["MediaController\nCreator Studio CRUD"]
    MEDIA_PUB & USER & STUDIO --> REQ["Form Request\n& API Resource"]
    REQ --> MODEL["Eloquent Models\nUser & Media"]
    MODEL --> DB[("MySQL / SQLite")]
    STUDIO --> STORAGE[("Public Storage\nstorage/app/public/media")]
```

---

## Roadmap

Pengembangan backend dilakukan secara bertahap mengikuti rangkaian modul praktikum:

| Modul | Fokus Pengembangan | Status |
| --- | --- | --- |
| **Modul 4** | REST API CRUD media, relasi many-to-many `users` ↔ `media`, eager loading, search & pagination, Form Request validation, dan API Resource. | ✅ Selesai |
| **Modul 5** | Autentikasi JWT (`register`, `login`, `logout`, `me`), RBAC (`user` & `creator`), proteksi endpoint Creator Studio, upload/hapus thumbnail di public storage, dan Feature Testing (`ModuleFiveApiTest`). | ✅ Selesai |
| **Modul 6** | Konfigurasi CORS dinamis (`CORS_ALLOWED_ORIGINS`), integrasi penuh dengan repository frontend ([Flipplay-Frondend](https://github.com/MaulviRaia/Flipplay-Frondend)), dan Postman Collection v2.1. | ✅ Selesai |

---

## Fitur

- **Autentikasi JWT Stateless**: Registrasi, login, profil pengguna aktif (`me`), serta logout dengan pencabutan (blacklist) token menggunakan `php-open-source-saver/jwt-auth`.
- **Otorisasi Berbasis Role (RBAC)**: Role `user` ditetapkan otomatis saat registrasi melalui `POST /api/auth/register`. Akun `creator` hanya dibuat melalui seeder (`CreatorUserSeeder`) dan diverifikasi oleh `RoleMiddleware`.
- **Katalog Media Publik**: Endpoint katalog media (`GET /api/media` & `GET /api/media/{media}`) mendukung pencarian berdasarkan judul (`?search=`) dan pagination (`?page=`).
- **Koleksi Pribadi Pengguna**: Pengguna dapat melihat, menambahkan (`POST`), dan menghapus (`DELETE`) media dari koleksinya sendiri dengan validasi kepemilikan akun (`403 Forbidden` jika mengakses akun lain) dan pencegahan duplikasi (`409 Conflict`).
- **Creator Studio (CRUD)**: Pengelolaan penuh katalog media khusus role `creator` pada prefix `/api/creator/studio/media`.
- **Upload Thumbnail & Cleanup Otomatis**: Mendukung upload gambar (`jpg`, `jpeg`, `png`, `webp`, maks. 2 MB) ke disk `public/media`. Saat thumbnail diperbarui atau media dihapus, file lama ikut dibersihkan dari storage.
- **Validasi & Format Response Konsisten**: Pesan validasi berbahasa Indonesia melalui Form Request (`LoginRequest`, `RegisterRequest`, `StoreMediaRequest`) dan serialisasi JSON terstruktur melalui API Resource (`MediaResource`, `UserResource`).
- **Eager Loading**: Relasi `users` dan `media` dimuat dengan `with()` / `load()` untuk menghindari masalah N+1 query.
- **CORS Ready**: Mendukung konfigurasi origin melalui variabel environment `CORS_ALLOWED_ORIGINS` (default mencakup `localhost:5500`, `5501`, dan `5173`).

---

## Codebase

Struktur direktori utama pada project `flipplay-api`:

```text
flipplay-api/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php        # register, login, logout, me (JWT)
│   │   │   ├── MediaController.php       # katalog publik & CRUD Creator Studio + upload
│   │   │   └── UserController.php        # daftar/detail user & manajemen koleksi
│   │   ├── Middleware/
│   │   │   └── RoleMiddleware.php        # otorisasi berbasis role (RBAC)
│   │   ├── Requests/
│   │   │   ├── LoginRequest.php          # validasi login
│   │   │   ├── RegisterRequest.php       # validasi registrasi
│   │   │   └── StoreMediaRequest.php     # validasi tambah/ubah media & upload gambar
│   │   └── Resources/
│   │       ├── MediaResource.php         # transformasi JSON media + image_url
│   │       └── UserResource.php          # transformasi JSON user + collection
│   └── Models/
│       ├── Media.php                     # model tabel media & relasi users()
│       └── User.php                      # model JWTSubject & relasi media()
├── bootstrap/app.php                     # registrasi routing & alias middleware 'role'
├── config/
│   ├── auth.php                          # konfigurasi guard 'api' (driver jwt)
│   ├── cors.php                          # konfigurasi CORS berbasis env
│   └── jwt.php                           # konfigurasi JWT TTL & algoritma
├── database/
│   ├── factories/UserFactory.php         # factory user (default password: 'password')
│   ├── migrations/                       # skema users, media, media_user, role, image_path
│   └── seeders/
│       ├── CreatorUserSeeder.php         # seeder akun creator
│       └── DatabaseSeeder.php            # seeder akun demo & data awal media
├── postman/
│   ├── FlipPlay-Modul-5.postman_collection.json
│   └── FlipPlay-Modul-6.postman_collection.json
├── routes/api.php                        # seluruh definisi endpoint REST API
├── tests/Feature/ModuleFiveApiTest.php   # pengujian otomatis auth, role, koleksi, upload
└── API.md                                # dokumentasi detail endpoint API
```

---

## ERD

Relasi utama antar tabel menggunakan hubungan *many-to-many* antara `users` dan `media` melalui tabel pivot `media_user` dengan *unique constraint* pada pasangan `(media_id, user_id)` serta `ON DELETE CASCADE`.

```mermaid
erDiagram
    USERS {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at "nullable"
        string password
        string role "default: user"
        string remember_token "nullable"
        timestamp created_at
        timestamp updated_at
    }

    MEDIA {
        bigint id PK
        string title UK
        string type "contoh: Anime, Manhwa"
        string genre
        smallint count "nullable (eps/chapter)"
        smallint year "nullable"
        text synopsis "nullable"
        string image_path "nullable"
        timestamp created_at
        timestamp updated_at
    }

    MEDIA_USER {
        bigint id PK
        bigint media_id FK "unique w/ user_id"
        bigint user_id FK "unique w/ media_id"
        timestamp created_at
        timestamp updated_at
    }

    USERS ||--o{ MEDIA_USER : "memiliki koleksi"
    MEDIA ||--o{ MEDIA_USER : "tersimpan dalam"
```

---

## API Docs

Dokumentasi format JSON dan contoh respons lengkap tersedia di [API.md](./API.md).

**Base URL lokal:**
- Laragon: `http://flipplay-api.test`
- Artisan Serve: `http://127.0.0.1:8000`

Endpoint yang membutuhkan autentikasi wajib menyertakan header:

```http
Authorization: Bearer <access_token>
Accept: application/json
```

### Daftar Endpoint

| Method | Endpoint | Auth | Role | Deskripsi |
| --- | --- | --- | --- | --- |
| `POST` | `/api/auth/register` | Tidak | Public | Registrasi akun baru (role otomatis `user`) dan mengembalikan token JWT. |
| `POST` | `/api/auth/login` | Tidak | Public | Login dan mengembalikan data user beserta `access_token` JWT. |
| `POST` | `/api/auth/logout` | Ya | `user`, `creator` | Logout dan mencabut (blacklist) token JWT aktif. |
| `GET` | `/api/auth/me` | Ya | `user`, `creator` | Mengambil profil pengguna yang sedang login. |
| `GET` | `/api/media` | Tidak | Public | Daftar katalog media (mendukung `?search=` dan `?page=`). |
| `GET` | `/api/media/{media}` | Tidak | Public | Detail satu media beserta `image_url`. |
| `GET` | `/api/users` | Ya | `user`, `creator` | Daftar pengguna dengan pagination. |
| `GET` | `/api/users/{user}` | Ya | `user`, `creator` | Detail satu pengguna beserta koleksi jika dimuat. |
| `GET` | `/api/users/{user}/collection` | Ya | Pemilik akun | Koleksi media milik user sendiri (`403` jika akses user lain). |
| `POST` | `/api/users/{user}/collection` | Ya | Pemilik akun | Tambah `media_id` ke koleksi sendiri (`409` jika duplikat). |
| `DELETE` | `/api/users/{user}/collection/{media}` | Ya | Pemilik akun | Hapus media dari koleksi sendiri (`404` jika belum ada). |
| `GET` | `/api/creator/studio/media` | Ya | `creator` | Daftar media di Creator Studio (mendukung `?search=` dan `?page=`). |
| `POST` | `/api/creator/studio/media` | Ya | `creator` | Tambah media baru (JSON atau `multipart/form-data` dengan field `image`). |
| `GET` | `/api/creator/studio/media/{media}` | Ya | `creator` | Detail media di Creator Studio. |
| `PATCH` | `/api/creator/studio/media/{media}` | Ya | `creator` | Update media. Jika menyertakan upload file, kirim via `POST` dengan `_method=PATCH`. |
| `DELETE` | `/api/creator/studio/media/{media}` | Ya | `creator` | Hapus media beserta file thumbnail di storage publik. |

### Aturan Upload Thumbnail (`image`)

- Field: `image` (opsional pada `POST` dan `PATCH`)
- Format yang diizinkan: `jpg`, `jpeg`, `png`, `webp`
- Ukuran maksimal: `2 MB` (`2048 KB`)
- Lokasi simpan: `storage/app/public/media/` (diakses melalui properti `image_url`)

### Akun Demo (Seeder)

| Role | Email | Password | Sumber |
| --- | --- | --- | --- |
| `creator` | `admin@flipplay.test` | `admin123` | `CreatorUserSeeder` |
| `user` | `andi@flipplay.test` | `password` | `DatabaseSeeder` |
| `user` | `budi@flipplay.test` | `password` | `DatabaseSeeder` |

---

## Instalasi

1. **Clone repository & masuk ke folder project:**
   ```sh
   cd C:\laragon\www\flipplay-api
   ```
2. **Install dependency PHP:**
   ```sh
   composer install
   ```
3. **Salin dan sesuaikan file environment:**
   ```sh
   copy .env.example .env
   ```
   Sesuaikan konfigurasi penting di `.env`:
   - `DB_CONNECTION`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` (default MySQL `flipplay_api`)
   - `APP_URL` (`http://flipplay-api.test` untuk Laragon atau `http://127.0.0.1:8000` untuk `artisan serve`)
   - `CORS_ALLOWED_ORIGINS` (pastikan mencakup URL frontend Anda)
4. **Generate `APP_KEY` dan `JWT_SECRET`:**
   ```sh
   php artisan key:generate
   php artisan jwt:secret --force
   ```
5. **Jalankan migrasi dan seeder:**
   ```sh
   php artisan migrate --seed
   ```
   Atau jika hanya ingin menjalankan seeder akun creator:
   ```sh
   php artisan migrate --force
   php artisan db:seed --class=Database\Seeders\CreatorUserSeeder --force
   ```
6. **Buat symlink storage publik:**
   ```sh
   php artisan storage:link
   ```

### Menjalankan Server

- **Laragon (direkomendasikan):** aktifkan Apache & MySQL di Laragon, lalu akses API di `http://flipplay-api.test`.
- **Artisan Serve:**
  ```sh
  php artisan serve
  ```
  API tersedia di `http://127.0.0.1:8000`.

Jika melakukan perubahan pada `.env` atau `config/cors.php`, bersihkan cache konfigurasi:

```sh
php artisan config:clear
```

### Pengujian Otomatis

```sh
php artisan test
```

---

## Postman

File koleksi pengujian Postman (schema v2.1) tersedia di folder `postman/`:

- `postman/FlipPlay-Modul-6.postman_collection.json` — koleksi lengkap dengan variabel `{{baseUrl}}`
- `postman/FlipPlay-Modul-5.postman_collection.json` — koleksi versi Modul 5

Langkah penggunaan:
1. Buka Postman lalu **Import** file koleksi di atas.
2. Sesuaikan variabel `baseUrl` dengan URL backend lokal Anda (default: `http://flipplay-api.test`).
3. Sesuaikan `creatorEmail` (`admin@flipplay.test`) dan `creatorPassword` (`admin123`) agar cocok dengan `CreatorUserSeeder`.
4. Pada request **Upload media image**, pilih file gambar lokal (`jpg`/`jpeg`/`png`/`webp`, maks. 2 MB) sebelum menjalankan koleksi.
