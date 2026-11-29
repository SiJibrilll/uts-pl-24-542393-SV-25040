# Rencana Implementasi (plan.md) — Fitur Reservasi Buku

Setiap langkah di bawah ini bersifat mandiri (dapat diverifikasi selesai atau gagal tanpa membuka langkah lain) dan dipetakan tepat **1 langkah = 1 commit atomik** secara berurutan pada cabang `feature/book-reservation-p11b`.

---

## Langkah 1 — Spesifikasi Fitur, Model Data, Kontrak API, dan Rencana Kerja
- **Cakupan Berkas:** `PRD.md`, `erd.md`, `openapi.yaml`, `plan.md`
- **Target Commit:** `docs(spec): add PRD.md, erd.md, openapi.yaml, and plan.md for book reservation`
- **Kriteria Selesai / Gagal:**
  - Keempat berkas spesifikasi tersimpan di root repositori sebelum ada perubahan kode.
  - `PRD.md` memuat 4 bagian wajib (Masalah, Penggunanya siapa, Out of scope, Acceptance criteria) dengan minimal 3 kriteria yang bisa gagal termasuk aturan kuota 3 reservasi dan stok pengaman `stock > 1`.
  - `erd.md` mendefinisikan tabel `book_reservations` lengkap dengan PK, FK (`ON DELETE CASCADE`), `UNIQUE(user_id, book_id)`, dan `nullable`.
  - `openapi.yaml` valid secara sintaks YAML dan mendokumentasikan response `200`, `201`, `401`, `403`, `404`, `422`.

## Langkah 2 — Migrasi Basis Data dan Model Eloquent `BookReservation`
- **Cakupan Berkas:** `backend/database/migrations/*_create_book_reservations_table.php`, `backend/app/Models/BookReservation.php`, `backend/app/Models/Book.php`, `backend/app/Models/User.php`
- **Target Commit:** `feat(database): add book_reservations migration and BookReservation model`
- **Kriteria Selesai / Gagal:**
  - `php artisan migrate:fresh --env=testing` berjalan sukses (exit code 0) tanpa error.
  - Skema tabel `book_reservations` menegakkan `FOREIGN KEY` (`user_id`, `book_id` dengan `cascadeOnDelete`), `UNIQUE(user_id, book_id)`, dan `notes` bertipe `nullable`.
  - Relasi Eloquent `User::reservations()`, `Book::reservations()`, `BookReservation::user()`, dan `BookReservation::book()` tersedia dan dapat dimuat.

## Langkah 3 — Penulisan Feature Test Acceptance Criteria Sebelum Implementasi (TDD Red)
- **Cakupan Berkas:** `backend/tests/Feature/BookReservationApiTest.php`
- **Target Commit:** `test(reservations): add failing feature tests for book reservation acceptance criteria`
- **Kriteria Selesai / Gagal:**
  - Seluruh AC-1 sampai AC-5 (reservasi sukses & pengurangan stok, penolakan ke-4 HTTP `422`, penolakan stok `<= 1` HTTP `422`, penolakan duplikat HTTP `422` + constraint DB, daftar & pembatalan HTTP `200`/`403`, serta proteksi HTTP `401`) tertulis lengkap dalam test suite.
  - Menjalankan `php artisan test --filter=BookReservationApiTest` menghasilkan status **GAGAL (MERAH)** karena endpoint belum diimplementasikan.
  - Berkas tes ini **tidak boleh dimodifikasi** pada langkah berikutnya untuk membuat tes lulus.

## Langkah 4 — Implementasi Backend API Reservasi Buku (TDD Green)
- **Cakupan Berkas:** `backend/app/Http/Controllers/Api/BookReservationController.php`, `backend/routes/api.php`
- **Target Commit:** `feat(api): implement book reservation controller and routes`
- **Kriteria Selesai / Gagal:**
  - Endpoint `GET /api/reservations`, `POST /api/books/{book}/reservations`, dan `DELETE /api/reservations/{reservation}` terdaftar di bawah middleware `auth:sanctum`.
  - Transaksi basis data dengan `lockForUpdate()` menegakkan kuota maksimal 3 reservasi aktif, stok pengaman (`stock > 1`), anti-duplikasi, masa berlaku 48 jam, dan pengembalian stok saat pembatalan.
  - Menjalankan `php artisan test` menghasilkan status **LULUS (HIJAU)** 100% pada seluruh tes lama maupun `BookReservationApiTest` tanpa mengubah satu baris pun di berkas tes.

## Langkah 5 — Integrasi Frontend Vue dan Verifikasi End-to-End Docker Compose
- **Cakupan Berkas:** `frontend/src/views/BookListView.vue`
- **Target Commit:** `feat(frontend): add book reservation UI and active reservations panel`
- **Kriteria Selesai / Gagal:**
  - Pengguna yang login di antarmuka web (`http://localhost:3000`) dapat melihat panel "Reservasi Aktif Saya (X / 3)", mereservasi buku (opsional dengan catatan), melihat stok berkurang langsung, menerima umpan balik error ketika aturan bisnis dilanggar, dan membatalkan reservasi dengan stok kembali bertambah.
  - Build ulang dan orkestrasi melalui `docker compose up -d --build` berjalan sehat (`backend`, `frontend`, `database` berstatus `Up`/`healthy`) dan fitur terbukti bekerja di peramban.
