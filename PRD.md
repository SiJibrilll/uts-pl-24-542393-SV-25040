# PRD: Fitur Reservasi Buku (Book Reservation / Hold)

**Aplikasi:** Digital Bookstore (Katalog Koleksi Buku)  
**Versi:** 1.0 | **Status:** Disetujui untuk Implementasi

---

## 1. Masalah

Stok buku populer di katalog Digital Bookstore sering habis dibeli sebelum pelanggan terdaftar sempat datang mengambil ke toko. Sebaliknya, apabila fitur penahanan (*hold*) dibuka tanpa batas, satu pengguna dapat memborong seluruh stok atau menghabiskan eksemplar terakhir sehingga pengunjung langsung (*walk-in*) di toko tidak memiliki peluang membeli. Sistem membutuhkan mekanisme reservasi buku yang menahan 1 eksemplar secara atomik sekaligus menegakkan batas kuota pengguna dan stok pengaman toko.

## 2. Penggunanya Siapa

**Pengguna Terautentikasi** (pelanggan atau staf terdaftar pada aplikasi Digital Bookstore) yang telah masuk menggunakan akun sah dan membawa Bearer Token Laravel Sanctum. Pengguna anonim/tidak login tidak dapat mengakses fitur ini.

## 3. Out of Scope

Fitur berikut secara eksplisit **tidak** termasuk dalam cakupan iterasi ini:
- Pembayaran uang muka (*DP*), integrasi *payment gateway*, atau pengiriman kurir.
- Antrean tunggu (*waitlist*) ketika stok habis atau tidak memenuhi ambang pengaman.
- Notifikasi email, SMS, atau WhatsApp saat reservasi dibuat maupun mendekati kedaluwarsa.
- Perpanjangan masa berlaku reservasi atau *scheduler/cronjob* penghapusan otomatis reservasi kedaluwarsa.
- Reservasi lebih dari 1 eksemplar per judul buku oleh pengguna yang sama.

## 4. Acceptance Criteria

Seluruh kriteria berikut bersifat biner (lulus/gagal) dan diuji secara otomatis:

1. **AC-1 — Reservasi Berhasil & Pengurangan Stok Atomik:**  
   `POST /api/books/{book}/reservations` (dengan payload opsional `notes`, maks 255 karakter) pada buku dengan `stock >= 2` mengembalikan HTTP `201 Created`, menyimpan baris pada tabel `book_reservations` dengan `expires_at` tepat 48 jam setelah `reserved_at`, dan mengurangi `books.stock` tepat sebesar `1`.
2. **AC-2 — Batas Kuota Maksimal 3 Reservasi per Pengguna *(Aturan Bisnis Non-Trivial)*:**  
   Satu pengguna hanya boleh memiliki maksimal **3 reservasi aktif** secara bersamaan. Permintaan `POST /api/books/{book}/reservations` ke-4 dari pengguna yang sama (meskipun bukunya berbeda dan `stock >= 2`) ditolak dengan HTTP `422 Unprocessable Entity` (`errors.reservation`), tidak menyimpan baris baru, dan tidak mengubah stok buku ke-4.
3. **AC-3 — Stok Minimum Pengaman Walk-in *(Aturan Bisnis Non-Trivial)*:**  
   Toko wajib menyisakan minimal 1 eksemplar untuk pembeli langsung. Permintaan `POST /api/books/{book}/reservations` pada buku dengan `stock <= 1` (baik `0` maupun `1`) ditolak dengan HTTP `422 Unprocessable Entity` (`errors.stock`), dan `books.stock` tetap tidak berubah.
4. **AC-4 — Anti-Duplikasi Reservasi pada Buku yang Sama:**  
   Pengguna yang sudah memiliki reservasi untuk buku `X` dan mengirim ulang `POST /api/books/{X}/reservations` ditolak dengan HTTP `422 Unprocessable Entity` (`errors.book_id`). Aturan ini juga ditegakkan pada level basis data melalui `UNIQUE(user_id, book_id)`.
5. **AC-5 — Daftar, Pembatalan, dan Otorisasi Kepemilikan:**  
   - `GET /api/reservations` mengembalikan HTTP `200 OK` berisi daftar reservasi milik pengguna yang sedang login beserta detail bukunya dan metadata kuota (`max_quota: 3`).
   - `DELETE /api/reservations/{reservation}` oleh pemilik reservasi mengembalikan HTTP `200 OK`, menghapus baris reservasi, dan mengembalikan `books.stock` bertambah `1`.
   - `DELETE /api/reservations/{reservation}` oleh pengguna lain ditolak dengan HTTP `403 Forbidden` tanpa menghapus data maupun mengubah stok.
   - Seluruh endpoint tanpa token Sanctum ditolak dengan HTTP `401 Unauthorized`.
