# Taskora — Task Management API

**Taskora** adalah REST API manajemen tugas (*task management*) yang dibangun menggunakan **Laravel 13**. Project ini menyediakan endpoint CRUD untuk mengelola data `tasks` yang berelasi dengan `users`, dilengkapi API Resource, validasi Form Request, pagination, eager loading, filter, dan pengurutan (*sorting*).

> **Catatan Tahap Pengembangan:** Pada tahap ini, seluruh endpoint `/api/tasks` belum menggunakan autentikasi (Sanctum belum diaktifkan). Untuk mencegah client menentukan kepemilikan secara bebas, saat membuat task (`POST /api/tasks`), server menetapkan kepemilikan menggunakan user pertama yang tersedia di database, dan field `user_id` dari payload client diabaikan pada operasi create maupun update.

---

## Teknologi yang Digunakan

- **PHP** `^8.3`
- **Laravel** `^13.17`
- **MySQL** (database `taskora_db`)
- **Eloquent ORM & API Resource** (`Task`, `User`, `TaskResource`)
- **Form Request Validation** (`IndexTaskRequest`, `StoreTaskRequest`, `UpdateTaskRequest`)
- **PHPUnit** `^12.5` (untuk automated feature & unit testing; default environment testing menggunakan SQLite `:memory:`)
- **Laravel Pint** `^1.27` (untuk konsistensi format kode PHP)

---

## Persyaratan dan Instalasi

### Persyaratan
- PHP >= 8.3 (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `json`, `ctype`, `fileinfo`)
- Composer
- MySQL / MariaDB (misalnya melalui Laragon)

### Langkah Instalasi

1. Clone repository dan masuk ke direktori project:
   ```bash
   git clone <repository-url> Taskora-TaskManagement
   cd Taskora-TaskManagement
   ```

2. Install dependensi PHP:
   ```bash
   composer install
   ```

3. Salin file environment dan generate application key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

---

## Konfigurasi Database MySQL

1. Buat database MySQL bernama `taskora_db`:
   ```sql
   CREATE DATABASE taskora_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Sesuaikan konfigurasi koneksi database pada file `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=taskora_db
   DB_USERNAME=root
   DB_PASSWORD=
   ```

---

## Menjalankan Migration & Seeder

Jalankan migration untuk membuat tabel `users`, `cache`, `jobs`, dan `tasks`:

```bash
php artisan migrate
```

Karena pembuatan task membutuhkan minimal satu data user di tabel `users`, Anda dapat menjalankan seeder bawaan (`Test User`) bila database masih kosong:

```bash
php artisan db:seed
```

---

## Menjalankan Server Laravel

Jalankan server pengembangan lokal dengan perintah:

```bash
php artisan serve
```

Secara default, API dapat diakses di `http://127.0.0.1:8000` (atau virtual host Laragon jika dikonfigurasi).

---

## Daftar Endpoint API

Semua endpoint terdaftar melalui `Route::apiResource('tasks', TaskController::class)` pada `routes/api.php` dengan prefix `/api`.

