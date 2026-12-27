# Dokumentasi Endpoint API FlipPlay

Base URL lokal (Laragon): `http://flipplay-api.test`  
Alternatif (`php artisan serve`): `http://127.0.0.1:8000`

Seluruh endpoint terlindungi memerlukan header:

```http
Authorization: Bearer <access_token>
Accept: application/json
```

## Daftar Endpoint

| Method | Endpoint | Auth | Role | Deskripsi |
| --- | --- | --- | --- | --- |
| POST | `/api/auth/register` | Tidak | Public | Mendaftarkan akun baru. Role otomatis ditetapkan sebagai `user` dan mengembalikan token JWT. |
| POST | `/api/auth/login` | Tidak | Public | Login dengan email dan password, mengembalikan data user dan `access_token` JWT. |
| POST | `/api/auth/logout` | Ya (Bearer) | `user`, `creator` | Mengakhiri sesi login dan mencabut (blacklist) token JWT aktif. |
| GET | `/api/auth/me` | Ya (Bearer) | `user`, `creator` | Mengembalikan profil pengguna yang sedang login. |
| GET | `/api/media` | Tidak | Public | Menampilkan daftar katalog media FlipPlay (mendukung `?search=` dan pagination `?page=`). |
| GET | `/api/media/{media}` | Tidak | Public | Menampilkan detail satu media beserta `image_url` publik bila tersedia. |
| GET | `/api/users` | Ya (Bearer) | `user`, `creator` | Menampilkan daftar pengguna dengan pagination. |
| GET | `/api/users/{user}` | Ya (Bearer) | `user`, `creator` | Menampilkan detail satu pengguna. |
| GET | `/api/users/{user}/collection` | Ya (Bearer) | Pemilik akun | Menampilkan koleksi media milik pengguna sendiri (403 jika mengakses akun lain). |
| POST | `/api/users/{user}/collection` | Ya (Bearer) | Pemilik akun | Menambahkan `media_id` ke koleksi pengguna sendiri (409 jika duplikat). |
| DELETE | `/api/users/{user}/collection/{media}` | Ya (Bearer) | Pemilik akun | Menghapus media dari koleksi pengguna sendiri. |
| GET | `/api/creator/studio/media` | Ya (Bearer) | `creator` | Menampilkan daftar media di Creator Studio (mendukung `?search=` dan `?page=`). |
| POST | `/api/creator/studio/media` | Ya (Bearer) | `creator` | Menambah media baru via JSON atau `multipart/form-data` (mendukung upload `image`). |
| GET | `/api/creator/studio/media/{media}` | Ya (Bearer) | `creator` | Menampilkan detail media di Creator Studio. |
| PATCH | `/api/creator/studio/media/{media}` | Ya (Bearer) | `creator` | Mengubah data media. Saat upload file gunakan `POST` dengan field `_method=PATCH`. |
| DELETE | `/api/creator/studio/media/{media}` | Ya (Bearer) | `creator` | Menghapus media beserta file thumbnail di storage publik. |

## Format Response Umum

- **Auth (`POST /api/auth/register`, `POST /api/auth/login`)**:
  ```json
  {
    "message": "Login berhasil.",
    "data": {
      "user": { "id": 3, "name": "FlipPlay Creator", "email": "creator@flipplay.test", "role": "creator" },
      "access_token": "<jwt>",
      "token_type": "Bearer",
      "expires_in": 3600
    }
  }
  ```
- **Error validasi (`422`)**:
  ```json
  {
    "message": "Judul media wajib diisi.",
    "errors": {
      "title": ["Judul media wajib diisi."]
    }
  }
  ```
- **Unauthorized (`401`)**: token tidak dikirim, tidak valid, kedaluwarsa, atau sudah di-logout.
- **Forbidden (`403`)**: role tidak memiliki izin (contoh: role `user` mengakses `/api/creator/studio/media`).

## Aturan Upload File (`image`)

- Field: `image` (opsional pada POST dan PATCH)
- Format: `jpg`, `jpeg`, `png`, `webp`
- Ukuran maksimal: `2 MB` (`2048 KB`)
- Lokasi penyimpanan: `storage/app/public/media/`
- URL publik dikembalikan pada properti `image_url`.
