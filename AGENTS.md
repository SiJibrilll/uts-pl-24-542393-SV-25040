# PANDUAN PENGEMBANGAN & STANDAR OPERASIONAL (SOP) PROYEK KEPL
> **Petunjuk Khusus untuk AI Agent (Gemini CLI / Antigravity / Claude Code)**
> Berkas ini merangkum seluruh identitas mahasiswa, arsitektur proyek, standar git flow, kebijakan teknis, dan SOP pembuatan laporan PDF resmi untuk mata kuliah **Konstruksi dan Evolusi Perangkat Lunak (KEPL)**.

---

## 1. Identitas Mahasiswa & Konteks Akademik

Seluruh pengerjaan tugas, penamaan file laporan, metadata commit, serta halaman sampul laporan resmi **WAJIB** menggunakan identitas berikut:

* **Nama Mahasiswa**: Jibrilian Wulsa Ariswanto
* **NIM**: `24/542393/SV/25040`
* **Kelas**: A2
* **Mata Kuliah**: Konstruksi dan Evolusi Perangkat Lunak (KEPL)
* **Semester**: Gasal Tahun Ajaran 2026/2027
* **Dosen Pengampu**: Galih Malela Damaraji, S.Pd., M.Eng.
* **Institusi**: Program Studi Sarjana Terapan Teknologi Rekayasa Perangkat Lunak, Departemen Teknik Elektro dan Informatika, Sekolah Vokasi, Universitas Gadjah Mada (UGM), Yogyakarta

---

## 2. Struktur Direktori & Lingkungan Kerja

| Komponen | Path Direktori / URL | Keterangan |
| :--- | :--- | :--- |
| **Repositori Utama** | `/home/work/projects/konstruksi/UTS-kepl` | Root repositori aplikasi fullstack & Docker Compose |
| **Remote GitHub** | `https://github.com/SiJibrilll/uts-pl-24-542393-SV-25040.git` | Repositori GitHub resmi mahasiswa |
| **Direktori Laporan PDF** | `/home/work/Documents/Homework/KEPL/` | Subdirektori: `UTS/`, `P10/`, `P11/`, `P12/`, dst. |
| **Aset Logo UGM Resmi** | `/home/work/Documents/Homework/KEPL/P10/lambang ugm.png` | Digunakan untuk sampul laporan LaTeX |

---

## 3. Prinsip Kerja & Otonomi Agen (Ground Rules)

1. **Otonomi Penuh (End-to-End)**: Pengguna memberikan kuasa penuh untuk mengerjakan instruksi dari implementasi kode, testing, git commit & push, pembuatan screenshot, hingga kompilasi PDF laporan final.
2. **Langsung Eksekusi**: Tidak memerlukan fase planning bertele-tele kecuali diminta eksplisit oleh pengguna. Langsung kerjakan dan laporkan hasilnya.
3. **Sandbox / Permissions**: Jika menjalankan perintah di luar sandbox (seperti di `/home/work/projects/konstruksi/UTS-kepl`), pastikan bypass sandbox diizinkan (`BypassSandbox: true` jika pada Antigravity). Pengguna telah memberikan izin penuh baca/tulis.
4. **Verifikasi Mandiri**: Selalu uji kode sebelum dan sesudah perubahan (jalankan unit test/feature test, cek status kontainer, curl endpoint, periksa log).

---

## 4. Aturan Git Flow & Commit (SANGAT KETAT)

> [!CAUTION]
> **DILARANG KERAS** mengerjakan seluruh soal atau fitur dalam satu commit tunggal raksasa! Hal ini terlihat tidak wajar secara historis git dan melanggar instruksi dosen.

### Standar Alur Git (GitFlow):
1. **Cabang Fitur (*Feature Branch*)**:
   * Buat cabang baru dari `dev`:
     ```bash
     git checkout dev
     git pull origin dev
     git checkout -b feature/<nama-tugas>-<nomor-praktikum>
     # Contoh: feature/monitoring-prometheus-grafana-p11
     ```
2. **Komit Atomik (*Conventional Commits*)**:
   * Pisahkan commit berdasarkan modul atau nomor soal:
     * `feat(backend): ...`
     * `feat(metrics): ...`
     * `feat(monitoring): ...`
     * `feat(compose): ...`
     * `fix(...)`: jika ada perbaikan bug
     * `chore(...)`: jika penyesuaian dependensi / konfigurasi
   * Gunakan pesan commit yang deskriptif dan profesional dalam bahasa Inggris atau Indonesia terstandardisasi.
