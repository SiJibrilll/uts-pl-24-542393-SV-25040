# Entity Relationship Diagram (ERD) — Fitur Reservasi Buku

Dokumen ini mendefinisikan struktur tabel, kolom, relasi, dan *database constraints* untuk fitur **Reservasi Buku** pada aplikasi Digital Bookstore (PostgreSQL / SQLite testing).

## 1. Diagram Relasi Entitas

```mermaid
erDiagram
    USERS ||--o{ BOOK_RESERVATIONS : "memiliki (maks 3 aktif di app)"
    BOOKS ||--o{ BOOK_RESERVATIONS : "direservasi pada"

    USERS {
        bigint id PK
        string name "NOT NULL"
        string email UK "NOT NULL, UNIQUE"
        timestamp email_verified_at "NULLABLE"
        string password "NOT NULL"
        string remember_token "NULLABLE"
        timestamp created_at
        timestamp updated_at
    }

    BOOKS {
        bigint id PK
        string title "NOT NULL"
        string author "NOT NULL"
        string isbn UK "NOT NULL, UNIQUE"
        integer published_year "NOT NULL"
        decimal price "10,2 NOT NULL"
        integer stock "NOT NULL, DEFAULT 0"
        text description "NULLABLE"
        timestamp created_at
        timestamp updated_at
    }

    BOOK_RESERVATIONS {
        bigint id PK
        bigint user_id FK "NOT NULL, FK -> users.id (ON DELETE CASCADE)"
        bigint book_id FK "NOT NULL, FK -> books.id (ON DELETE CASCADE)"
        string notes "VARCHAR(255), NULLABLE"
        timestamp reserved_at "NOT NULL"
        timestamp expires_at "NOT NULL"
        timestamp created_at
        timestamp updated_at
    }
```

## 2. Spesifikasi Tabel Baru: `book_reservations`

| Kolom | Tipe Data | Nullable | Default | Constraint / Indeks | Keterangan |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `NO` | Auto Increment | `PRIMARY KEY` | Identitas unik reservasi |
| `user_id` | `BIGINT UNSIGNED` | `NO` | — | `FOREIGN KEY` → `users(id)` `ON DELETE CASCADE` | Pemilik reservasi |
| `book_id` | `BIGINT UNSIGNED` | `NO` | — | `FOREIGN KEY` → `books(id)` `ON DELETE CASCADE` | Buku yang direservasi |
| `notes` | `VARCHAR(255)` | `YES` | `NULL` | — | Catatan opsional pengambilan (mis. jam ambil) |
| `reserved_at` | `TIMESTAMP` | `NO` | — | — | Waktu reservasi dibuat oleh server |
| `expires_at` | `TIMESTAMP` | `NO` | — | — | Batas waktu ambil (`reserved_at + 48 hours`) |
| `created_at` | `TIMESTAMP` | `YES` | `NULL` | — | Timestamp pembuatan baris |
| `updated_at` | `TIMESTAMP` | `YES` | `NULL` | — | Timestamp pembaruan baris |

## 3. Aturan Integritas yang Ditegakkan di Basis Data

1. **Composite Unique Constraint (`book_reservations_user_id_book_id_unique`):**  
   `UNIQUE (user_id, book_id)` mencegah satu pengguna memiliki lebih dari satu reservasi aktif untuk judul buku yang sama meskipun terjadi *race condition* pada level aplikasi.
2. **Referential Integrity (`FOREIGN KEY` + `ON DELETE CASCADE`):**  
   - `user_id` merujuk `users.id`: tidak mungkin ada reservasi dengan pengguna tidak valid; jika akun pengguna dihapus, reservasinya ikut dibersihkan otomatis.
   - `book_id` merujuk `books.id`: tidak mungkin mereservasi buku yang tidak ada; jika buku dihapus dari katalog, reservasi terkait ikut dibersihkan otomatis.
3. **Nullability Enforcement:**  
   - `user_id`, `book_id`, `reserved_at`, dan `expires_at` wajib `NOT NULL`.
   - `notes` secara eksplisit `NULLABLE` karena catatan pengambilan bersifat opsional.

## 4. Aturan yang Ditegakkan di Lapisan Aplikasi

Aturan bisnis lintas-baris berikut tidak dapat diekspresikan dengan *column constraint* SQL standar yang portabel antara PostgreSQL dan SQLite, sehingga ditegakkan secara atomik di dalam `DB::transaction()` menggunakan *pessimistic row locking* (`lockForUpdate()`):
- Kuota maksimal **3 reservasi aktif** per `user_id`.
- Stok pengaman (*walk-in buffer*): `books.stock` harus `>= 2` sebelum dikurangi `1` saat reservasi dibuat, dan bertambah `1` saat reservasi dibatalkan.
