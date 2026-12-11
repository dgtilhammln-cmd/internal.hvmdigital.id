# Dokumentasi Sistem, Panduan Tim & Roadmap AI — HVM Digital Internal

Dokumen ini merangkum seluruh fitur aktif di aplikasi internal **HVM Digital** (`https://internal.hvmdigital.id`) untuk kebutuhan pelatihan tim (*onboarding*), serta cetak biru (*blueprint*) pengembangan fitur **AI Meeting Intelligence & Pitching Co-Pilot**.

---

## 1. Arsitektur & Cara Install Aplikasi (PWA iOS & Android)

Aplikasi dibangun dengan **Laravel 13 + MySQL** dan sudah mendukung **PWA (Progressive Web App)** dengan dukungan **Dark Mode & Light Mode** serta area aman **iPhone Notch / Dynamic Island** (`viewport-fit=cover` + `safe-area-inset-top`).

### Cara Install di iPhone / iPad (iOS)
1. Buka `https://internal.hvmdigital.id` menggunakan **Safari** *(wajib Safari)*.
2. Ketuk ikon **Share** (kotak panah ke atas di bagian bawah layar).
3. Pilih **Add to Home Screen** (*Tambahkan ke Layar Utama*) → ketuk **Add**.
4. Buka aplikasi dari ikon **HVM Internal** di Home Screen agar berjalan fullscreen tanpa address bar browser.

### Cara Install di Android
1. Buka `https://internal.hvmdigital.id` menggunakan **Google Chrome**.
2. Ketuk banner **"Install HVM Internal"** atau menu **⋮** (kanan atas) → pilih **Install app** / **Tambahkan ke layar utama**.

---

## 2. Keamanan, Stay Logged In & Push Notification

### A. Stay Logged In (Sekali Login Tetap Masuk)
- Setelah login, sistem menyimpan cookie terenkripsi **`hvm_stay_token`** selama **30 hari** (`httpOnly`).
- Jika PWA ditutup dan dibuka kembali, sesi otomatis dipulihkan tanpa perlu mengetik email dan password ulang (kecuali user menekan **Keluar / Logout**).

### B. Kunci Layar Anti-Bobol (PIN / Pola 3x3)
- Dapat diatur oleh Super Admin di menu **Settings → Tab Keamanan** (`/dashboard/settings?tab=security`).
- Pilihan mode:
  1. **Nonaktif**
  2. **PIN Angka (4–6 digit)**
  3. **Pola 3x3 (minimal 4 titik)**
- **Mekanisme Anti-Bobol:**
  - PIN/Pola disimpan di database dalam bentuk hash **Bcrypt** (tidak pernah dikirim ke browser).
  - Verifikasi dilakukan di server (`POST /dashboard/lock/verify`).
  - **Limit & Cooldown Bertahap:** Salah **5x berturut-turut** otomatis mengunci percobaan dengan waktu tunggu bertahap: **30 detik → 60 detik → 120 detik → 300 detik (5 menit) → 900 detik (15 menit)**.

### C. Push Notification Real-Time
- Notifikasi otomatis dicatat ke database setiap ada:
  - **Client Baru**
  - **Prospek Baru**
  - **Pemasukan (Income) Baru**
  - **Pengeluaran (Expense) Baru**
- **Cara Mengaktifkan di HP/Laptop:** Buka aplikasi (di iOS harus dibuka dari ikon PWA Home Screen), masuk ke **Settings → Tab Keamanan**, lalu ketuk **Aktifkan Notif** dan pilih **Allow / Izinkan**.

---

## 3. Panduan Fitur Utama per Halaman

### 1. Dashboard (`/dashboard`)
- **Total Revenue & Visit Counter:** Menampilkan total omzet periode berjalan, badge jumlah visit (`<3` merah, `3–8` kuning, `>8` hijau), shortcut cepat (**Income, Expense, Clients, Performa**), serta tombol **Sensor (ikon mata)** untuk menyembunyikan/blur nominal saat presentasi.
- **Teams Strip (Mobile Only):** Menampilkan avatar grayscale anggota tim; ketuk foto untuk melihat popup **ID Card** tim.
- **Kalender, Peta Kunjungan & Dokumentasi Meeting:**
  - Ketika bulan/tahun di Kalender diganti, **Peta Kunjungan (OpenStreetMap)** dan **Dokumentasi Meeting** ikut tersinkron otomatis.
  - Setiap titik/agenda memiliki tombol **Detail / Edit** untuk melihat atau memperbarui catatan meeting.

### 2. Clients (`/dashboard/clients`)
- Menampilkan database lengkap client beserta status (`Active`, dll), PIC Tim (diambil dari data **Teams**), sektor, kota, dan tanggal berakhir kontrak.
- Fitur pencarian + tombol **Filter** (status & PIC Tim).
- Klik **View / Edit** untuk membuka modal lengkap dengan tab: **Profile, Services, Vault (domain/server/cPanel), Resources (link Drive/Planner/Design), Dokumen Legal, Meetings, Invoices, dan History**.

### 3. Prospects (`/dashboard/prospects`)
- Mengelola pipeline prospek dari tahap awal hingga *Deal*, lengkap dengan fitur sinkronisasi langsung menjadi **Client** baru.

### 4. Payment & Invoice (`/dashboard/payment` & `/dashboard/invoice`)
- **Toolbar Kompak 1 Baris:** Switch **Income / Expense** di kiri dan **1 tombol `+ Input`** di kanan untuk memilih tambah Income atau Expense.
- **Pencarian, Filter Modal & Export:** Semua filter dikemas dalam 1 tombol popup **Filter** + tombol **Export**.
- **Invoice PDF:** Mendukung preview & cetak PDF tema gelap/resmi beserta duplikasi invoice dan manajemen rekening bank.