3. **Pengajuan & Merge Pull Request via GitHub CLI (`gh`)**:
   * Push cabang fitur: `git push -u origin feature/<nama-branch>`
   * Buat PR ke `dev`:
     ```bash
     gh pr create --base dev --head feature/<nama-branch> --title "feat: ..." --body "..."
     gh pr merge <PR_NUMBER> --merge --delete-branch=false
     ```
   * Buat Release PR dari `dev` ke `main`:
     ```bash
     git checkout dev && git pull origin dev
     gh pr create --base main --head dev --title "release: merge dev to main for ..." --body "..."
     gh pr merge <PR_NUMBER> --merge --admin
     ```
   * Tarik pembaruan di lokal:
     ```bash
     git checkout main && git pull origin main
     git checkout dev && git pull origin dev
     ```

---

## 5. Arsitektur Teknis Sistem (*Digital Bookstore*)

Sistem diorkestrasikan melalui `compose.yaml` (dan `docker-compose.yml`) di `/home/work/projects/konstruksi/UTS-kepl`:

### A. Layanan Aplikasi
1. **`backend` (`uts-backend`)**:
   * Framework: Laravel 11 / PHP 8.3+ FrankenPHP (Caddy server).
   * Port: `8000:8000`.
   * Log Strategy: Monolog dialirkan ke `php://stdout` via channel `stdout` (storage lokal kontainer `/app/storage/logs` wajib tetap bersih dari `laravel.log`).
   * Endpoint Kesehatan: `GET /health` (memeriksa PostgreSQL dan Redis/Cache, balasan 200 OK jika prima, 503 jika gagal).
   * Endpoint Metrik: `GET /metrics` (mengekspos metrik OpenMetrics/Prometheus: `http_requests_total`, `app_database_up`, `app_books_total`, `app_users_total`, `php_memory_usage_bytes`).
   * Zero-Leakage Policy: Dilarang mencatat kata sandi, token otentikasi Sanctum, atau data identitas pribadi pada log.
2. **`frontend` (`uts-frontend`)**:
   * Framework: Vue.js 3 / Vite Nginx.
   * Port: `3000:80`.
3. **`database` (`uts-database`)**:
   * Image: `postgres:15-alpine`.
   * Port Host: `5433` $\rightarrow$ Port Kontainer `5432`.
   * Volume: `database_data`.

### B. Layanan Pemantauan (*Monitoring Stack*)
4. **`prometheus` (`uts-prometheus`)**:
   * Image terkunci: `prom/prometheus:v2.54.1`.
   * Port: `9090:9090`.
   * Volume: `prometheus_data:/prometheus`.
   * Konfigurasi: `./prometheus/prometheus.yml` dan `./prometheus/alerts.yml`.
   * Scrape Targets: `cadvisor:8080`, `node-exporter:9100`, `localhost:9090`, `backend:8000/metrics`.
   * Alur Alarm: Menggunakan ekspresi PromQL, durasi `for:` (misal `for: 30s` untuk histeresis), dan anotasi tindakan pertama (*prescriptive runbook*).
5. **`grafana` (`uts-grafana`)**:
   * Image terkunci: `grafana/grafana:11.1.0`.
   * Port: `3001:3000` (menghindari tabrakan port 3000 dengan frontend).
   * Volume: `grafana_data:/var/lib/grafana`.
   * Kredensial Admin: `admin` / diatur melalui variabel lingkungan `GRAFANA_ADMIN_PASSWORD` di `.env` (kredensial bawaan `admin:admin` maupun hardcode password dilarang digunakan).
   * Mode Viewer Anonim: `GF_AUTH_ANONYMOUS_ENABLED: "true"`, `GF_AUTH_ANONYMOUS_ORG_ROLE: "Viewer"` (memudahkan preview & capture dashboard).
   * Provisioning: Otomatis membaca `./grafana/provisioning/datasources` dan `./grafana/provisioning/dashboards`.
   * Aturan Dashboard: Judul panel wajib berupa **PERTANYAAN** operasional, dan setiap sumbu wajib memiliki **SATUAN** (`%`, `bytes IEC`, `reqps`, `stat`).
6. **`cadvisor` (`uts-cadvisor`)**:
   * Image terkunci: `gcr.io/cadvisor/cadvisor:v0.49.1`.
   * Mode: `privileged: true` dengan mount `/rootfs`, `/var/run`, `/sys`, `/var/lib/docker`, `/dev/disk`.
   * Port: `8080:8080`.
7. **`node-exporter` (`uts-node-exporter`)**:
   * Image terkunci: `prom/node-exporter:v1.8.1`.
   * Mount: `/proc`, `/sys`, `/rootfs`.
   * Port: `9100:9100`.

---

## 6. Standar Penyusunan Laporan Akademik (LaTeX $\rightarrow$ PDF)

Laporan resmi harus dikompilasi menggunakan LaTeX (`pdflatex`) dan disimpan di `/home/work/Documents/Homework/KEPL/<FOLDER_TUGAS>/`.

### A. Format Penamaan File
* Direktori: `/home/work/Documents/Homework/KEPL/<TASK_NAME>/`
  * Contoh: `/home/work/Documents/Homework/KEPL/P11/`