| Method | Endpoint | Controller Action | Deskripsi | Status Code |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/api/tasks` | `TaskController@index` | Mengambil daftar task (paginated, filter, sorting, eager load `user`) | `200`, `422` |
| `POST` | `/api/tasks` | `TaskController@store` | Membuat task baru | `201`, `422` |
| `GET` | `/api/tasks/{task}` | `TaskController@show` | Mengambil detail task berdasarkan ID (dengan `user`) | `200`, `404` |
| `PUT` / `PATCH` | `/api/tasks/{task}` | `TaskController@update` | Memperbarui data task berdasarkan ID | `200`, `404`, `422` |
| `DELETE` | `/api/tasks/{task}` | `TaskController@destroy` | Menghapus task berdasarkan ID | `204`, `404` |

---

## Parameter Pagination, Filter, dan Sorting

Endpoint `GET /api/tasks` mendukung query parameter opsional berikut (divalidasi oleh `IndexTaskRequest`):

| Parameter | Tipe | Default | Aturan / Nilai yang Diizinkan | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `page` | `integer` | `1` | `>= 1` | Halaman pagination yang diminta |
| `per_page` | `integer` | `10` | `integer`, `min:1`, `max:100` | Jumlah data per halaman |
| `status` | `string` | - | `pending`, `in_progress`, `completed` | Filter task berdasarkan status |
| `priority` | `string` | - | `low`, `medium`, `high` | Filter task berdasarkan prioritas |
| `sort_direction` | `string` | `desc` | `asc`, `desc` | Arah pengurutan berdasarkan `created_at` (tie-breaker `id`) |

---

## Contoh Request dan Response JSON

Sertakan header `Accept: application/json` (dan `Content-Type: application/json` untuk request ber-body).

### 1. Mengambil Daftar Task (Pagination, Filter, dan Sorting)

**Request:**
```http
GET /api/tasks?per_page=5&status=pending&priority=high&sort_direction=desc
Accept: application/json
```

**Response (`200 OK`):**
```json
{
    "data": [
        {
            "id": 2,
            "user_id": 2,
            "title": "Menyiapkan dokumentasi API",
            "description": "Menulis README dan Postman collection",
            "status": "pending",
            "priority": "high",
            "due_date": "2026-12-31",
            "created_at": "2026-12-08T01:35:46.000000Z",
            "updated_at": "2026-12-08T01:35:46.000000Z",
            "user": {
                "id": 2,
                "name": "Test User",
                "email": "test@example.com"
            }
        }
    ],
    "links": {
        "first": "http://localhost/api/tasks?per_page=5&status=pending&priority=high&sort_direction=desc&page=1",
        "last": "http://localhost/api/tasks?per_page=5&status=pending&priority=high&sort_direction=desc&page=1",
        "prev": null,
        "next": null
    },
    "meta": {
        "current_page": 1,
        "from": 1,
        "last_page": 1,
        "links": [
            {
                "url": null,
                "label": "&laquo; Previous",
                "page": null,
                "active": false
            },
            {
                "url": "http://localhost/api/tasks?per_page=5&status=pending&priority=high&sort_direction=desc&page=1",
                "label": "1",
                "page": 1,
                "active": true
            },
            {
                "url": null,
                "label": "Next &raquo;",
                "page": null,
                "active": false
            }
        ],
        "path": "http://localhost/api/tasks",
        "per_page": 5,
        "to": 1,
        "total": 1
    }
}
```

### 2. Membuat Task Baru

**Request:**
```http
POST /api/tasks
Accept: application/json
Content-Type: application/json
```

```json
{
    "title": "Menyiapkan dokumentasi API",
    "description": "Menulis README dan Postman collection",
    "status": "pending",
    "priority": "high",
    "due_date": "2026-12-31"
}
```

**Response (`201 Created`):**
```json
{
    "data": {
        "id": 2,
        "user_id": 2,
        "title": "Menyiapkan dokumentasi API",
        "description": "Menulis README dan Postman collection",
        "status": "pending",
        "priority": "high",
        "due_date": "2026-12-31",
        "created_at": "2026-12-08T01:35:46.000000Z",
        "updated_at": "2026-12-08T01:35:46.000000Z",
        "user": {
            "id": 2,
            "name": "Test User",
            "email": "test@example.com"
        }
    }
}
```

### 3. Mengambil Detail Task

**Request:**
```http
GET /api/tasks/2
Accept: application/json
```

**Response (`200 OK`):**
```json
{
    "data": {
        "id": 2,
        "user_id": 2,
        "title": "Menyiapkan dokumentasi API",
        "description": "Menulis README dan Postman collection",
        "status": "pending",
        "priority": "high",
        "due_date": "2026-12-31",
        "created_at": "2026-12-08T01:35:46.000000Z",
        "updated_at": "2026-12-08T01:35:46.000000Z",
        "user": {
            "id": 2,
            "name": "Test User",
            "email": "test@example.com"
        }
    }
}
```

### 4. Memperbarui Task

**Request:**
```http
PUT /api/tasks/2
Accept: application/json
Content-Type: application/json
```

```json
{
    "title": "Menyiapkan dokumentasi API v1",
    "status": "completed",
    "priority": "medium"
}
```

**Response (`200 OK`):**
```json
{
    "data": {
        "id": 2,
        "user_id": 2,
        "title": "Menyiapkan dokumentasi API v1",
        "description": "Menulis README dan Postman collection",
        "status": "completed",
        "priority": "medium",
        "due_date": "2026-12-31",
        "created_at": "2026-12-08T01:35:46.000000Z",
        "updated_at": "2026-12-08T01:36:10.000000Z",
        "user": {
            "id": 2,
            "name": "Test User",
            "email": "test@example.com"
        }
    }
}
```

### 5. Menghapus Task

**Request:**
```http
DELETE /api/tasks/2
Accept: application/json
```

**Response (`204 No Content`):** body kosong.

### 6. Contoh Response Error Validasi (`422 Unprocessable Content`)

```json
{
    "message": "The title field is required. (and 1 more error)",
    "errors": {
        "title": [
            "The title field is required."
        ],
        "status": [
            "The selected status is invalid."
        ]
    }
}
```

### 7. Contoh Response Data Tidak Ditemukan (`404 Not Found`)

```json
{
    "message": "No query results for model [App\\Models\\Task] 999999"
}
```
*(Saat `APP_DEBUG=true`, Laravel juga menyertakan informasi debug `exception`, `file`, `line`, dan `trace`.)*

---

## Aturan Validasi

### `StoreTaskRequest` (`POST /api/tasks`)
- `title`: `required`, `string`, `max:255`
- `description`: `nullable`, `string`
- `status`: `sometimes`, `required`, `in:pending,in_progress,completed` (default database: `pending`)
- `priority`: `sometimes`, `required`, `in:low,medium,high` (default database: `medium`)
- `due_date`: `nullable`, `date`
- `user_id`: tidak divalidasi/diterima dari input client; kepemilikan ditetapkan di server

### `UpdateTaskRequest` (`PUT/PATCH /api/tasks/{task}`)
- `title`: `sometimes`, `required`, `string`, `max:255`
- `description`: `nullable`, `string`
- `status`: `sometimes`, `required`, `in:pending,in_progress,completed`
- `priority`: `sometimes`, `required`, `in:low,medium,high`
- `due_date`: `nullable`, `date`
- `user_id`: tidak divalidasi/diterima dari input client; kepemilikan task tidak dapat diubah melalui payload

### `IndexTaskRequest` (`GET /api/tasks`)
- `status`: `sometimes`, `required`, `in:pending,in_progress,completed`
- `priority`: `sometimes`, `required`, `in:low,medium,high`
- `per_page`: `sometimes`, `required`, `integer`, `min:1`, `max:100`
- `sort_direction`: `sometimes`, `required`, `in:asc,desc`

---

## HTTP Status Code

| Status Code | Arti | Penggunaan |
| :--- | :--- | :--- |
| `200 OK` | Permintaan berhasil | `GET /api/tasks`, `GET /api/tasks/{task}`, `PUT/PATCH /api/tasks/{task}` |
| `201 Created` | Resource berhasil dibuat | `POST /api/tasks` |
| `204 No Content` | Resource berhasil dihapus | `DELETE /api/tasks/{task}` |
| `404 Not Found` | Data task tidak ditemukan | `GET`, `PUT/PATCH`, `DELETE` dengan ID yang tidak ada |
| `422 Unprocessable Content` | Validasi input/query gagal | Payload atau query parameter tidak sesuai aturan validasi |

---

## Menjalankan PHPUnit Test & Laravel Pint

### PHPUnit Test
```bash
php artisan test
```
Konfigurasi `phpunit.xml` menjalankan test menggunakan SQLite `:memory:` sehingga tidak memengaruhi data pada database `taskora_db`.

### Laravel Pint (Code Style Check)
```bash
php vendor/bin/pint --test
```

### Memeriksa Daftar Route API
```bash
php artisan route:list --path=api
```

---

## Pengujian Endpoint Menggunakan Postman

File Postman Collection tersedia pada [`docs/Taskora.postman_collection.json`](docs/Taskora.postman_collection.json).

1. Buka aplikasi **Postman**.
2. Klik **Import**, lalu pilih file `docs/Taskora.postman_collection.json`.
3. Pastikan server Laravel sudah berjalan (`php artisan serve`) dan database sudah dimigrasi serta memiliki minimal satu data user (`php artisan db:seed`).
4. Periksa variabel koleksi:
   - `base_url`: default `http://127.0.0.1:8000` (ubah jika menggunakan URL Laragon lain).
   - `task_id`: default `1` (sesuaikan dengan ID task yang dibuat).
5. Jalankan request secara berurutan mulai dari **Create Task**, **List Tasks**, **List Tasks (Filtered & Paginated)**, **Show Task**, **Update Task (PUT)**, **Partial Update Task (PATCH)**, hingga **Delete Task**.