### 5. Performance & Neraca (`/dashboard/performance` & `/dashboard/performance/neraca`)
- **Performance Report:** 6 KPI utama (*Total Omzet, Total Profit, Total Pengeluaran, Active Clients, Best Month, Avg Monthly Profit*), grafik **Growth Wave** (Line/Bar), **Client Retention Donut**, dan tabel **Monthly Breakdown** (bisa cari & sort kolom), plus **Filter Periode (`3M`, `6M`, `1Y`, `ALL`)**, **Print**, dan **Export CSV**.
- **Neraca Keuangan:** Pencatatan Aktiva & Pasiva terhubung dengan transaksi.

### 6. Teams (`/dashboard/teams`)
- Manajemen akun tim, role, jobdesk, dan riwayat meeting.
- Upload foto profil dan ID Card sudah dilengkapi **Cropper interaktif** dan konversi otomatis ke **WebP** agar ringan & anti error ukuran file.

---

## 4. Blueprint Fitur Baru: AI Meeting Intelligence & Pitching Co-Pilot (Roadmap)

Fitur ini dirancang untuk merekam meeting (tatap muka maupun Google Meet), mentranskrip suara secara real-time, lalu menganalisisnya dengan **AI GLM (Zhipu AI)** menjadi data strategis sebelum maupun saat pitching.

### A. Tujuan & Output Utama AI
Setiap meeting yang direkam akan menghasilkan 4 output terstruktur yang tersimpan di profil **Meeting / Prospek / Client**:
1. **Notulen Lengkap:** Ringkasan eksekutif, poin pembahasan utama, keputusan, dan *action items* (PIC + deadline).
2. **Analisis Karakter PIC / Klien:** Gaya komunikasi, tipe pengambil keputusan (*dominan/cepat*, *analitis/butuh data*, *price-sensitive*), hal yang disukai, serta *Do's & Don'ts* saat follow-up.
3. **Analisis Perusahaan:** Kondisi bisnis saat ini, *pain points*, kompetitor yang disebut, estimasi kesiapan budget, dan rekomendasi layanan HVM yang paling cocok (*upsell/cross-sell*).
4. **Pitching Battlecard (Pra-Pitching):** Rangkuman strategi sebelum masuk ruang pitching—berisi 3–5 argumen penawaran paling relevan dan daftar antisipasi keberatan (*objection handling*).

### B. 3 Mode Penangkapan Audio (Tanpa Bot Join)
1. **Mode Mic (Meeting Tatap Muka / Mobile PWA):**
   - Menggunakan `MediaRecorder` + `WakeLock API` (agar layar HP tidak mati saat meeting).
   - Audio disangga sementara di `IndexedDB` browser agar aman jika koneksi internet terputus di tengah meeting.
   - Mendukung `audio/mp4` (iOS Safari/PWA) dan `audio/webm` (Android/Desktop Chrome).
2. **Mode Online Meet (Google Meet / Zoom / Teams di Laptop/PC):**
   - Menggunakan `navigator.mediaDevices.getDisplayMedia({ audio: true })` (memilih tab Google Meet + centang **"Share tab audio"**) digabung dengan Mic pembicara via `Web Audio API`.
   - **Keunggulan:** Suara klien terekam jernih 100% digital tanpa bot asing masuk ke room meeting, dan berjalan penuh di hosting Laravel biasa tanpa butuh VPS bot khusus.
3. **Mode Upload File Audio/Video (Cadangan):**
   - Mendukung upload rekaman hasil Google Meet / voice memo dari HP untuk langsung ditranskrip dan dianalisa.

### C. Mekanisme Real-Time Auto-Transcript & Live Co-Pilot
Agar transkrip dan notulen bertambah otomatis saat rekaman berjalan tanpa membebani server:
1. **Rolling Audio Chunking (Tiap 20–30 Detik):** Potongan audio kecil (~150–300 KB) dikirim ke Laravel → ditranskrip cepat oleh **Whisper API** (Groq `whisper-large-v3` / OpenAI Whisper) → teks langsung bertambah live di layar.
2. **Incremental AI Analysis (Tiap 1–2 Menit):** Ringkasan sebelumnya + potongan transkrip baru dikirim ke **GLM (`glm-4-plus` / `glm-4-air`)** untuk memperbarui **Live Notulen** dan **Live Pitching Tips** (misal saat klien menyebut kendala budget atau trauma vendor).
3. **Hemat Storage:** Bitrate rekaman diset 32–48 kbps mono, dengan opsi **Auto-Delete Audio** setelah transkrip & analisis AI berhasil tersimpan ke database.

### D. Rencana Implementasi Bertahap
- **Tahap 1:** Penambahan provider **GLM (Zhipu AI)** & **Whisper API Key** di menu **Settings → AI Settings**.
- **Tahap 2:** Pembuatan UI **Meeting Recorder** (Mic Mode + Tab Audio Mixer + Upload) dengan *Real-Time Chunking* di modal Meeting & Prospects.
- **Tahap 3:** Integrasi **GLM Structured Analyzer** untuk menyimpan Notulen, Analisis Karakter, Analisis Perusahaan, dan *Pitching Battlecard* langsung ke database Client & Prospek.

---

## 5. Catatan Deploy untuk Tim Teknis
Setiap selesai melakukan perubahan di repository lokal (`internal-laravel/`):
1. Jalankan script `.\deploy.ps1` dari folder proyek untuk commit, push ke GitHub, dan pull otomatis di Hostinger via SSH.
2. Jika ada perubahan tabel database baru, pastikan di server dijalankan:
   ```bash
   php artisan migrate --force
   php artisan optimize:clear
   php artisan view:cache
   ```