* Nama Berkas PDF: `<TASK_NAME>_24-542393-SV-25040_Jibrilian_Wulsa_Ariswanto.pdf`
  * Contoh: `P11_24-542393-SV-25040_Jibrilian_Wulsa_Ariswanto.pdf`

### B. Struktur Dokumen LaTeX Wajib
1. **Preamble Standar UGM**:
   * Margin: `left=3cm, right=2.5cm, top=3cm, bottom=3cm`.
   * Paket: `graphicx`, `geometry`, `xcolor`, `float`, `listings`, `booktabs`, `amsmath`, `fancyhdr`, `microtype`, `hyperref`.
   * Header & Footer: Header kiri memuat judul praktikum, header kanan memuat `Jibrilian W. A. - 24/542393/SV/25040`, footer tengah nomor halaman.
2. **Halaman Judul Resmi**:
   * Judul tugas kapital tebal.
   * Gambar lambang UGM ukuran tinggi 7.5 cm (`\includegraphics[height=7.5cm]{lambang ugm.png}`).
   * Nama, NIM, Kelas, Dosen Pengampu.
   * Nama Program Studi, Departemen, Sekolah Vokasi, UGM, Yogyakarta, 2026.
3. **Daftar Isi**: `\tableofcontents \newpage`.
4. **Isi Pembahasan**:
   * **Bab I**: Pendahuluan & Ringkasan Arsitektur.
   * **Bab II s/d Selesai**: Pembahasan per butir soal secara mendalam dengan menyertakan dasar teori, cuplikan kode konfigurasi (`listings`), dan analisis hasil pengujian.
   * **Bab Tata Kelola Git**: Membahas cabang fitur, PR GitHub, komit atomik, dan tabel tautan commit/PR.
   * **Bab Kesimpulan**: Butir-butir rekapitulasi capaian.

### C. Pembuatan Aset Visual & Tangkapan Layar (Screenshots)
Dua teknik utama yang digunakan untuk menghasilkan bukti gambar yang rapi:

1. **Tangkapan Layar Web UI Nyata (Headless Chrome)**:
   ```bash
   google-chrome --headless --no-sandbox --disable-gpu --window-size=1440,900 --virtual-time-budget=8000 --screenshot=<output.png> <url>
   ```
   * Cocok untuk: Prometheus `/targets`, `/rules`, `/alerts`, dan Grafana Dashboards.
   * Untuk Grafana Dashboard, gunakan mode kiosk: `http://localhost:3001/d/<uid>/?orgId=1&kiosk`.
2. **Terminal Mockup Presisi Tinggi (Python PIL/Pillow)**:
   * Gunakan font mono nerd font: `/usr/share/fonts/nerd-fonts/JetBrainsMonoNerdFont-Regular.ttf`.
   * Buat window frame Mac-style (tombol merah, kuning, hijau di baris atas).
   * Beri pewarnaan sintaks (prompt hijau, path biru, output cyan/kuning/merah).
   * Referensi script generator yang telah teruji:
     * `/home/work/Documents/Homework/KEPL/P10/generate_p10_assets.py`
     * `/home/work/.gemini/antigravity/brain/bc3b3893-b371-4508-9184-eb5ea12630f1/scratch/generate_p11_assets.py`

### D. Kompilasi PDF
Jalankan `pdflatex` minimal **2 kali** agar daftar isi (TOC) dan referensi nomor gambar terindeks sempurna:
```bash
cd /home/work/Documents/Homework/KEPL/<TASK_DIR>
pdflatex -interaction=nonstopmode Laporan_<TASK>.tex
pdflatex -interaction=nonstopmode Laporan_<TASK>.tex
cp Laporan_<TASK>.pdf <TASK>_24-542393-SV-25040_Jibrilian_Wulsa_Ariswanto.pdf
```

---

## 7. Perintah Cepat (*Cheat Sheet*)

```bash
# Cek status seluruh kontainer
cd /home/work/projects/konstruksi/UTS-kepl && docker compose ps

# Menjalankan / build ulang layanan
docker compose up -d
docker compose build <service_name>

# Cek logs real-time
docker compose logs backend -f
docker compose logs prometheus --tail 20

# Testing backend Laravel
docker compose exec backend php artisan test

# Verifikasi target Prometheus
curl -s http://localhost:9090/api/v1/targets | jq .

# Verifikasi alert Prometheus
curl -s http://localhost:9090/api/v1/alerts | jq .

# Git Flow PR Cepat
git checkout -b feature/tugas-baru
# ... kerjakan & commit per tahap ...
git push -u origin feature/tugas-baru
gh pr create --base dev --head feature/tugas-baru --title "feat: ..." --body "..."
gh pr merge <PR_NUM> --merge
```
